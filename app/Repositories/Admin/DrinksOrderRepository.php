<?php

namespace App\Repositories\Admin;

use App\Models\BookingOrder;
use App\Models\DrinksOrder;
use App\Models\LegacyCustomer;
use App\Models\MenuChoice;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class DrinksOrderRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function query(array $filters): Builder
    {
        $query = DrinksOrder::with('customer');
        if (! empty($filters['q'])) {
            $query->where(fn ($query) => $query->where('booking_contact', 'like', '%'.$filters['q'].'%')->orWhere('contact_email', 'like', '%'.$filters['q'].'%'));
        }
        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['event_date'])) {
            $query->where('event_date', Carbon::parse($filters['event_date'], config('legacy.timezone'))->timestamp);
        }

        return $query->orderByDesc('id');
    }

    public function find(int $id): DrinksOrder
    {
        return DrinksOrder::findOrFail($id);
    }

    public function save(array $data, ?DrinksOrder $record = null): DrinksOrder
    {
        $record ??= new DrinksOrder;
        $record->fill($data)->save();

        return $record;
    }

    public function options(): array
    {
        return ['customers' => LegacyCustomer::whereIn('id', BookingOrder::select('user_id')->where('request', '!=', 'Test'))->orderBy('name')->get(), 'bookings' => BookingOrder::where('request', '!=', 'Test')->orderBy('table_booking_date')->get(), 'choices' => MenuChoice::where('status', 1)->get()];
    }

    public function delete(DrinksOrder $record): void
    {
        $record->delete();
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function duplicate(int $userId, ?DrinksOrder $record): bool
    {
        return DrinksOrder::where('user_id', $userId)->when($record, fn ($query) => $query->where('id', '!=', $record->id))->exists();
    }

    public function locked(int $id): DrinksOrder
    {
        return DrinksOrder::lockForUpdate()->findOrFail($id);
    }
}
