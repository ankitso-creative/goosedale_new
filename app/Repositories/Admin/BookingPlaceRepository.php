<?php

namespace App\Repositories\Admin;

use App\Models\BookingOrder;
use App\Models\BookingPlace;
use App\Models\Media;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BookingPlaceRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function hasBookings(int $date): bool
    {
        return BookingOrder::where('table_booking_date', $date)->exists();
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = BookingPlace::query();
        foreach (['category', 'sold'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        } if (! empty($filters['from'])) {
            $query->where('table_booking_date', '>=', Carbon::parse($filters['from'], config('legacy.timezone'))->startOfDay()->timestamp);
        } if (! empty($filters['to'])) {
            $query->where('table_booking_date', '<=', Carbon::parse($filters['to'], config('legacy.timezone'))->endOfDay()->timestamp);
        }

        return $query->orderBy('table_booking_date', 'asc')->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): BookingPlace
    {
        return BookingPlace::findOrFail($id);
    }

    public function lock(int $id): BookingPlace
    {
        return BookingPlace::lockForUpdate()->findOrFail($id);
    }

    public function allocatedCapacity(int $date): array
    {
        $counts = ['ten' => 0, 'twelve' => 0, 'tickets' => 0];
        foreach (BookingOrder::where('table_booking_date', $date)->get() as $order) {
            $details = $order->tableDetails();
            $counts['ten'] += (int) ($details['table_size_of_ten'] ?? 0);
            $counts['twelve'] += (int) ($details['table_size_of_twelve'] ?? 0);
            $counts['tickets'] += (int) $order->tickets;
        }

        return $counts;
    }

    public function create(array $data): BookingPlace
    {
        return BookingPlace::create($data);
    }

    public function update(int $id, array $data): BookingPlace
    {
        $record = $this->find($id);
        $record->fill($data);
        $record->saveOrFail();

        return $record;
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
    }

    public function media(string $path): Media
    {
        return Media::where('disk', config('media.public_disk'))->where('visibility', 'public')->where('path', $path)->firstOrFail();
    }
}
