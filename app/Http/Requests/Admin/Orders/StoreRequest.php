<?php

namespace App\Http\Requests\Admin\Orders;

use App\Http\Requests\Admin\Profile\ShowRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends ShowRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:tbl_users,id'], 'booking_place_id' => ['required', 'integer', 'exists:tbl_booking_places,id'],
            'tickets' => ['nullable', 'integer', 'between:0,100000'],
            'ten_people' => ['nullable', 'array', 'max:500'], 'ten_people.*' => ['required', 'integer', 'between:1,10'],
            'twelve_people' => ['nullable', 'array', 'max:500'], 'twelve_people.*' => ['required', 'integer', 'between:1,13'],
            'total_amount' => ['nullable', 'decimal:0,2', 'between:0,9999999.99'], 'deposit_amount' => ['nullable', 'decimal:0,2', 'between:0,9999999.99'],
            'discount' => ['required', 'decimal:0,2', 'between:0,9999999.99'], 'request' => ['nullable', 'string', 'max:10000'], 'comments' => ['nullable', 'string', 'max:10000'],
            'payment_status' => ['required', Rule::in(['SUCCESS', 'PENDING', 'CANCEL', 'BANK TRANSFER DEPOSIT', 'BANK TRANSFER PENDING', 'BANK TRANSFER SUCCESS'])],
        ];
    }
}
