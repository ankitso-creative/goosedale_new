<?php

namespace App\Http\Requests\Admin\MenuChoices;

class StoreRequest extends FilterRequest
{
    public function rules(): array
    {
        return ['menu_name' => ['required', 'string', 'max:255'], 'category' => ['required', 'integer', 'between:1,5'], 'event_type' => ['required', 'integer', 'in:0,1']];
    }

    public function attributes(): array
    {
        return ['menu_name' => 'menu name', 'event_type' => 'event type'];
    }
}
