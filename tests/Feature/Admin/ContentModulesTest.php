<?php

namespace Tests\Feature\Admin;

use App\Models\ConfirmationRecipient;
use App\Models\ContentPage;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ContentModulesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_content_routes_are_protected(): void
    {
        foreach (['pages', 'email-templates', 'confirmation-recipients'] as $module) {
            $this->get('/admin/'.$module)->assertRedirect('/admin');
        }
        $this->actingAs(User::factory()->create(), 'admin')->post('/admin/pages', [])->assertForbidden();
    }

    public function test_pages_create_edit_delete_and_escape_content(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/pages', ['title' => 'Terms and Conditions', 'description' => '<script>alert(1)</script>'])->assertRedirect('/admin/pages');
        $page = ContentPage::sole();
        $this->assertSame('terms_and_conditions', $page->slug);
        $this->get('/admin/pages/'.$page->id)->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
        $this->put('/admin/pages/'.$page->id, ['description' => 'New content', 'title' => 'Injected replacement'])->assertRedirect('/admin/pages');
        $this->assertSame('Terms and Conditions', $page->fresh()->title);
        $this->assertSame('New content', $page->fresh()->description);
        $this->deleteJson('/admin/pages/'.$page->id)->assertOk();
        $this->assertDatabaseMissing('tbl_pages', ['id' => $page->id]);
    }

    public function test_email_templates_preserve_slug_on_update_and_validate_fields(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/email-templates', [])->assertSessionHasErrors(['title', 'subject', 'description', 'who_receive', 'other']);
        $data = ['title' => 'Confirmation Message', 'subject' => 'Booked', 'description' => 'Hello {name}', 'who_receive' => 'Customer', 'other' => 'On confirmation'];
        $this->post('/admin/email-templates', $data)->assertRedirect('/admin/email-templates');
        $template = EmailTemplate::sole();
        $this->assertSame('confirmation_message', $template->slug);
        $this->put('/admin/email-templates/'.$template->id, array_replace($data, ['title' => 'Changed', 'subject' => 'Updated']))->assertRedirect('/admin/email-templates');
        $this->assertSame('Updated', $template->fresh()->subject);
        $this->assertSame('confirmation_message', $template->fresh()->slug);
        $this->get('/admin/email-templates?per_page=1&q=Changed')->assertViewHas('records', fn ($records) => $records->total() === 1);
        $this->get('/admin/email-templates/'.$template->id.'/edit')->assertOk();
        $this->delete('/admin/email-templates/'.$template->id)->assertRedirect('/admin/email-templates');
    }

    public function test_confirmation_recipients_status_export_and_delete(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/confirmation-recipients', ['email' => 'invalid'])->assertSessionHasErrors('email');
        $this->post('/admin/confirmation-recipients', ['email' => 'recipient@example.test'])->assertRedirect('/admin/confirmation-recipients');
        $recipient = ConfirmationRecipient::sole();
        $this->assertSame(1, $recipient->status);
        $this->patchJson('/admin/confirmation-recipients/'.$recipient->id.'/status', ['status' => 0])->assertOk()->assertJsonPath('data.status', 0);
        $this->get('/admin/confirmation-recipients/export?status=0')->assertOk()->assertDownload('confirmation-recipients.csv');
        $this->get('/admin/confirmation-recipients?status=0')->assertSee('recipient@example.test');
        $this->put('/admin/confirmation-recipients/'.$recipient->id, ['email' => 'updated@example.test'])->assertRedirect('/admin/confirmation-recipients');
        $this->assertSame('updated@example.test', $recipient->fresh()->email);
        $this->delete('/admin/confirmation-recipients/'.$recipient->id)->assertRedirect('/admin/confirmation-recipients');
    }

    public function test_missing_records_and_invalid_filters_are_rejected(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/pages/999999/edit')->assertNotFound();
        $this->get('/admin/pages?per_page=999')->assertSessionHasErrors('per_page');
        $this->get('/admin/confirmation-recipients?status=2')->assertSessionHasErrors('status');
    }
}
