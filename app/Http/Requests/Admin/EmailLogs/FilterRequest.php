<?php

namespace App\Http\Requests\Admin\EmailLogs;

use App\Http\Requests\Admin\Profile\ShowRequest;

class FilterRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['email_to' => ['nullable', 'string', 'max:255'], 'subject' => ['nullable', 'string', 'max:255'], 'action' => ['nullable', 'string', 'max:255'], 'role' => ['nullable', 'string', 'max:255'], 'per_page' => ['nullable', 'integer', 'between:1,100'], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
