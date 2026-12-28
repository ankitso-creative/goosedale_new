<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_admin === true;
    }

    public function rules(): array
    {
        return ['year' => ['nullable', 'integer', 'between:1970,2037']];
    }
}
