<?php

namespace Tests\Feature;

use App\Models\BookingOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RefundSafetyTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use DatabaseTransactions;

    public function test_refund_requests_never_call_a_provider_or_change_booking_state(): void
    {
        Http::preventStrayRequests();
        $order = BookingOrder::factory()->create();
        $before = $order->fresh()->getAttributes();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/orders/'.$order->id.'/refund', ['refund_amount' => '20.00'])->assertSessionHasErrors('refund_amount');
        $this->assertSame($before, $order->fresh()->getAttributes());
        config(['payments.refunds_enabled' => true, 'payments.provider' => 'stripe']);
        $this->post('/admin/orders/'.$order->id.'/refund', ['refund_amount' => '20.00'])->assertSessionHasErrors('refund_amount');
        $this->assertSame($before, $order->fresh()->getAttributes());
        $this->post('/admin/orders/'.$order->id.'/refund', ['refund_amount' => '41.00'])->assertSessionHasErrors('refund_amount');
        Http::assertNothingSent();
    }

    public function test_refund_endpoint_requires_admin_and_valid_amount(): void
    {
        $order = BookingOrder::factory()->create();
        $this->post('/admin/orders/'.$order->id.'/refund', ['refund_amount' => '1.00'])->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->post('/admin/orders/'.$order->id.'/refund', ['refund_amount' => '1.00'])->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/orders/'.$order->id.'/refund', ['refund_amount' => '-1'])->assertSessionHasErrors('refund_amount');
    }
}
