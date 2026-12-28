<?php

namespace App\Http\Requests\Admin\Customers;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreRequest extends FilterRequest
{
    public function rules(): array
    {
        return ['first_name' => ['required', 'string', 'max:120'], 'last_name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:254', Rule::unique('tbl_users', 'email')->ignore($this->route('record'))], 'password' => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'max:72', Password::min(12)->mixedCase()->numbers()->symbols()], 'phone' => ['required', 'string', 'max:255'], 'address' => ['required', 'string', 'max:10000'], 'address_two' => ['nullable', 'string', 'max:10000'], 'post_code' => ['required', 'string', 'max:255'], 'city' => ['nullable', 'string', 'max:255'], 'state' => ['nullable', 'string', 'max:255'], 'country' => ['nullable', 'string', 'max:255'], 'mobile' => ['nullable', 'string', 'max:255']];
    }
}
