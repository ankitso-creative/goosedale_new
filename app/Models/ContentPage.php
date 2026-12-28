<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContentPage extends Model
{
    use HasFactory;

    protected $table = 'tbl_pages';

    public $timestamps = false;

    protected $fillable = ['title', 'description', 'slug', 'created_on'];
}
