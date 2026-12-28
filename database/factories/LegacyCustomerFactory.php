<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LegacyCustomerFactory extends Factory
{
    public function definition(): array
    {
        return ['first_name' => fake()->firstName(), 'last_name' => fake()->lastName(), 'name' => fake()->name(), 'email' => fake()->unique()->safeEmail(), 'password' => 'Test-password123!', 'phone' => '0123456789', 'address_one' => 'Address', 'post_code' => 'NG1 1AA', 'city' => 'Nottingham', 'country' => 'UK', 'status' => 1, 'created_on' => time(), 'updated_on' => time()];
    }
}
