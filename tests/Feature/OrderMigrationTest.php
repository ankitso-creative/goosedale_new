<?php

namespace Tests\Feature;

use App\Jobs\Admin\SendBookingEmail;
use App\Models\BookingOrder;
use App\Models\BookingPlace;
use App\Models\LegacyCustomer;
use App\Models\User;
use App\Services\Admin\TicketService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderMigrationTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use DatabaseTransactions;

    public function test_booking_calculations_capacity_and_payment_changes(): void
    {
        $event = BookingPlace::factory()->create(['category' => 0, 'table_of_ten' => 1, 'table_of_twelve' => 1, 'price' => '80.50']);
        $data = ['user_id' => LegacyCustomer::factory()->create()->id, 'booking_place_id' => $event->id, 'ten_people' => [8], 'discount' => 4, 'payment_status' => 'PENDING'];
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/orders', $data)->assertSessionHasNoErrors()->assertRedirect();
        $order = BookingOrder::sole();
        $this->assertSame('644.00', $order->total_amount);
        $this->assertSame('160.00', $order->deposit_amount);
        $this->assertSame('480.00', $order->pending_amount);
        $this->getJson('/admin/orders/availability/'.$event->id)->assertOk()->assertJsonPath('data.ten', 0);
        $this->post('/admin/orders', $data)->assertSessionHasErrors('ten_people');
        $this->put('/admin/orders/'.$order->id, $data)->assertSessionHasNoErrors();
        $this->patch('/admin/orders/'.$order->id.'/payment', ['payment_status' => 'BANK TRANSFER SUCCESS'])->assertRedirect();
        $this->assertSame('640.00', $order->fresh()->deposit_amount);
        $this->assertSame('0', $order->fresh()->pending_amount);
        $this->patch('/admin/orders/'.$order->id.'/payment', ['payment_status' => 'REFUND'])->assertSessionHasErrors('payment_status');
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/orders/'.$order->id)->assertOk();
        $this->get('/admin/orders/'.$order->id.'/edit')->assertOk();
        $this->get('/admin/orders/export')->assertOk()->assertDownload('orders.csv');
    }

    public function test_ticket_pdf_is_generated_privately_and_download_requires_admin(): void
    {
        Storage::fake('private_media');
        $order = BookingOrder::factory()->create();
        $this->get('/admin/orders/'.$order->id.'/ticket')->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->post('/admin/orders/'.$order->id.'/ticket')->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/orders/'.$order->id.'/ticket')->assertRedirect();
        $order->refresh();
        $pdf = Storage::disk('private_media')->get($order->ticket_pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('<svg', Storage::disk('private_media')->get($order->ticket_qr_code));
        $this->assertSame('Name = '.$order->customer->name."\n\t\t\tTickets = 2", app(TicketService::class)->payload($order));
        $this->get('/admin/orders/'.$order->id.'/ticket')->assertOk()->assertDownload('ticket-'.$order->id.'.pdf')->assertHeader('Cache-Control', 'no-store, private');
        $order->update(['ticket_pdf' => '../../.env']);
        $this->get('/admin/orders/'.$order->id.'/ticket')->assertNotFound();
    }

    public function test_overdue_filters_ignore_zero_balances_and_exports_keep_booking_details(): void
    {
        $paid = BookingOrder::factory()->create(['pending_amount' => '0.00']);
        $due = BookingOrder::factory()->create(['pending_amount' => '12.50', 'comments' => '=FORMULA', 'request' => 'Window seat']);
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/orders?view=overdue')->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->id === $due->id);
        $csv = $this->get('/admin/orders/'.$due->id.'/export')->assertDownload('orders.csv')->streamedContent();
        $this->assertStringContainsString('Window seat', $csv);
        $this->assertStringContainsString("'=FORMULA", $csv);
        $this->assertStringContainsString('Transaction ID', $csv);
    }

    public function test_invalid_bookings_cannot_overpay_or_exceed_ticket_capacity(): void
    {
        Storage::fake('private_media');
        Queue::fake([SendBookingEmail::class]);
        $event = BookingPlace::factory()->create(['category' => 1, 'table_of_ten' => 3]);
        $data = ['user_id' => LegacyCustomer::factory()->create()->id, 'booking_place_id' => $event->id, 'tickets' => 4, 'discount' => 0, 'payment_status' => 'PENDING'];
        $this->post('/admin/orders', $data)->assertRedirect('/admin');
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/orders', $data)->assertSessionHasErrors('tickets');
        $data['tickets'] = 2;
        $this->post('/admin/orders', $data + ['total_amount' => '10.00', 'deposit_amount' => '11.00'])->assertSessionHasErrors('deposit_amount');
        $this->post('/admin/orders', $data)->assertSessionHasNoErrors();
        $this->assertSame(2, BookingOrder::sole()->tickets);
        Queue::assertPushed(SendBookingEmail::class, fn ($job) => $job->type === 'order');
        Storage::disk('private_media')->assertExists(BookingOrder::sole()->ticket_pdf);
        $this->get('/admin/orders?view=invalid')->assertSessionHasErrors('view');
    }
}
