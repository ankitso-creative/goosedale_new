<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ConfirmationRecipientFactory extends Factory
{
    public function definition(): array
    {
        return ['email' => fake()->safeEmail(), 'status' => 1, 'created_on' => time(), 'updated_on' => time()];
    }
}
