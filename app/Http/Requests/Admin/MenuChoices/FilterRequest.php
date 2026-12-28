<?php

namespace App\Http\Requests\Admin\MenuChoices;

use Illuminate\Foundation\Http\FormRequest;

class FilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_admin === true;
    }

    public function rules(): array
    {
        return ['menu_name' => ['nullable', 'string', 'max:255'], 'category' => ['nullable', 'integer', 'between:1,5'], 'event_type' => ['nullable', 'integer', 'in:0,1'], 'status' => ['nullable', 'integer', 'in:0,1'], 'per_page' => ['nullable', 'integer', 'between:1,100'], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
