<?php

namespace App\Http\Requests\Admin\DrinksOrders;

use App\Http\Requests\Admin\Profile\ShowRequest;

class StoreRequest extends ShowRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:tbl_users,id'], 'event_date' => ['required', 'date_format:Y-m-d', 'before:2038-01-01'],
            'company_name' => ['nullable', 'string', 'max:255'], 'booking_contact' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'], 'contact_mobile' => ['required', 'string', 'max:50'], 'total_guests' => ['required', 'integer', 'between:1,100000'],
            'items' => ['required', 'array', 'min:1', 'max:100'], 'items.*' => ['array:section,name,description,price,units'],
            'items.*.section' => ['required', 'string', 'max:255'], 'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:2000'], 'items.*.price' => ['required', 'decimal:0,2', 'between:0,99999.99'], 'items.*.units' => ['required', 'integer', 'between:0,10000'],
        ];
    }
}
