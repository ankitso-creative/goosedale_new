<?php

namespace Tests\Feature\Admin;

use App\Jobs\Admin\ResendLoggedEmail;
use App\Mail\Admin\LoggedEmail;
use App\Models\EmailLog;
use App\Models\User;
use App\Services\Admin\EmailLogService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailLogsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_logs_filter_escape_content_and_delete(): void
    {
        $log = EmailLog::factory()->create(['description' => '<script>bad()</script>']);
        $other = EmailLog::factory()->create();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/email-logs?email_to='.$log->email_to)->assertOk()->assertSee($log->email_to)->assertDontSee($other->email_to);
        $this->get('/admin/email-logs/'.$log->id)->assertOk()->assertDontSee('<script>bad()</script>', false);
        $this->delete('/admin/email-logs/'.$log->id)->assertRedirect('/admin/email-logs');
        $this->assertDatabaseMissing('tbl_email_logs', ['id' => $log->id]);
    }

    public function test_resend_queues_job_and_job_uses_native_mail_without_external_call(): void
    {
        Queue::fake([ResendLoggedEmail::class]);
        Mail::fake();
        $log = EmailLog::factory()->create();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/email-logs/'.$log->id.'/resend')->assertRedirect('/admin/email-logs');
        Queue::assertPushed(ResendLoggedEmail::class, fn ($job) => $job->logId === $log->id);
        (new ResendLoggedEmail($log->id))->handle(app(EmailLogService::class));
        Mail::assertSent(LoggedEmail::class, fn ($mail) => $mail->hasTo($log->email_to) && $mail->messageSubject === $log->subject);
    }

    public function test_resend_is_protected_and_invalid_recipients_are_not_queued(): void
    {
        Queue::fake([ResendLoggedEmail::class]);
        $log = EmailLog::factory()->create(['email_to' => 'bad']);
        $this->get('/admin/email-logs')->assertRedirect('/admin');
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/email-logs/'.$log->id.'/resend')->assertSessionHasErrors('email');
        Queue::assertNothingPushed();
    }
}
