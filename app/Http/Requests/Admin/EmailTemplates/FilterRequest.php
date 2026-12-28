<?php

namespace App\Http\Requests\Admin\EmailTemplates;

use Illuminate\Foundation\Http\FormRequest;

class FilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_admin === true;
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:255'], 'per_page' => ['nullable', 'integer', 'between:1,100'], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
