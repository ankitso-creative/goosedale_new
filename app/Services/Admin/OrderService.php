<?php

namespace App\Services\Admin;

use App\Models\BookingOrder;
use App\Repositories\Admin\OrderRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderService
{
    public function __construct(private OrderRepository $orders, private TicketService $tickets, private BookingEmailService $emails) {}

    public function indexData(array $filters): array
    {
        return ['records' => $this->orders->paginate($filters), 'totals' => $this->orders->summary($filters)];
    }

    public function formData(?int $id = null): array
    {
        return $this->orders->options() + ['record' => $id ? $this->orders->find($id) : null];
    }

    public function find(int $id): BookingOrder
    {
        return $this->orders->find($id);
    }

    public function formAvailability(int $eventId, ?int $orderId = null): array
    {
        $available = $this->availability($eventId, $orderId ? $this->orders->find($orderId) : null);
        $event = $available['event'];

        return ['event' => ['id' => $event->id, 'category' => $event->category, 'price' => $event->price, 'sold' => $event->sold],
            'ten' => $available['ten'], 'twelve' => $available['twelve'], 'tickets' => $available['tickets']];
    }

    public function availability(int $eventId, ?BookingOrder $excluding = null, bool $lock = false): array
    {
        $event = $this->orders->event($eventId, $lock);
        $bookings = $this->orders->bookingsAt($event->table_booking_date, $excluding);
        $ten = $twelve = $tickets = 0;
        foreach ($bookings as $booking) {
            $details = $booking->tableDetails();
            $ten += (int) ($details['table_size_of_ten'] ?? 0);
            $twelve += (int) ($details['table_size_of_twelve'] ?? 0);
            $tickets += (int) $booking->tickets;
        }

        return ['event' => $event, 'ten' => max(0, $event->table_of_ten - $ten), 'twelve' => max(0, $event->table_of_twelve - $twelve), 'tickets' => max(0, ($event->table_of_ten ?: 300) - $tickets)];
    }

    public function save(array $data, ?BookingOrder $order = null): BookingOrder
    {
        return DB::transaction(function () use ($data, $order): BookingOrder {
            $available = $this->availability((int) $data['booking_place_id'], $order, true);
            $event = $available['event'];
            if ($order && $this->orders->hasDependents($order) && ($order->user_id != $data['user_id'] || $order->table_booking_date != $event->table_booking_date)) {
                throw ValidationException::withMessages(['user_id' => 'A booking with submitted menus cannot change customer or event.']);
            }
            $ten = array_values($data['ten_people'] ?? []);
            $twelve = array_values($data['twelve_people'] ?? []);
            $tickets = (int) ($data['tickets'] ?? 0);
            if ($event->sold === 1) {
                throw ValidationException::withMessages(['booking_place_id' => 'This event is sold out.']);
            }
            if ($event->category === 1) {
                if ($tickets < 2 || $tickets > $available['tickets']) {
                    throw ValidationException::withMessages(['tickets' => 'Choose at least 2 tickets within the available capacity.']);
                }
                $ten = $twelve = [];
                $quantity = $tickets;
            } else {
                $tickets = 0;
                if (count($ten) + count($twelve) < 1 || count($ten) > $available['ten'] || count($twelve) > $available['twelve']) {
                    throw ValidationException::withMessages(['ten_people' => 'Select tables within the available capacity.']);
                }
                $quantity = array_sum($ten) + array_sum($twelve);
            }
            if ($order && $quantity < $this->orders->submittedGuestCount($order)) {
                throw ValidationException::withMessages(['tickets' => 'The booking guest count cannot be lower than its submitted food menu guest count.']);
            }
            $total = isset($data['total_amount']) ? $this->pence($data['total_amount']) : $quantity * $this->pence($event->price) + $this->pence($order?->cheese_board ?? 0);
            $discount = $this->pence($data['discount']);
            $deposit = isset($data['deposit_amount']) ? $this->pence($data['deposit_amount']) : min($total - $discount, $quantity * 2000);
            if ($discount > $total || $deposit < 0 || $deposit + $discount > $total) {
                throw ValidationException::withMessages(['deposit_amount' => 'Paid amount and discount cannot exceed the booking total.']);
            }
            if ($data['payment_status'] === 'BANK TRANSFER SUCCESS') {
                $deposit = $total - $discount;
            }
            $values = [
                'user_id' => $data['user_id'], 'tickets' => $tickets, 'table_booking_date' => $event->table_booking_date,
                'table_details' => serialize(['table_size_of_ten' => count($ten), 'table_size_of_ten_people' => $ten, 'table_size_of_twelve' => count($twelve), 'table_size_of_twelve_people' => $twelve]),
                'total_amount' => number_format($total / 100, 2, '.', ''), 'discount' => number_format($discount / 100, 2, '.', ''), 'deposit_amount' => number_format($deposit / 100, 2, '.', ''), 'pending_amount' => number_format(($total - $discount - $deposit) / 100, 2, '.', ''),
                'request' => $data['request'] ?? '', 'comments' => $data['comments'] ?? null, 'payment_status' => $data['payment_status'], 'updated_on' => time(), 'ticket_qr_code' => '', 'ticket_pdf' => '',
            ];
            $saved = $order ? $this->orders->save($order, $values) : $this->orders->create($values + ['cheese_board' => '0', 'transaction_id' => '0', 'confirmation_email_is_sent' => 0, 'menu_added' => 0, 'payment_method' => 1, 'payment_paid_status' => '', 'second_payment_status' => '', 'created_on' => time()]);
            if ($event->category === 1) {
                $this->tickets->generate($saved);
            }
            $this->emails->queue('order', $saved->id);

            return $saved;
        });
    }

    public function payment(BookingOrder $order, string $status): BookingOrder
    {
        $data = ['payment_status' => $status, 'updated_on' => time(), 'ticket_pdf' => '', 'ticket_qr_code' => ''];
        if ($status === 'BANK TRANSFER SUCCESS') {
            $data += ['deposit_amount' => number_format(max(0, $this->pence($order->total_amount) - $this->pence($order->discount)) / 100, 2, '.', ''), 'pending_amount' => '0'];
        }

        return $this->orders->save($order, $data);
    }

    public function export(array $filters, ?int $id = null): StreamedResponse
    {
        $single = $id ? $this->orders->find($id) : null;

        return response()->streamDownload(function () use ($filters, $single): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['S no.', 'Transaction ID', 'Booking Date', 'Name', 'Email', 'Phone', 'Tables Of 10', 'Tables Of 12', 'Total People', 'Deposit Paid', 'Discount', 'Balance Due', 'Total Amount', 'Payment Status', 'Table Details', 'Special Request', 'Comments', 'Submitted On'], escape: '');
            $count = 0;
            foreach ($single ? [$single] : $this->orders->query($filters)->lazy(100) as $order) {
                $details = $order->tableDetails();
                $ten = $details['table_size_of_ten_people'] ?? [];
                $twelve = $details['table_size_of_twelve_people'] ?? [];
                $status = match ($order->payment_status) {
                    'SUCCESS' => 'CREDIT CARD SUCCESS','BANK TRANSFER SUCCESS' => 'BANK TRANSFER - PAYMENT RECEIVED IN FULL','BANK TRANSFER DEPOSIT' => 'BANK TRANSFER - DEPOSIT RECEIVED','BANK TRANSFER PENDING' => 'BANK TRANSFER - TBC IN BANK ACCOUNT','REFUND' => 'CREDIT CARD REFUND',default => $order->payment_status
                };
                $row = [++$count, $order->transaction_id, Carbon::createFromTimestamp($order->table_booking_date, config('legacy.timezone'))->format('d-m-Y'), $order->customer?->name ?? '', $order->customer?->email ?? '', $order->customer?->phone ?? '', (int) ($details['table_size_of_ten'] ?? 0), (int) ($details['table_size_of_twelve'] ?? 0), $order->tickets ?: array_sum($ten) + array_sum($twelve), $order->deposit_amount, $order->discount, $order->pending_amount, $order->total_amount, $status, 'Ten-person tables: '.implode(', ', $ten).'; Larger tables: '.implode(', ', $twelve), $order->request, $order->comments ?? '', Carbon::createFromTimestamp($order->created_on, config('legacy.timezone'))->format('d-m-Y')];
                fputcsv($out, array_map(fn ($value) => preg_match('/^[=+@\-\t\r]/', (string) $value) ? "'".$value : $value, $row), escape: '');
            } fclose($out);
        }, 'orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function pence(string|int|float $value): int
    {
        return (int) round((float) $value * 100);
    }
}
