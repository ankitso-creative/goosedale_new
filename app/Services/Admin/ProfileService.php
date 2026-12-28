<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Repositories\Admin\ProfileRepository;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    public function __construct(private ProfileRepository $profiles) {}

    public function show(int $administratorId): User
    {
        return $this->profiles->find($administratorId);
    }

    /** @param array{name: string, email: string, password?: ?string, current_password?: ?string, password_confirmation?: ?string} $data */
    public function update(int $administratorId, array $data): User
    {
        $attributes = ['name' => $data['name'], 'email' => $data['email']];
        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        }

        return DB::transaction(fn (): User => $this->profiles->update($administratorId, $attributes));
    }
}
