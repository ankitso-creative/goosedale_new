<?php

namespace Database\Factories;

use App\Models\DrinksOrder;
use App\Models\LegacyCustomer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DrinksOrder>
 */
class DrinksOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => LegacyCustomer::factory(), 'event_date' => Carbon::parse('2030-12-31', config('legacy.timezone'))->timestamp,
            'company_name' => '', 'booking_contact' => fake()->name(), 'contact_email' => fake()->safeEmail(), 'contact_mobile' => '0123456789',
            'total_guests' => 2, 'order_details' => serialize([['section' => 'Packages', 'name' => 'NYE Drinks Package', 'description' => 'Wine and tokens', 'price' => 31.50, 'units' => 2, 'total' => 63]]),
            'grand_total' => '63.00', 'drinks_amount_total' => '63.00', 'drinks_amount_paid' => '0.00', 'drinks_order_pdf' => '', 'payment_status' => 'SUCCESS', 'transaction_id' => '', 'paid_on' => null, 'created_on' => time(), 'updated_on' => time(),
        ];
    }
}
