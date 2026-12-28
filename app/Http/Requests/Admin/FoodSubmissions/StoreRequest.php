<?php

namespace App\Http\Requests\Admin\FoodSubmissions;

use App\Http\Requests\Admin\Profile\ShowRequest;

class StoreRequest extends ShowRequest
{
    protected function prepareForValidation(): void
    {
        $rows = $this->input('dietary');
        if (is_array($rows)) {
            $this->merge(['dietary' => array_values(array_filter($rows, fn ($row) => ! is_array($row) || count(array_filter($row, fn ($value) => $value !== null && $value !== '')) > 0))]);
        }
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:tbl_users,id'], 'date' => ['required', 'date_format:Y-m-d', 'before:2038-01-01'],
            'email' => ['required', 'email', 'max:255'], 'phone' => ['required', 'string', 'max:255'],
            'menu' => ['required', 'array', 'min:1', 'max:500'], 'menu.*' => ['array:first_name,last_name,starter,mains,accompaniments,desserts'],
            'menu.*.first_name' => ['required', 'string', 'max:255'], 'menu.*.last_name' => ['required', 'string', 'max:255'],
            'menu.*.starter' => ['required', 'string', 'max:255'], 'menu.*.mains' => ['required', 'string', 'max:255'],
            'menu.*.accompaniments' => ['nullable', 'string', 'max:255'], 'menu.*.desserts' => ['required', 'string', 'max:255'],
            'dietary' => ['nullable', 'array', 'max:500'], 'dietary.*' => ['array:name,type,details'],
            'dietary.*.name' => ['required', 'string', 'max:255'], 'dietary.*.type' => ['nullable', 'string', 'max:255'], 'dietary.*.details' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:10000'], 'drinks' => ['nullable', 'string', 'max:10000'], 'cheese_board_quantity' => ['required', 'integer', 'between:0,20'],
        ];
    }
}
