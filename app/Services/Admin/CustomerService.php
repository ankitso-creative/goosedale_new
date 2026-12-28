<?php

namespace App\Services\Admin;

use App\Models\LegacyCustomer;
use App\Repositories\Admin\CustomerRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerService
{
    public function __construct(private CustomerRepository $customers) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->customers->paginate($filters);
    }

    public function find(int $id): LegacyCustomer
    {
        return $this->customers->find($id);
    }

    public function sendPasswordReset(int $id): void
    {
        $customer = $this->customers->find($id);
        $status = Password::broker('legacy-customers')->sendResetLink(['email' => $customer->email]);
        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['customer' => __($status)]);
        }
    }

    public function create(array $data): LegacyCustomer
    {
        return $this->customers->create($this->attributes($data) + ['created_on' => time(), 'updated_on' => time(), 'status' => 1]);
    }

    public function update(int $id, array $data): LegacyCustomer
    {
        return $this->customers->update($id, $this->attributes($data) + ['updated_on' => time()]);
    }

    private function attributes(array $data): array
    {
        $attributes = array_intersect_key($data, array_flip(['first_name', 'last_name', 'email', 'phone', 'address_two', 'post_code', 'city', 'state', 'country', 'mobile']));
        $attributes['name'] = trim($data['first_name'].' '.$data['last_name']);
        $attributes['address_one'] = $data['address'];
        foreach (['city', 'country'] as $field) {
            $attributes[$field] = $attributes[$field] ?? '';
        } if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        }

        return $attributes;
    }

    public function status(int $id, int $status): LegacyCustomer
    {
        return $this->customers->update($id, ['status' => $status, 'updated_on' => time()]);
    }

    public function delete(int $id): void
    {
        if ($this->customers->hasBookings($id)) {
            throw ValidationException::withMessages(['customer' => 'This customer has linked bookings or menus. Deactivate the account instead.']);
        }$this->customers->delete($id);
    }

    public function export(array $filters): StreamedResponse
    {
        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['S no.', 'Name', 'Email', 'Phone', 'Submitted On'], ',', '"', '');
            $count = 0;
            foreach ($this->customers->cursor($filters) as $customer) {
                $values = [$customer->name, $customer->email, $customer->phone];
                $values = array_map(fn ($value) => preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value, $values);
                fputcsv($out, array_merge([++$count], $values, [Carbon::createFromTimestamp($customer->created_on, config('legacy.timezone'))->format('d-m-Y')]), ',', '"', '');
            }fclose($out);
        }, 'customers.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
