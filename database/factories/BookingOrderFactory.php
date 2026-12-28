<?php

namespace Database\Factories;

use App\Models\BookingOrder;
use App\Models\LegacyCustomer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingOrder>
 */
class BookingOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => LegacyCustomer::factory(),
            'tickets' => 2, 'deposit_amount' => '40.00', 'discount' => '0', 'pending_amount' => '160.00',
            'cheese_board' => '0', 'total_amount' => '200.00',
            'table_booking_date' => Carbon::parse('2030-12-31', config('legacy.timezone'))->timestamp,
            'table_details' => serialize([]), 'request' => '', 'comments' => null,
            'transaction_id' => '0', 'payment_status' => 'SUCCESS', 'confirmation_email_is_sent' => 0,
            'ticket_qr_code' => '', 'ticket_pdf' => '', 'menu_added' => 0, 'payment_method' => 1,
            'payment_paid_status' => '', 'second_payment_status' => '', 'created_on' => time(), 'updated_on' => time(),
        ];
    }
}
