<?php

namespace App\Repositories\Admin;

use App\Models\LegacyCustomer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class CustomerRepository
{
    public function __construct(private SettingsRepository $settings) {}

    private function query(array $filters): Builder
    {
        $query = LegacyCustomer::query();
        foreach (['name', 'email', 'phone'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, 'like', '%'.$filters[$field].'%');
            }
        } if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('id');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function cursor(array $filters): LazyCollection
    {
        return $this->query($filters)->cursor();
    }

    public function find(int $id): LegacyCustomer
    {
        return LegacyCustomer::findOrFail($id);
    }

    public function create(array $data): LegacyCustomer
    {
        return LegacyCustomer::create($data);
    }

    public function update(int $id, array $data): LegacyCustomer
    {
        $customer = $this->find($id);
        $customer->fill($data);
        $customer->saveOrFail();

        return $customer;
    }

    public function hasBookings(int $id): bool
    {
        return DB::table('tbl_order')->where('user_id', $id)->exists() || DB::table('tbl_order_menu')->where('user_id', $id)->exists() || DB::table('tbl_drinks_orders')->where('user_id', $id)->exists();
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
    }
}
