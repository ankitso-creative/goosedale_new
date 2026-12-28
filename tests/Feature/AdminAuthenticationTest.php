<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_page_and_guest_protection(): void
    {
        $this->get('/admin')->assertOk()->assertViewIs('admin.auth.login');
        $this->get('/admin/dashboard')->assertRedirect('/admin');
        $this->getJson('/admin/dashboard')->assertUnauthorized();
        $this->get('/admin/logout')->assertStatus(405);
    }

    public function test_administrator_login_rotates_session_and_uses_separate_guard(): void
    {
        $admin = User::factory()->administrator()->create(['password' => 'Strong-admin-pass123!']);
        $this->get('/admin');
        $session = session()->getId();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Strong-admin-pass123!'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->assertNotSame($session, session()->getId());
        $this->get('/admin')->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk()->assertSee($admin->email);
    }

    public function test_customer_and_incorrect_password_receive_generic_error(): void
    {
        $customer = User::factory()->create(['password' => 'Strong-customer123!']);
        $admin = User::factory()->administrator()->create();
        foreach ([['email' => $customer->email, 'password' => 'Strong-customer123!', 'is_admin' => true], ['email' => $admin->email, 'password' => 'wrong']] as $credentials) {
            $this->from('/admin')->post('/admin/login', $credentials)->assertRedirect('/admin')->assertSessionHasErrors(['email' => 'The provided credentials are incorrect.']);
            $this->assertGuest('admin');
        }
        $this->actingAs($customer, 'web')->get('/admin/dashboard')->assertRedirect('/admin');
        $this->assertFalse($customer->fresh()->is_admin);
    }

    public function test_privilege_is_rechecked_for_authenticated_sessions(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer, 'admin')->get('/admin/dashboard')->assertForbidden();
    }

    public function test_login_validation_and_rate_limit(): void
    {
        $this->post('/admin/login', [])->assertSessionHasErrors(['email', 'password']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'absent@example.test', 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => 'absent@example.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_secure_logout_clears_session_and_rotates_csrf(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin, 'admin')->get('/admin/dashboard');
        session()->put('private-marker', 'present');
        $token = session()->token();
        $this->post('/admin/logout')->assertRedirect('/admin')->assertSessionMissing('private-marker');
        $this->assertGuest('admin');
        $this->assertNotSame($token, session()->token());
        $this->get('/admin/dashboard')->assertRedirect('/admin');
    }

    public function test_csrf_is_required_for_admin_login_and_logout(): void
    {
        $this->app['env'] = 'local';
        $this->post('/admin/login', [])->assertStatus(419);
        $this->post('/admin/logout', [])->assertStatus(419);
    }

    public function test_admin_identity_is_escaped_and_admin_flag_is_not_mass_assignable(): void
    {
        $admin = User::factory()->administrator()->create(['name' => '<script>alert(1)</script>']);
        $this->actingAs($admin, 'admin')->get('/admin/dashboard')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $customer = User::factory()->create();
        $customer->fill(['is_admin' => true]);
        $customer->save();
        $this->assertFalse($customer->fresh()->is_admin);
    }
}
