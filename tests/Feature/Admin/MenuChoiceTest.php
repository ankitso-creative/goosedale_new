<?php

namespace Tests\Feature\Admin;

use App\Models\MenuChoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MenuChoiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_menu_choices_require_admin_access(): void
    {
        $this->get('/admin/menu-choices')->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->post('/admin/menu-choices', [])->assertForbidden();
    }

    public function test_create_update_status_and_delete_preserve_legacy_fields(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin, 'admin')->post('/admin/menu-choices', ['menu_name' => 'Starter', 'category' => 1, 'event_type' => 0, 'status' => 0])->assertRedirect('/admin/menu-choices');
        $choice = MenuChoice::sole();
        $this->assertSame(1, $choice->status);
        $this->assertSame(0, $choice->event_type);
        $this->put('/admin/menu-choices/'.$choice->id, ['menu_name' => 'Updated', 'category' => 4, 'event_type' => 1])->assertRedirect('/admin/menu-choices');
        $this->assertSame('Updated', $choice->fresh()->menu_name);
        $this->assertSame(4, $choice->fresh()->category);
        $this->patchJson('/admin/menu-choices/'.$choice->id.'/status', ['status' => 0])->assertOk()->assertJsonPath('data.status', 0);
        $this->deleteJson('/admin/menu-choices/'.$choice->id)->assertOk();
        $this->assertDatabaseMissing('tbl_manu_choices', ['id' => $choice->id]);
    }

    public function test_invalid_values_cannot_create_or_change_records(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/menu-choices', ['menu_name' => '', 'category' => 99, 'event_type' => 8])->assertSessionHasErrors(['menu_name', 'category', 'event_type']);
        $this->assertSame(0, MenuChoice::count());
        $this->get('/admin/menu-choices?category=99')->assertSessionHasErrors('category');
    }

    public function test_filters_pagination_and_escaping(): void
    {
        $mine = MenuChoice::factory()->create(['menu_name' => '<script>alert(1)</script>', 'category' => 1, 'event_type' => 0]);
        $other = MenuChoice::factory()->create(['menu_name' => 'Not matching', 'category' => 2, 'event_type' => 1]);
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/menu-choices?category=1&event_type=0')->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee($other->menu_name);
        $this->get('/admin/menu-choices?per_page=1')->assertViewHas('records', fn ($records) => $records->perPage() === 1 && $records->total() === 2);
    }

    public function test_missing_record_invalid_status_and_csrf(): void
    {
        $choice = MenuChoice::factory()->create();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/menu-choices/999999/edit')->assertNotFound();
        $this->patch('/admin/menu-choices/'.$choice->id.'/status', ['status' => 2])->assertSessionHasErrors('status');
        $this->assertSame(1, $choice->fresh()->status);
        $this->app['env'] = 'local';
        $this->delete('/admin/menu-choices/'.$choice->id)->assertStatus(419);
    }
}
