<?php

namespace Tests\Feature\Admin;

use App\Models\LegacyCustomer;
use App\Models\User;
use App\Notifications\CustomerPasswordReset;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_password_reset_uses_native_tokens_and_customer_can_reset(): void
    {
        Notification::fake();
        $customer = LegacyCustomer::factory()->create();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')
            ->post('/admin/customers/'.$customer->id.'/password-reset')->assertRedirect('/admin/customers');
        Notification::assertSentTo($customer, CustomerPasswordReset::class);
        $token = Password::broker('legacy-customers')->createToken($customer);
        $this->get(route('customer.password.reset', ['token' => $token, 'email' => $customer->email]))->assertOk();
        $this->post('/customer/reset-password', ['token' => $token, 'email' => $customer->email, 'password' => 'Replacement-password123!', 'password_confirmation' => 'Replacement-password123!'])->assertRedirect('/');
        $this->assertTrue(Hash::check('Replacement-password123!', $customer->fresh()->password));
        $this->assertDatabaseMissing('customer_password_reset_tokens', ['email' => $customer->email]);
        $this->post('/customer/reset-password', ['token' => $token, 'email' => $customer->email, 'password' => 'Replacement-password123!', 'password_confirmation' => 'Replacement-password123!'])->assertSessionHasErrors('email');
    }

    public function test_customer_crud_uses_separate_model_and_secure_passwords(): void
    {
        $data = ['first_name' => 'Lead', 'last_name' => 'Booker', 'email' => 'customer@example.test', 'password' => 'Customer-password123!', 'phone' => '123', 'address' => 'Street', 'post_code' => 'NG1', 'city' => 'Nottingham'];
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/customers', $data + ['is_admin' => true])->assertRedirect('/admin/customers');
        $customer = LegacyCustomer::sole();
        $this->assertSame('Lead Booker', $customer->name);
        $this->assertSame('Lead', $customer->first_name);
        $this->assertTrue(Hash::check('Customer-password123!', $customer->password));
        $this->assertArrayNotHasKey('password', $customer->toArray());
        $this->assertSame(1, User::count());
        $hash = $customer->password;
        $this->put('/admin/customers/'.$customer->id, array_replace($data, ['first_name' => 'New', 'password' => '']))->assertRedirect('/admin/customers');
        $this->assertSame('New Booker', $customer->fresh()->name);
        $this->assertSame($hash, $customer->fresh()->password);
        $this->patchJson('/admin/customers/'.$customer->id.'/status', ['status' => 0])->assertOk()->assertJsonPath('data.status', 0);
        $this->get('/admin/customers?name=New&status=0')->assertOk()->assertSee('customer@example.test');
        $this->get('/admin/customers/export')->assertOk()->assertDownload('customers.csv');
        $this->get('/admin/customers/'.$customer->id.'/edit')->assertOk();
        $this->delete('/admin/customers/'.$customer->id)->assertRedirect('/admin/customers');
        $this->assertDatabaseMissing('tbl_users', ['id' => $customer->id]);
    }

    public function test_validation_and_access_prevent_invalid_customer_changes(): void
    {
        $this->get('/admin/customers')->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->post('/admin/customers', [])->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/customers', [])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'password', 'phone', 'address', 'post_code']);
        $this->get('/admin/customers/999999/edit')->assertNotFound();
    }

    public function test_header_export_preserves_filters_and_reset_restores_the_customer_list(): void
    {
        $match = LegacyCustomer::factory()->create(['name' => 'Alex Guest', 'email' => 'alex@example.test', 'phone' => '07700123456', 'status' => 1]);
        $other = LegacyCustomer::factory()->create(['name' => 'Other Guest', 'email' => 'other@example.test', 'phone' => '07700987654', 'status' => 0]);
        $filters = ['name' => 'Alex', 'email' => 'alex@', 'phone' => '123456', 'status' => '1'];
        $response = $this->actingAs(User::factory()->administrator()->create(), 'admin')
            ->get(route('admin.customers.index', $filters))->assertOk()
            ->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->id === $match->id);
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $actions = $xpath->query('//div[contains(@class,"customers-header-actions")]/a');
        $this->assertSame(2, $actions->length);
        $this->assertSame(route('admin.customers.create'), $actions->item(0)->getAttribute('href'));
        $export = $actions->item(1)->getAttribute('href');
        parse_str(parse_url($export, PHP_URL_QUERY), $query);
        $this->assertSame($filters, $query);
        $csv = $this->get($export)->assertOk()->assertDownload('customers.csv')->streamedContent();
        $this->assertStringContainsString($match->email, $csv);
        $this->assertStringNotContainsString($other->email, $csv);
        $reset = $xpath->query('//form[contains(@class,"customers-filters")]/a')->item(0)->getAttribute('href');
        $this->assertSame(route('admin.customers.index'), $reset);
        $this->get($reset)->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 2);
        $this->get($actions->item(0)->getAttribute('href'))->assertOk()->assertViewIs('admin.modules.customers.form');
    }
}
