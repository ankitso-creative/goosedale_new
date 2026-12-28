<?php

namespace App\Repositories\Admin;

use App\Models\User;

class ProfileRepository
{
    public function find(int $administratorId): User
    {
        return User::where('is_admin', true)->findOrFail($administratorId);
    }

    /** @param array{name: string, email: string, password?: string} $attributes */
    public function update(int $administratorId, array $attributes): User
    {
        $administrator = $this->find($administratorId);
        $administrator->fill($attributes);
        $administrator->saveOrFail();

        return $administrator;
    }
}
