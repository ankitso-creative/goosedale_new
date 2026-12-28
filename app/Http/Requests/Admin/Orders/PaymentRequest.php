<?php

namespace App\Http\Requests\Admin\Orders;

use App\Http\Requests\Admin\Profile\ShowRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['payment_status' => ['required', Rule::in(['SUCCESS', 'PENDING', 'CANCEL', 'BANK TRANSFER DEPOSIT', 'BANK TRANSFER PENDING', 'BANK TRANSFER SUCCESS'])]];
    }
}
