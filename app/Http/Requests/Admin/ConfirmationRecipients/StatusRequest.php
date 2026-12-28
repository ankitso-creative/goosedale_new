<?php

namespace App\Http\Requests\Admin\ConfirmationRecipients;

class StatusRequest extends FilterRequest
{
    public function rules(): array
    {
        return ['status' => ['required', 'integer', 'in:0,1']];
    }
}
