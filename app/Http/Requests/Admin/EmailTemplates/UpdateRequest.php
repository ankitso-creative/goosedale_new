<?php

namespace App\Http\Requests\Admin\EmailTemplates;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_admin === true;
    }

    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:255'], 'subject' => ['required', 'string', 'max:255'], 'description' => ['required', 'string', 'max:100000'], 'who_receive' => ['required', 'string', 'max:255'], 'other' => ['required', 'string', 'max:255']];
    }
}
