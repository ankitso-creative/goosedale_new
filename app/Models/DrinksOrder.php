<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrinksOrder extends Model
{
    use HasFactory;

    protected $table = 'tbl_drinks_orders';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(LegacyCustomer::class, 'user_id');
    }

    public function details(string $field): array
    {
        $data = @unserialize((string) $this->getAttribute($field), ['allowed_classes' => false]);

        return is_array($data) ? $data : [];
    }
}
