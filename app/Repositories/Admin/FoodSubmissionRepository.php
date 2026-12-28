<?php

namespace App\Repositories\Admin;

use App\Models\BookingOrder;
use App\Models\CheeseBoardCheckout;
use App\Models\FoodSubmission;
use App\Models\LegacyCustomer;
use App\Models\MenuChoice;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FoodSubmissionRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function bookingsForMenus(Collection $menus): Collection
    {
        return BookingOrder::whereIn('user_id', $menus->pluck('user_id'))->orderByDesc('id')->get()->unique(fn ($booking) => $booking->user_id.':'.$booking->table_booking_date)->keyBy(fn ($booking) => $booking->user_id.':'.$booking->table_booking_date);
    }

    public function cheesePayments(Collection $bookings): Collection
    {
        return CheeseBoardCheckout::whereIn('booking_id', $bookings->pluck('id'))->whereNotNull('menu_id')->whereNotNull('payment_intent')->where('payment_intent', '!=', '')->orderByDesc('id')->get()->unique('booking_id')->keyBy('booking_id');
    }

    public function query(array $filters): Builder
    {
        $query = FoodSubmission::with('customer');
        if (! empty($filters['q'])) {
            $query->where(fn ($query) => $query->where('name', 'like', '%'.$filters['q'].'%')->orWhere('email', 'like', '%'.$filters['q'].'%'));
        }
        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['event_date'])) {
            $query->where('date', Carbon::parse($filters['event_date'], config('legacy.timezone'))->timestamp);
        }

        return $query->orderByDesc('id');
    }

    public function find(int $id): FoodSubmission
    {
        return FoodSubmission::findOrFail($id);
    }

    public function save(array $data, ?FoodSubmission $record = null): FoodSubmission
    {
        $record ??= new FoodSubmission;
        $record->fill($data)->save();

        return $record;
    }

    public function options(): array
    {
        return ['customers' => LegacyCustomer::whereIn('id', BookingOrder::select('user_id')->where('request', '!=', 'Test'))->orderBy('name')->get(), 'bookings' => BookingOrder::where('request', '!=', 'Test')->orderBy('table_booking_date')->get(), 'choices' => MenuChoice::where('status', 1)->get()];
    }

    public function delete(FoodSubmission $record): void
    {
        $record->delete();
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->where('date', '>', 1674239400)->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function duplicate(int $userId, int $date, ?FoodSubmission $record): bool
    {
        return FoodSubmission::where('user_id', $userId)->where('date', $date)->when($record, fn ($query) => $query->where('id', '!=', $record->id))->exists();
    }

    public function validChoice(string $name, int $category, int $type): bool
    {
        return MenuChoice::where('status', 1)->where('category', $category)->where('event_type', $type)->where('menu_name', $name)->exists();
    }
}
