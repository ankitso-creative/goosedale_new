<?php

namespace App\Services\Admin;

use App\Models\BookingPlace;
use App\Models\User;
use App\Repositories\Admin\BookingPlaceRepository;
use App\Services\MediaStorage;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingPlaceService
{
    public function __construct(private BookingPlaceRepository $records, private MediaStorage $storage) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->records->paginate($filters);
    }

    public function find(int $id): BookingPlace
    {
        return $this->records->find($id);
    }

    public function create(array $data, User $owner): BookingPlace
    {
        $attributes = $this->attributes($data, $owner);

        return $this->records->create($attributes + ['attachment' => '', 'created_on' => time(), 'updated_on' => time(), 'status' => 1, 'sold' => 0]);
    }

    public function update(int $id, array $data, User $owner): BookingPlace
    {
        return DB::transaction(function () use ($id, $data, $owner): BookingPlace {
            $record = $this->records->lock($id);
            $date = Carbon::createFromFormat('!Y-m-d', $data['table_booking_date'], config('legacy.timezone'))->timestamp;
            if ($this->records->hasBookings($record->table_booking_date) && ($date !== $record->table_booking_date || (int) $data['category'] !== $record->category)) {
                throw ValidationException::withMessages(['table_booking_date' => 'An event with bookings must retain its date and booking type.']);
            }
            $allocated = $this->records->allocatedCapacity($record->table_booking_date);
            if ($record->category === 1) {
                if (((int) $data['table_of_ten'] ?: 300) < $allocated['tickets']) {
                    throw ValidationException::withMessages(['table_of_ten' => 'Ticket capacity cannot be lower than the number already booked.']);
                }
            } elseif ((int) $data['table_of_ten'] < $allocated['ten'] || (int) $data['table_of_twelve'] < $allocated['twelve']) {
                throw ValidationException::withMessages(['table_of_ten' => 'Table capacity cannot be lower than the number already booked.']);
            }

            return $this->records->update($id, $this->attributes($data, $owner) + ['updated_on' => time()]);
        });
    }

    private function attributes(array $data, User $owner): array
    {
        $attributes = array_intersect_key($data, array_flip(['table_of_ten', 'table_of_twelve', 'price', 'discount', 'category']));
        $attributes['numbers_of_table'] = $data['table_of_ten'] + $data['table_of_twelve'];
        $attributes['table_booking_date'] = Carbon::createFromFormat('!Y-m-d', $data['table_booking_date'], config('legacy.timezone'))->timestamp;
        if (isset($data['image'])) {
            $attributes['attachment'] = $this->storage->store($data['image'], $owner, 'public')->path;
        }

        return $attributes;
    }

    public function delete(int $id): void
    {
        if ($this->records->hasBookings($this->records->find($id)->table_booking_date)) {
            throw ValidationException::withMessages(['event' => 'An event with bookings cannot be deleted.']);
        }
        $this->records->delete($id);
    }

    public function download(int $id): StreamedResponse
    {
        return $this->storage->download($this->records->media($this->records->find($id)->attachment));
    }

    public function sold(int $id, int $sold): BookingPlace
    {
        return $this->records->update($id, ['sold' => $sold, 'updated_on' => time()]);
    }
}
