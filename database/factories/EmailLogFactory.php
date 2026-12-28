<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EmailLogFactory extends Factory
{
    public function definition(): array
    {
        return ['description' => '<p>Message</p>', 'email_to' => fake()->safeEmail(), 'subject' => 'Booking message', 'action' => 'sent', 'role' => 'customer', 'created_on' => time(), 'updated_on' => time()];
    }
}
