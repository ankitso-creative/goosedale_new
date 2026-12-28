<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingPlace extends Model
{
    use HasFactory;

    protected $table = 'tbl_booking_places';

    public $timestamps = false;

    protected $fillable = ['table_booking_date', 'table_of_ten', 'table_of_twelve', 'numbers_of_table', 'price', 'discount', 'category', 'attachment', 'status', 'sold', 'created_on', 'updated_on'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'sold' => 'integer', 'category' => 'integer'];
    }
}
