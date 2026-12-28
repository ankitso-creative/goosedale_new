<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class GalleryImageFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(), 'attachment' => '', 'created_on' => time(), 'updated_on' => time()];
    }
}
