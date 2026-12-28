<?php

namespace App\Repositories\Admin;

use App\Models\BookingOrder;
use App\Models\BookingPlace;
use App\Models\DrinksOrder;
use App\Models\FoodSubmission;
use App\Models\LegacyCustomer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class OrderRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function query(array $filters): Builder
    {
        $query = BookingOrder::with('customer')->where('table_booking_date', '>', 1674239400);
        switch ($filters['view'] ?? 'successful') {
            case 'refunded': $query->where('payment_status', 'REFUND')->where('request', '!=', 'Test');
                break;
            case 'cancelled': $query->where('payment_status', 'CANCEL')->where('request', '!=', 'Test');
                break;
            case 'overdue': $query->whereRaw('CAST(pending_amount AS DECIMAL(12,2)) > 0')->where('request', '!=', 'Test');
                break;
            default: $query->whereNotIn('payment_status', ['REFUND', 'CANCEL']);
        }
        foreach (['user_id', 'menu_added'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (! empty($filters['event_date'])) {
            $query->where('table_booking_date', Carbon::parse($filters['event_date'], config('legacy.timezone'))->startOfDay()->timestamp);
        }
        if (! empty($filters['created_date'])) {
            $start = Carbon::parse($filters['created_date'], config('legacy.timezone'))->startOfDay();
            $query->whereBetween('created_on', [$start->timestamp, $start->copy()->endOfDay()->timestamp]);
        }
        if (isset($filters['menu_added']) && (int) $filters['menu_added'] === 0) {
            $query->whereRaw("DATE_FORMAT(DATE_ADD('1970-01-01', INTERVAL (table_booking_date + 19800) SECOND), '%m-%d') != '12-31'");
        }

        return $query->orderByDesc('id');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): BookingOrder
    {
        return BookingOrder::with('customer')->findOrFail($id);
    }

    public function summary(array $filters): array
    {
        $base = BookingOrder::where('request', '!=', 'Test')->where('payment_status', ($filters['view'] ?? '') === 'cancelled' ? 'CANCEL' : 'SUCCESS');
        $totals = [];
        foreach (['deposit_amount', 'pending_amount', 'total_amount', 'discount', 'tickets'] as $field) {
            $totals[$field] = (clone $base)->sum($field);
        }
        $people = 0;
        foreach ($this->query($filters)->lazy(100) as $order) {
            $details = $order->tableDetails();
            $people += array_sum($details['table_size_of_ten_people'] ?? []) + array_sum($details['table_size_of_twelve_people'] ?? []);
        }
        $totals['guests'] = $people + $totals['tickets'];

        return $totals;
    }

    public function options(): array
    {
        return ['customers' => LegacyCustomer::orderBy('name')->get(['id', 'name', 'email']), 'events' => BookingPlace::orderBy('table_booking_date')->get()];
    }

    public function create(array $data): BookingOrder
    {
        return BookingOrder::create($data);
    }

    public function save(BookingOrder $order, array $data): BookingOrder
    {
        $order->fill($data)->save();

        return $order->refresh();
    }

    public function event(int $id, bool $lock = false): BookingPlace
    {
        return BookingPlace::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    public function bookingsAt(int $date, ?BookingOrder $excluding = null): Collection
    {
        return BookingOrder::where('table_booking_date', $date)->when($excluding, fn ($query) => $query->where('id', '!=', $excluding->id))->get();
    }

    public function bookingFor(int $userId, int $date): ?BookingOrder
    {
        return BookingOrder::with('customer')->where('user_id', $userId)->where('table_booking_date', $date)->where('request', '!=', 'Test')->lockForUpdate()->first();
    }

    public function hasDependents(BookingOrder $order): bool
    {
        return FoodSubmission::where('user_id', $order->user_id)->where('date', $order->table_booking_date)->exists() || DrinksOrder::where('user_id', $order->user_id)->where('event_date', $order->table_booking_date)->exists();
    }

    public function submittedGuestCount(BookingOrder $order): int
    {
        $count = 0;
        foreach (FoodSubmission::where('user_id', $order->user_id)->where('date', $order->table_booking_date)->get() as $menu) {
            $count = max($count, count($menu->details('food_details')), (int) $menu->number_of_guest);
        }

        return $count;
    }
}
