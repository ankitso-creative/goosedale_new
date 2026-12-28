<?php

namespace App\Http\Requests\Admin\Profile;

use Illuminate\Foundation\Http\FormRequest;

class ShowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_admin === true;
    }

    public function rules(): array
    {
        return [];
    }
}
