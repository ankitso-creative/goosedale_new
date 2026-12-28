<?php

namespace Tests\Feature;

use App\Jobs\Admin\SendBookingEmail;
use App\Models\BookingOrder;
use App\Models\DrinksOrder;
use App\Models\FoodSubmission;
use App\Models\MenuChoice;
use App\Models\User;
use App\Services\Admin\FoodSubmissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuSubmissionMigrationTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use DatabaseTransactions;

    public function test_food_menu_validates_choices_recalculates_cheese_and_stores_private_pdf(): void
    {
        Storage::fake('private_media');
        $order = BookingOrder::factory()->create(['table_booking_date' => Carbon::parse('2030-12-20', config('legacy.timezone'))->timestamp, 'tickets' => 0, 'table_details' => serialize(['table_size_of_ten_people' => [4]])]);
        foreach (['Soup' => 1, 'Roast' => 2, 'Cake' => 3] as $name => $category) {
            MenuChoice::factory()->create(['menu_name' => $name, 'category' => $category, 'event_type' => 0, 'status' => 1]);
        }
        $data = ['user_id' => $order->user_id, 'date' => '2030-12-20', 'email' => 'guest@example.test', 'phone' => '0123456789', 'menu' => [['first_name' => 'Alex', 'last_name' => 'Guest', 'starter' => 'Soup', 'mains' => 'Roast', 'desserts' => 'Cake']], 'dietary' => [['name' => 'Alex', 'type' => 'Allergy', 'details' => 'Nuts']], 'cheese_board_quantity' => 2];
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/food-submissions', $data)->assertSessionHasNoErrors()->assertRedirect('/admin/food-submissions');
        $menu = FoodSubmission::sole();
        $this->assertSame(1, $menu->number_of_guest);
        $this->assertSame('59.00', $order->fresh()->cheese_board);
        $this->assertSame('259.00', $order->fresh()->total_amount);
        $this->assertSame('219.00', $order->fresh()->pending_amount);
        $this->assertSame(1, $order->fresh()->menu_added);
        $this->assertStringStartsWith('%PDF-', Storage::disk('private_media')->get($menu->menu_order_pdf));
        $this->get('/admin/food-submissions/'.$menu->id.'/download')->assertOk()->assertDownload();
        $this->get('/admin/food-submissions')->assertOk();
        $this->get('/admin/food-submissions/'.$menu->id.'/edit')->assertOk();
        $csv = $this->get('/admin/food-submissions/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Alex Guest', $csv);
        $this->assertStringContainsString('Allergy', $csv);
        $this->get('/admin/food-submissions/'.$menu->id.'/export')->assertDownload('food-menus.csv');
        $data['cheese_board_quantity'] = 1;
        $this->put('/admin/food-submissions/'.$menu->id, $data)->assertSessionHasNoErrors();
        $this->assertSame('229.50', $order->fresh()->total_amount);
        $this->assertSame('189.50', $order->fresh()->pending_amount);
        $data['menu'][0]['starter'] = 'Injected choice';
        $this->put('/admin/food-submissions/'.$menu->id, $data)->assertSessionHasErrors('menu.0.starter');
        $this->delete('/admin/food-submissions/'.$menu->id)->assertRedirect();
        $this->assertSame(0, $order->fresh()->menu_added);
    }

    public function test_drinks_totals_and_paid_amounts_are_validated(): void
    {
        Storage::fake('private_media');
        Queue::fake([SendBookingEmail::class]);
        $order = BookingOrder::factory()->create();
        $data = ['user_id' => $order->user_id, 'event_date' => '2030-12-31', 'booking_contact' => 'Alex Guest', 'contact_email' => 'alex@example.test', 'contact_mobile' => '0123456789', 'total_guests' => 2, 'items' => [['section' => 'Packages', 'name' => 'NYE Drinks Package', 'description' => 'Wine and tokens', 'price' => '31.50', 'units' => 2]]];
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/drinks-orders', $data + ['grand_total' => 1])->assertSessionHasNoErrors()->assertRedirect('/admin/drinks-orders');
        $drinks = DrinksOrder::sole();
        Queue::assertPushed(SendBookingEmail::class, fn ($job) => $job->type === 'drinks' && $job->recordId === $drinks->id);
        $this->assertEquals('63.00', $drinks->grand_total);
        $this->get('/admin/drinks-orders/'.$drinks->id.'/download')->assertOk()->assertDownload();
        $this->patch('/admin/drinks-orders/'.$drinks->id.'/paid', ['drinks_amount_paid' => '64.00'])->assertSessionHasErrors('drinks_amount_paid');
        $this->patch('/admin/drinks-orders/'.$drinks->id.'/paid', ['drinks_amount_paid' => '50.00'])->assertSessionHasNoErrors();
        $this->assertEquals('50.00', $drinks->fresh()->drinks_amount_paid);
        $data['items'][0]['units'] = 1;
        $this->put('/admin/drinks-orders/'.$drinks->id, $data)->assertSessionHasErrors('items');
        $this->get('/admin/drinks-orders')->assertOk();
        $this->get('/admin/drinks-orders/'.$drinks->id.'/edit')->assertOk();
        $csv = $this->get('/admin/drinks-orders/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('NYE Drinks Package', $csv);
        $this->assertStringContainsString('63.00', $csv);
        $this->post('/admin/drinks-orders', $data)->assertSessionHasErrors('user_id');
    }

    public function test_menu_access_and_invalid_links_are_rejected(): void
    {
        $this->get('/admin/food-submissions')->assertRedirect('/admin');
        $this->get('/admin/drinks-orders')->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->post('/admin/food-submissions', [])->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/food-submissions', [])->assertSessionHasErrors(['user_id', 'date', 'menu']);
        $this->get('/admin/drinks-orders/999999/download')->assertNotFound();
    }

    public function test_cheese_board_payment_labels_follow_legacy_rules(): void
    {
        $service = app(FoodSubmissionService::class);
        $this->assertSame('Paid', $service->cheeseStatus(['cheese_board' => 59, 'pending_amount' => 59, 'payment_status' => 'SUCCESS'], 59)['status']);
        $this->assertSame('Payment Pending', $service->cheeseStatus(['cheese_board' => 59, 'pending_amount' => 0, 'payment_status' => 'BANK TRANSFER PENDING'], 0)['status']);
        $this->assertSame(29.5, $service->cheeseStatus(['cheese_board' => 59, 'pending_amount' => 100, 'payment_status' => 'SUCCESS'], 29.5)['pending']);
    }
}
