<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuChoice extends Model
{
    use HasFactory;

    protected $table = 'tbl_manu_choices';

    public $timestamps = false;

    protected $fillable = ['menu_name', 'category', 'event_type', 'status', 'created_on', 'updated_on'];

    protected function casts(): array
    {
        return ['category' => 'integer', 'event_type' => 'integer', 'status' => 'integer'];
    }
}
