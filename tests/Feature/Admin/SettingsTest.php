<?php

namespace Tests\Feature\Admin;

use App\Models\LegacySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_validate_and_persist_without_duplicate_keys(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/settings')->assertOk();
        $data = ['website_title' => 'Goosedale', 'result_per_page' => 25, 'phone' => '123', 'footer_text' => 'Footer', 'meta_title' => 'Title', 'meta_description' => 'Description', 'befor_date' => '2030-10-01', 'befor_discount' => 15, 'days' => ['wed' => 5, 'thr' => 10, 'sun' => 20]];
        $this->put('/admin/settings', $data + ['uploaded_logo' => '../../.env'])->assertRedirect('/admin/settings');
        $count = LegacySetting::count();
        $this->assertSame('25', LegacySetting::where('type', 'result_per_page')->value('value'));
        $this->get('/admin/menu-choices')->assertOk()->assertViewHas('records', fn ($records) => $records->perPage() === 25);
        $this->get('/admin/menu-choices?per_page=5')->assertOk()->assertViewHas('records', fn ($records) => $records->perPage() === 5);
        $this->put('/admin/settings', $data)->assertRedirect('/admin/settings');
        $this->assertSame($count, LegacySetting::count());
        $this->assertDatabaseMissing('tbl_settings', ['type' => 'uploaded_logo']);
        $this->put('/admin/settings', array_replace($data, ['result_per_page' => 0, 'days' => ['sun' => 101]]))->assertSessionHasErrors(['result_per_page', 'days.sun']);
        $this->assertSame('25', LegacySetting::where('type', 'result_per_page')->value('value'));
    }

    public function test_settings_require_admin_and_csrf(): void
    {
        $this->get('/admin/settings')->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->put('/admin/settings', [])->assertForbidden();
        $this->app['env'] = 'local';
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->put('/admin/settings', [])->assertStatus(419);
    }
}
