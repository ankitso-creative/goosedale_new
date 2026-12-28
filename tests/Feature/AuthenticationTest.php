<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_and_logout_work_with_hashed_passwords(): void
    {
        $user = User::factory()->create(['password' => 'Secure-password-123!']);
        $this->assertTrue(Hash::check('Secure-password-123!', $user->password));
        $this->post('/login', ['email' => $user->email, 'password' => 'Secure-password-123!'])->assertRedirect('/media');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_bad_credentials_sql_input_and_sensitive_error_fields_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => "' OR 1=1 --"])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertArrayNotHasKey('password', session()->getOldInput());
        $this->post('/login', ['email' => "' OR 1=1 --", 'password' => 'secret'])->assertSessionHasErrors('email');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'absent@example.test', 'password' => 'incorrect']);
        }
        $this->post('/login', ['email' => 'absent@example.test', 'password' => 'incorrect'])->assertStatus(429);
    }

    public function test_csrf_middleware_rejects_tokenless_state_changes(): void
    {
        $this->app['env'] = 'local';
        $this->post('/login', ['email' => 'somebody@example.test', 'password' => 'incorrect'])->assertStatus(419);
    }

    public function test_production_headers_and_secure_cookies(): void
    {
        $this->app['env'] = 'production';
        config(['hosting.hsts' => true, 'session.secure' => true]);
        $response = $this->get('https://localhost/login');
        $response->assertOk()->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
            ->assertHeader('Content-Security-Policy');
        $cookies = $response->headers->getCookies();
        $session = collect($cookies)->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertNotNull($session);
        $this->assertTrue($session->isSecure());
        $this->assertTrue($session->isHttpOnly());
    }
}
