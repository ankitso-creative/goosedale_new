<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_profile_requires_an_authorized_administrator(): void
    {
        $this->get('/admin/profile')->assertRedirect('/admin');
        $this->patch('/admin/profile', [])->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->get('/admin/profile')->assertForbidden();
    }

    public function test_profile_shows_only_current_administrator_and_escapes_name(): void
    {
        $admin = User::factory()->administrator()->create(['name' => '<script>bad()</script>']);
        $other = User::factory()->administrator()->create();
        $this->actingAs($admin, 'admin')->get('/admin/profile')->assertOk()->assertSee($admin->email)->assertDontSee($other->email)->assertDontSee('<script>bad()</script>', false);
    }

    public function test_profile_update_cannot_target_another_user_or_change_privilege(): void
    {
        $admin = User::factory()->administrator()->create();
        $other = User::factory()->administrator()->create();
        $this->actingAs($admin, 'admin')->patch('/admin/profile', ['name' => 'Changed', 'email' => $admin->email, 'id' => $other->id, 'is_admin' => false])->assertRedirect('/admin/profile');
        $this->assertSame('Changed', $admin->fresh()->name);
        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertNotSame('Changed', $other->fresh()->name);
    }

    public function test_sensitive_change_requires_current_password_and_preserves_hash_on_failure(): void
    {
        $admin = User::factory()->administrator()->create();
        $hash = $admin->password;
        $this->actingAs($admin, 'admin')->patch('/admin/profile', ['name' => $admin->name, 'email' => 'updated@example.test', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertNotSame('updated@example.test', $admin->fresh()->email);
    }

    public function test_email_and_password_update_preserves_secure_hashing(): void
    {
        $admin = User::factory()->administrator()->create(['password' => 'Original-password123!']);
        $this->actingAs($admin, 'admin')->patch('/admin/profile', ['name' => $admin->name, 'email' => 'updated@example.test', 'current_password' => 'Original-password123!', 'password' => 'New-password123!', 'password_confirmation' => 'New-password123!'])->assertRedirect('/admin/profile');
        $this->assertTrue(Hash::check('New-password123!', $admin->fresh()->password));
        $this->assertSame('updated@example.test', $admin->fresh()->email);
    }

    public function test_validation_rejects_duplicate_email_and_weak_password(): void
    {
        $admin = User::factory()->administrator()->create();
        $other = User::factory()->create();
        $this->actingAs($admin, 'admin')->patch('/admin/profile', ['name' => '', 'email' => $other->email, 'password' => 'weak', 'password_confirmation' => 'different'])->assertSessionHasErrors(['name', 'email', 'password', 'current_password']);
        $this->assertNotSame($other->email, $admin->fresh()->email);
    }

    public function test_profile_update_requires_csrf(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->app['env'] = 'local';
        $this->actingAs($admin, 'admin')->patch('/admin/profile', ['name' => 'Changed'])->assertStatus(419);
    }
}
