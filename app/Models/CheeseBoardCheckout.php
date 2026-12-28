<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheeseBoardCheckout extends Model
{
    protected $table = 'tbl_cheese_board_checkout';

    public $timestamps = false;

    protected $guarded = ['*'];
}
