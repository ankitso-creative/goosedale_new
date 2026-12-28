<?php

namespace Tests\Feature;

use App\Jobs\Admin\SendBookingEmail;
use App\Models\BookingOrder;
use App\Models\BookingPlace;
use App\Models\FoodSubmission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BookingConsistencyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_availability_excludes_only_the_booking_being_edited(): void
    {
        $event = BookingPlace::factory()->create(['category' => 0, 'table_of_ten' => 2, 'table_of_twelve' => 1]);
        $booking = BookingOrder::factory()->create(['table_booking_date' => $event->table_booking_date, 'tickets' => 0, 'table_details' => serialize(['table_size_of_ten' => 1, 'table_size_of_ten_people' => [8]])]);
        BookingOrder::factory()->create(['table_booking_date' => $event->table_booking_date, 'tickets' => 0, 'table_details' => serialize(['table_size_of_ten' => 1, 'table_size_of_ten_people' => [6]])]);
        $this->get('/admin/orders/availability/'.$event->id)->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->getJson('/admin/orders/availability/'.$event->id)->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->getJson('/admin/orders/availability/'.$event->id)->assertOk()->assertJsonPath('data.ten', 0);
        $this->getJson('/admin/orders/availability/'.$event->id.'?order_id='.$booking->id)->assertOk()->assertJsonPath('data.ten', 1)->assertJsonPath('data.twelve', 1)->assertJsonPath('data.event.price', $event->price);
        $this->getJson('/admin/orders/availability/'.$event->id.'?order_id=999999999')->assertUnprocessable()->assertJsonValidationErrors('order_id');
    }

    public function test_event_capacity_cannot_be_reduced_below_existing_bookings(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin');
        $date = Carbon::parse('2031-12-20', config('legacy.timezone'))->timestamp;
        $event = BookingPlace::factory()->create(['table_booking_date' => $date, 'category' => 0, 'table_of_ten' => 2, 'table_of_twelve' => 1]);
        BookingOrder::factory()->create(['table_booking_date' => $date, 'tickets' => 0, 'table_details' => serialize(['table_size_of_ten' => 2, 'table_size_of_twelve' => 1])]);
        $values = ['table_booking_date' => '2031-12-20', 'category' => 0, 'table_of_ten' => 1, 'table_of_twelve' => 1, 'price' => '25.00', 'discount' => 0];
        $this->put('/admin/booking-places/'.$event->id, $values)->assertSessionHasErrors('table_of_ten');
        $this->assertSame(2, $event->fresh()->table_of_ten);
        $values['table_of_ten'] = 3;
        $this->put('/admin/booking-places/'.$event->id, $values)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(3, $event->fresh()->table_of_ten);

        $date = Carbon::parse('2031-12-31', config('legacy.timezone'))->timestamp;
        $nye = BookingPlace::factory()->create(['table_booking_date' => $date, 'category' => 1, 'table_of_ten' => 10]);
        BookingOrder::factory()->create(['table_booking_date' => $date, 'tickets' => 8]);
        $values = array_replace($values, ['table_booking_date' => '2031-12-31', 'category' => 1, 'table_of_ten' => 7, 'table_of_twelve' => 0]);
        $this->put('/admin/booking-places/'.$nye->id, $values)->assertSessionHasErrors('table_of_ten');
        $this->assertSame(10, $nye->fresh()->table_of_ten);
    }

    public function test_booking_cannot_drop_guests_who_already_have_submitted_menus(): void
    {
        Queue::fake([SendBookingEmail::class]);
        $event = BookingPlace::factory()->create(['category' => 0, 'table_of_ten' => 1]);
        $booking = BookingOrder::factory()->create(['table_booking_date' => $event->table_booking_date, 'tickets' => 0, 'table_details' => serialize(['table_size_of_ten' => 1, 'table_size_of_ten_people' => [4]])]);
        FoodSubmission::factory()->create(['user_id' => $booking->user_id, 'date' => $event->table_booking_date, 'number_of_guest' => 4]);
        $values = ['user_id' => $booking->user_id, 'booking_place_id' => $event->id, 'ten_people' => [3], 'discount' => 0, 'payment_status' => 'PENDING'];
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->put('/admin/orders/'.$booking->id, $values)->assertSessionHasErrors('tickets');
        $this->assertSame([4], $booking->fresh()->tableDetails()['table_size_of_ten_people']);
        Queue::assertNothingPushed();
    }

    public function test_booking_form_exposes_authenticated_availability_and_calculation_controls(): void
    {
        $event = BookingPlace::factory()->create();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/orders/create')->assertOk()
            ->assertSee('data-booking-form', false)->assertSee(route('admin.orders.availability', $event->id), false)
            ->assertSee('data-booking-estimate', false);
    }
}
