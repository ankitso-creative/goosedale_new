<?php

namespace App\Http\Requests\Admin\Orders;

use App\Http\Requests\Admin\Profile\ShowRequest;
use Illuminate\Validation\Rule;

class EmailRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['kind' => ['required', Rule::in(['confirmation', 'reminder'])]];
    }
}
