<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BookingPlaceFactory extends Factory
{
    public function definition(): array
    {
        return ['table_booking_date' => time(), 'table_of_ten' => 1, 'table_of_twelve' => 1, 'numbers_of_table' => 2, 'price' => '25.00', 'discount' => 0, 'category' => 0, 'attachment' => '', 'status' => 1, 'sold' => 0, 'created_on' => time(), 'updated_on' => time()];
    }
}
