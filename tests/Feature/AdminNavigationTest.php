<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sidebar_has_the_requested_order_and_uses_existing_destinations(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin');
        $html = $this->get('/admin/dashboard')->assertOk()->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $items = $xpath->query('//nav[@aria-label="Admin navigation"]/a | //nav[@aria-label="Admin navigation"]/div/button');
        $labels = [];
        foreach ($items as $item) {
            $labels[] = preg_replace('/\s+/u', ' ', trim($item->textContent));
        }
        $this->assertSame(['Dashboard', 'Customers', 'Event Dates', 'Orders', 'Menu Choices', 'Menu Submissions', 'Pages', 'Media Library', 'Email Templates', 'Confirmation Recipients', 'Settings'], $labels);
        $this->assertSame(0, $xpath->query('//aside//a[@href="'.route('admin.profile.show').'"]')->length);
        $this->assertSame(0, $xpath->query('//aside//a[@href="'.route('admin.email-logs.index').'"]')->length);
        $trigger = $xpath->query('//button[@aria-controls="menu-submissions-dropdown"]')->item(0);
        $this->assertSame('button', $trigger->getAttribute('type'));
        $this->assertFalse($trigger->hasAttribute('href'));
        $submenu = $xpath->query('//*[@id="menu-submissions-dropdown"]/a');
        $this->assertSame(2, $submenu->length);
        $this->assertSame(route('admin.food-submissions.index'), $submenu->item(0)->getAttribute('href'));
        $this->assertSame(route('admin.drinks-orders.index'), $submenu->item(1)->getAttribute('href'));
    }

    public function test_header_uses_the_current_admin_and_both_logout_forms_have_csrf_tokens(): void
    {
        $admin = User::factory()->administrator()->create(['name' => 'Alex <Admin>']);
        $html = $this->actingAs($admin, 'admin')->get('/admin/dashboard')->assertOk()->assertSee('Alex &lt;Admin&gt;', false)->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, $xpath->query('//header//a[@href="'.route('admin.profile.show').'"]')->length);
        $forms = $xpath->query('//aside//form[@action="'.route('admin.logout').'"] | //header//form[@action="'.route('admin.logout').'"]');
        $this->assertSame(2, $forms->length);
        foreach ($forms as $form) {
            $this->assertSame('POST', $form->getAttribute('method'));
            $token = $xpath->query('.//input[@name="_token"]', $form)->item(0);
            $this->assertNotNull($token);
            $this->assertNotSame('', $token->getAttribute('value'));
        }
    }

    public function test_submission_parent_and_current_child_are_highlighted_without_duplicate_active_links(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin');
        foreach (['food-submissions', 'drinks-orders'] as $module) {
            $html = $this->get('/admin/'.$module)->assertOk()->getContent();
            $document = new \DOMDocument;
            @$document->loadHTML($html);
            $xpath = new \DOMXPath($document);
            $this->assertSame('true', $xpath->query('//button[@aria-controls="menu-submissions-dropdown"]')->item(0)->getAttribute('data-active'));
            $active = $xpath->query('//aside//a[@aria-current="page"]');
            $this->assertSame(1, $active->length);
            $this->assertSame(route('admin.'.$module.'.index'), $active->item(0)->getAttribute('href'));
        }
    }
}
