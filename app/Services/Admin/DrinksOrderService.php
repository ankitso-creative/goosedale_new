<?php

namespace App\Services\Admin;

use App\Models\DrinksOrder;
use App\Repositories\Admin\DrinksOrderRepository;
use App\Repositories\Admin\OrderRepository;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DrinksOrderService
{
    public function __construct(private DrinksOrderRepository $records, private DocumentService $documents, private OrderRepository $orders, private BookingEmailService $emails) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->records->paginate($filters);
    }

    public function formData(?int $id = null): array
    {
        return $this->records->options() + ['record' => $id ? $this->records->find($id) : null];
    }

    public function find(int $id): DrinksOrder
    {
        return $this->records->find($id);
    }

    public function save(array $data, ?DrinksOrder $record = null): DrinksOrder
    {
        return DB::transaction(function () use ($data, $record): DrinksOrder {
            $date = Carbon::parse($data['event_date'], config('legacy.timezone'))->startOfDay()->timestamp;
            $booking = $this->orders->bookingFor((int) $data['user_id'], $date);
            if (! $booking) {
                throw ValidationException::withMessages(['user_id' => 'Select a customer with a booking for this event date.']);
            }
            if ($record && ($record->user_id != $data['user_id'] || $record->event_date != $date)) {
                throw ValidationException::withMessages(['user_id' => 'A drinks order must remain linked to its original booking.']);
            }
            if ($this->records->duplicate((int) $data['user_id'], $record)) {
                throw ValidationException::withMessages(['user_id' => 'This customer already has a drinks order. Edit it instead.']);
            }
            $items = [];
            $total = 0;
            foreach ($data['items'] as $item) {
                if ($item['units'] <= 0) {
                    continue;
                }
                $price = (int) round((float) $item['price'] * 100);
                $line = $price * (int) $item['units'];
                $total += $line;
                $items[] = ['section' => $item['section'], 'name' => $item['name'], 'description' => $item['description'] ?? '', 'price' => $price / 100, 'units' => (int) $item['units'], 'total' => $line / 100];
            }
            if (! $items) {
                throw ValidationException::withMessages(['items' => 'Add at least one drinks item.']);
            }
            if ($total > 9999999999 || $total < (int) round((float) ($record?->drinks_amount_paid ?? 0) * 100)) {
                throw ValidationException::withMessages(['items' => 'The total must fit the supported amount and cover payments already received.']);
            }
            $values = ['user_id' => $data['user_id'], 'event_date' => $date, 'company_name' => $data['company_name'] ?? null, 'booking_contact' => $data['booking_contact'], 'contact_email' => $data['contact_email'], 'contact_mobile' => $data['contact_mobile'], 'total_guests' => $data['total_guests'], 'order_details' => serialize($items), 'grand_total' => $total / 100, 'drinks_amount_total' => $total / 100, 'drinks_order_pdf' => '', 'updated_on' => time()];
            if (! $record) {
                $values += ['drinks_amount_paid' => 0, 'payment_status' => 'SUCCESS', 'transaction_id' => '', 'paid_on' => null, 'created_on' => time()];
            }
            $record = $this->records->save($values, $record);
            $pdf = $this->documents->render('admin.documents.drinks', ['record' => $record]);
            $record = $this->records->save(['drinks_order_pdf' => $this->documents->store($pdf)], $record);
            $this->emails->queue('drinks', $record->id);

            return $record;
        });
    }

    public function paid(DrinksOrder $record, string $amount): DrinksOrder
    {
        return DB::transaction(function () use ($record, $amount): DrinksOrder {
            $record = $this->records->locked($record->id);
            $total = (float) $record->drinks_amount_total > 0 ? (float) $record->drinks_amount_total : (float) $record->grand_total;
            if ((float) $amount > $total) {
                throw ValidationException::withMessages(['drinks_amount_paid' => 'Paid amount cannot exceed the drinks total.']);
            }

            return $this->records->save(['drinks_amount_paid' => $amount, 'updated_on' => time()], $record);
        });
    }
}
