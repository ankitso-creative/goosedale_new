<?php

namespace App\Http\Requests\Admin\DrinksOrders;

use App\Http\Requests\Admin\Profile\ShowRequest;

class PaymentRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['drinks_amount_paid' => ['required', 'decimal:0,2', 'between:0,99999999.99']];
    }
}
