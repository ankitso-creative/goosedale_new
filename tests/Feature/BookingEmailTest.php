<?php

namespace Tests\Feature;

use App\Jobs\Admin\SendBookingEmail;
use App\Mail\Admin\LoggedEmail;
use App\Models\BookingOrder;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Admin\BookingEmailService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BookingEmailTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use DatabaseTransactions;

    public function test_admin_can_queue_confirmation_and_delivery_records_success(): void
    {
        Queue::fake([SendBookingEmail::class]);
        Mail::fake();
        $order = BookingOrder::factory()->create();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/orders/'.$order->id.'/email', ['kind' => 'confirmation'])->assertRedirect();
        Queue::assertPushed(SendBookingEmail::class, fn ($job) => $job->recordId === $order->id && $job->kind === 'confirmation');
        app(BookingEmailService::class)->deliver('order', $order->id, 'confirmation');
        Mail::assertSent(LoggedEmail::class, fn ($mail) => $mail->hasTo($order->customer->email));
        $this->assertSame(1, $order->fresh()->confirmation_email_is_sent);
        $this->assertSame($order->customer->email, EmailLog::sole()->email_to);
    }

    public function test_missing_reminder_template_and_invalid_action_do_not_queue_email(): void
    {
        Queue::fake([SendBookingEmail::class]);
        $order = BookingOrder::factory()->create();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/orders/'.$order->id.'/email', ['kind' => 'reminder'])->assertSessionHasErrors('email');
        $this->post('/admin/orders/'.$order->id.'/email', ['kind' => 'arbitrary'])->assertSessionHasErrors('kind');
        Queue::assertNothingPushed();
        $this->assertSame(0, EmailLog::count());
    }

    public function test_new_year_confirmation_does_not_use_the_christmas_template(): void
    {
        EmailTemplate::factory()->create(['slug' => 'stock_brook_christmas_party_booking_email', 'subject' => 'Christmas only', 'description' => 'Christmas template {{name}}']);
        $order = BookingOrder::factory()->create();
        $message = app(BookingEmailService::class)->message('order', $order->id, 'confirmation');
        $this->assertStringContainsString('New Year', $message['subject']);
        $this->assertStringNotContainsString('Christmas template', $message['html']);
        $order->update(['table_booking_date' => Carbon::parse('2030-12-20', config('legacy.timezone'))->timestamp]);
        $message = app(BookingEmailService::class)->message('order', $order->id, 'confirmation');
        $this->assertSame('Christmas only', $message['subject']);
        $this->assertStringContainsString(e($order->customer->name), $message['html']);
    }
}
