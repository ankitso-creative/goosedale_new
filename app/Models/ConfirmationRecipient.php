<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfirmationRecipient extends Model
{
    use HasFactory;

    protected $table = 'tbl_confirmation_mail';

    public $timestamps = false;

    protected $fillable = ['email', 'status', 'created_on', 'updated_on'];

    protected function casts(): array
    {
        return ['status' => 'integer'];
    }
}
