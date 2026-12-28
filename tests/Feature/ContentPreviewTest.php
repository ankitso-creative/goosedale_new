<?php

namespace Tests\Feature;

use App\Models\ContentPage;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Admin\ContentPreviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ContentPreviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_preview_keeps_formatting_and_removes_executable_or_external_content(): void
    {
        $source = '<h2>Terms £50</h2><p onclick="bad()">Hello <strong>guest</strong></p><script>window.bad=true</script><img src="https://example.test/track"><a href="https://example.test">Contact</a><form action="/admin/logout"><button>Post</button></form><table><tr><td colspan="2" style="background:url(https://example.test)">Details</td></tr></table>';
        $html = app(ContentPreviewService::class)->document($source);
        $this->assertStringContainsString('<strong>guest</strong>', $html);
        $this->assertStringContainsString('Terms £50', $html);
        $this->assertStringContainsString('<td colspan="2">Details</td>', $html);
        foreach (['<script', 'onclick', 'https://', '<form', '<button', '<img', 'window.bad'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $html);
        }
        $this->assertStringContainsString('Content-Security-Policy', $html);
    }

    public function test_pages_and_email_templates_show_isolated_previews_without_changing_stored_html(): void
    {
        $source = '<p><strong>Booking information</strong></p><script>alert(1)</script>';
        $page = ContentPage::factory()->create(['description' => $source]);
        $template = EmailTemplate::factory()->create(['description' => $source]);
        $this->get('/admin/pages/'.$page->id)->assertRedirect('/admin');
        $this->actingAs(User::factory()->administrator()->create(), 'admin');
        foreach (['/admin/pages/'.$page->id, '/admin/email-templates/'.$template->id] as $url) {
            $this->get($url)->assertOk()->assertSee('sandbox=""', false)->assertSee('srcdoc=', false)
                ->assertViewHas('preview', fn ($preview) => str_contains($preview, '<strong>Booking information</strong>') && ! str_contains($preview, '<script>'))
                ->assertDontSee('<script>alert(1)</script>', false);
        }
        $this->assertSame($source, $page->fresh()->description);
        $this->assertSame($source, $template->fresh()->description);
    }
}
