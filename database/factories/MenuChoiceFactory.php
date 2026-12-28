<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MenuChoiceFactory extends Factory
{
    public function definition(): array
    {
        return ['menu_name' => fake()->words(3, true), 'category' => 1, 'event_type' => 0, 'status' => 1, 'created_on' => time(), 'updated_on' => time()];
    }
}
