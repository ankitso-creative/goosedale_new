<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EmailTemplateFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(), 'subject' => fake()->sentence(), 'description' => fake()->sentence(), 'who_receive' => fake()->sentence(), 'other' => fake()->sentence(), 'slug' => fake()->slug(), 'created_on' => time(), 'updated_on' => time()];
    }
}
