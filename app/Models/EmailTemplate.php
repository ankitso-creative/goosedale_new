<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    use HasFactory;

    protected $table = 'tbl_mails';

    public $timestamps = false;

    protected $fillable = ['title', 'subject', 'description', 'who_receive', 'other', 'slug', 'created_on', 'updated_on'];
}
