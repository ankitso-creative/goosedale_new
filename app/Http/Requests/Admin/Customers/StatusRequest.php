<?php

namespace App\Http\Requests\Admin\Customers;

class StatusRequest extends FilterRequest
{
    public function rules(): array
    {
        return ['status' => ['required', 'integer', 'in:0,1']];
    }
}
