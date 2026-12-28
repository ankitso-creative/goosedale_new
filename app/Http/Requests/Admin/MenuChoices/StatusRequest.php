<?php

namespace App\Http\Requests\Admin\MenuChoices;

class StatusRequest extends FilterRequest
{
    public function rules(): array
    {
        return ['status' => ['required', 'integer', 'in:0,1']];
    }
}
