<?php

namespace Database\Factories;

use App\Models\FoodSubmission;
use App\Models\LegacyCustomer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FoodSubmission>
 */
class FoodSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => LegacyCustomer::factory(), 'name' => fake()->name(), 'email' => fake()->safeEmail(), 'phone' => '0123456789',
            'number_of_guest' => 1, 'date' => Carbon::parse('2030-12-20', config('legacy.timezone'))->timestamp,
            'food_details' => serialize([['first_name' => 'Alex', 'last_name' => 'Guest', 'starter' => 'Soup', 'mains' => 'Roast', 'desserts' => 'Cake']]),
            'drinks' => '', 'name_list' => serialize([]), 'description' => '', 'menu_order_pdf' => '', 'added_by' => 'Admin', 'created_on' => time(), 'updated_on' => time(),
        ];
    }
}
