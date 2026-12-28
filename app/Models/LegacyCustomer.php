<?php

namespace App\Models;

use App\Notifications\CustomerPasswordReset;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class LegacyCustomer extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomerPasswordReset($token));
    }

    protected $table = 'tbl_users';

    public $timestamps = false;

    protected $fillable = ['first_name', 'last_name', 'name', 'email', 'password', 'phone', 'address_one', 'address_two', 'post_code', 'city', 'state', 'country', 'mobile', 'status', 'created_on', 'updated_on'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'status' => 'integer'];
    }
}
