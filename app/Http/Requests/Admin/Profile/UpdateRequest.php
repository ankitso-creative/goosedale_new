<?php

namespace App\Http\Requests\Admin\Profile;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateRequest extends ShowRequest
{
    public function rules(): array
    {
        $sensitiveChange = $this->filled('password') || $this->input('email') !== $this->user('admin')?->email;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($this->user('admin')?->id)],
            'password' => ['nullable', 'string', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
            'current_password' => ['bail', Rule::requiredIf($sensitiveChange), 'nullable', 'string', 'max:1024', 'current_password:admin'],
        ];
    }

    public function attributes(): array
    {
        return ['current_password' => 'current password'];
    }

    public function messages(): array
    {
        return ['current_password.required' => 'Enter your current password to change your email or password.'];
    }
}
