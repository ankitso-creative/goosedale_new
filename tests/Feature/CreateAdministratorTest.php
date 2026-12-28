<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdministratorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_configured_seeder_hashes_password_and_is_repeatable(): void
    {
        config(['admin.seed' => ['name' => 'Configured Admin', 'email' => 'configured@example.test', 'password' => 'Configured-pass123!']]);
        $this->artisan('db:seed', ['--class' => 'AdminSeeder'])->assertSuccessful();
        $admin = User::where('email', 'configured@example.test')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('Configured-pass123!', $admin->password));
        $hash = $admin->password;
        config(['admin.seed.password' => 'Another-password123!']);
        $this->artisan('db:seed', ['--class' => 'AdminSeeder'])->assertSuccessful();
        $this->assertSame($hash, $admin->fresh()->password);
    }

    public function test_admin_seeder_creates_the_first_administrator_interactively(): void
    {
        $this->artisan('db:seed', ['--class' => 'AdminSeeder'])
            ->expectsQuestion('Name', 'Seed Administrator')
            ->expectsQuestion('Email', 'seed-admin@example.test')
            ->expectsQuestion('Password (12+ characters, mixed case, numbers and symbols)', 'Seed-password123!')
            ->expectsQuestion('Confirm password', 'Seed-password123!')
            ->assertSuccessful();

        $admin = User::where('email', 'seed-admin@example.test')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('Seed-password123!', $admin->password));
    }

    public function test_reseeding_preserves_existing_administrator_credentials(): void
    {
        $admin = User::factory()->administrator()->create();
        $password = $admin->password;
        $count = User::count();

        $this->artisan('db:seed', ['--class' => 'AdminSeeder'])->assertSuccessful();

        $this->assertSame($count, User::count());
        $this->assertSame($password, $admin->fresh()->password);
    }

    private function answers(string $email, string $password, string $confirmation): mixed
    {
        return $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Test Administrator')
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (12+ characters, mixed case, numbers and symbols)', $password)
            ->expectsQuestion('Confirm password', $confirmation);
    }

    public function test_interactive_command_creates_hashed_administrator(): void
    {
        $this->answers('admin@example.test', 'Secure-password123!', 'Secure-password123!')->assertSuccessful();
        $admin = User::where('email', 'admin@example.test')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('Secure-password123!', $admin->password));
    }

    public function test_existing_customer_is_never_promoted_or_overwritten(): void
    {
        $customer = User::factory()->create();
        $hash = $customer->password;
        $this->answers($customer->email, 'Secure-password123!', 'Secure-password123!')->assertFailed();
        $this->assertFalse($customer->fresh()->is_admin);
        $this->assertSame($hash, $customer->fresh()->password);
    }

    public function test_weak_or_unconfirmed_password_does_not_create_account(): void
    {
        $this->answers('weak@example.test', 'weak', 'weak')->assertFailed();
        $this->answers('mismatch@example.test', 'Secure-password123!', 'different')->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'weak@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.test']);
    }
}
