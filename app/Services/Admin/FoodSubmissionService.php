<?php

namespace App\Services\Admin;

use App\Models\FoodSubmission;
use App\Repositories\Admin\FoodSubmissionRepository;
use App\Repositories\Admin\OrderRepository;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodSubmissionService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $records = $this->records->paginate($filters);
        $bookings = $this->records->bookingsForMenus($records->getCollection());
        $payments = $this->records->cheesePayments($bookings);
        foreach ($records as $record) {
            $booking = $bookings->get($record->user_id.':'.$record->date);
            $payment = $booking ? $payments->get($booking->id) : null;
            $record->setAttribute('cheese_payment', $this->cheeseStatus($booking ? $booking->toArray() : [], $payment ? round($payment->quantity * 29.50, 2) : 0));
        }

        return $records;
    }

    public function cheeseStatus(array $booking, float $verifiedPaid): array
    {
        $amount = round(max(0, (float) ($booking['cheese_board'] ?? 0)), 2);
        $result = ['amount' => $amount, 'status' => '', 'pending' => 0];
        if ($amount <= 0) {
            return $result;
        }
        if (round($verifiedPaid, 2) >= $amount) {
            $result['status'] = 'Paid';

            return $result;
        }
        $pending = max(0, (float) ($booking['pending_amount'] ?? 0));
        $bankPending = strtoupper(trim($booking['payment_status'] ?? '')) === 'BANK TRANSFER PENDING';
        $result['pending'] = round(min(max(0, $amount - $verifiedPaid), $pending), 2);
        $result['status'] = $pending > 0 || $bankPending ? 'Payment Pending' : 'Paid';

        return $result;
    }

    public function __construct(private FoodSubmissionRepository $records, private DocumentService $documents, private OrderRepository $orders) {}

    public function formData(?int $id = null): array
    {
        return $this->records->options() + ['record' => $id ? $this->records->find($id) : null];
    }

    public function find(int $id): FoodSubmission
    {
        return $this->records->find($id);
    }

    public function save(array $data, ?FoodSubmission $record = null): FoodSubmission
    {
        return DB::transaction(function () use ($data, $record): FoodSubmission {
            $date = Carbon::parse($data['date'], config('legacy.timezone'))->startOfDay();
            $booking = $this->orders->bookingFor((int) $data['user_id'], $date->timestamp);
            if (! $booking) {
                throw ValidationException::withMessages(['user_id' => 'Select a customer with a booking for this event date.']);
            }
            if ($record && ($record->user_id != $data['user_id'] || $record->date != $date->timestamp)) {
                throw ValidationException::withMessages(['user_id' => 'A saved menu must remain linked to its original booking.']);
            }
            if ($this->records->duplicate((int) $data['user_id'], $date->timestamp, $record)) {
                throw ValidationException::withMessages(['user_id' => 'A menu already exists for this booking. Edit it instead.']);
            }
            $type = $date->format('m-d') === '12-31' ? 1 : 0;
            foreach ($data['menu'] as $index => $guest) {
                foreach (['starter' => 1, 'mains' => 2, 'desserts' => 3, 'accompaniments' => 5] as $field => $category) {
                    if (empty($guest[$field]) && $field === 'accompaniments') {
                        continue;
                    }
                    if (! $this->records->validChoice($guest[$field], $category, $type)) {
                        throw ValidationException::withMessages(['menu.'.$index.'.'.$field => 'Choose an active menu option for this event.']);
                    }
                }
            }
            $details = $booking->tableDetails();
            $capacity = $booking->tickets ?: array_sum($details['table_size_of_ten_people'] ?? []) + array_sum($details['table_size_of_twelve_people'] ?? []);
            if (count($data['menu']) > $capacity) {
                throw ValidationException::withMessages(['menu' => 'Menu guest count cannot exceed the booking guest count.']);
            }
            $quantity = $type ? 0 : $data['cheese_board_quantity'];
            $cheese = $quantity * 2950;
            $old = (int) round((float) $booking->cheese_board * 100);
            $total = max(0, (int) round((float) $booking->total_amount * 100) - $old) + $cheese;
            $pending = max(0, (int) round((float) $booking->pending_amount * 100) + $cheese - $old);
            $this->orders->save($booking, ['cheese_board' => number_format($cheese / 100, 2, '.', ''), 'total_amount' => number_format($total / 100, 2, '.', ''), 'pending_amount' => number_format($pending / 100, 2, '.', ''), 'menu_added' => 1, 'ticket_pdf' => '', 'ticket_qr_code' => '', 'updated_on' => time()]);
            $values = ['user_id' => $booking->user_id, 'name' => $booking->customer->name, 'email' => $data['email'], 'phone' => $data['phone'], 'date' => $date->timestamp, 'number_of_guest' => count($data['menu']), 'food_details' => serialize($data['menu']), 'name_list' => serialize($data['dietary'] ?? []), 'description' => $data['description'] ?? '', 'drinks' => $data['drinks'] ?? '', 'added_by' => 'Admin', 'updated_on' => time(), 'menu_order_pdf' => ''];
            if (! $record) {
                $values['created_on'] = time();
            }
            $record = $this->records->save($values, $record);
            $pdf = $this->documents->render('admin.documents.food', ['record' => $record, 'booking' => $booking]);

            return $this->records->save(['menu_order_pdf' => $this->documents->store($pdf)], $record);
        });
    }

    public function delete(FoodSubmission $record): void
    {
        DB::transaction(function () use ($record): void {
            $booking = $this->orders->bookingFor($record->user_id, $record->date);
            $this->records->delete($record);
            if ($booking) {
                $this->orders->save($booking, ['menu_added' => 0, 'updated_on' => time()]);
            }
        });
    }
}
