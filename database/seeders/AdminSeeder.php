<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $credentials = config('admin.seed');
        if (! empty($credentials['email'])) {
            $existing = User::where('email', $credentials['email'])->first();
            if ($existing !== null) {
                if (! $existing->is_admin) {
                    throw new RuntimeException('This email belongs to a non-admin account. No account was changed.');
                }
                $this->command?->info('The configured administrator already exists. Credentials were not changed.');

                return;
            }

            $validator = Validator::make($credentials, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:254'],
                'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
            ]);
            if ($validator->fails()) {
                throw new RuntimeException('Admin seed configuration is invalid. Provide a name, valid email and strong password.');
            }
            $administrator = new User($validator->validated());
            $administrator->is_admin = true;
            $administrator->saveOrFail();
            $this->command?->info('Configured administrator created. Sign in at /admin.');

            return;
        }

        if (User::where('is_admin', true)->exists()) {
            $this->command?->info('An administrator already exists. No accounts were changed.');

            return;
        }

        if ($this->command === null || $this->command->call('app:create-admin') !== 0) {
            throw new RuntimeException('Administrator was not created. Run the seeder interactively and provide valid credentials.');
        }
    }
}
