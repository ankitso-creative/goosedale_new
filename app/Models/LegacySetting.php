<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacySetting extends Model
{
    protected $table = 'tbl_settings';

    public $timestamps = false;

    protected $fillable = ['type', 'value'];
}
