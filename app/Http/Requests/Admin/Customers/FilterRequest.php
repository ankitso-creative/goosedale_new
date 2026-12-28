<?php

namespace App\Http\Requests\Admin\Customers;

use App\Http\Requests\Admin\Profile\ShowRequest;

class FilterRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['name' => ['nullable', 'string', 'max:255'], 'email' => ['nullable', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', 'integer', 'in:0,1'], 'per_page' => ['nullable', 'integer', 'between:1,100'], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
