<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingOrder extends Model
{
    use HasFactory;

    protected $table = 'tbl_order';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(LegacyCustomer::class, 'user_id');
    }

    public function tableDetails(): array
    {
        $data = @unserialize($this->table_details, ['allowed_classes' => false]);

        return is_array($data) ? $data : [];
    }
}
