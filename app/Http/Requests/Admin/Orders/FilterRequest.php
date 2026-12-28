<?php

namespace App\Http\Requests\Admin\Orders;

use App\Http\Requests\Admin\Profile\ShowRequest;
use Illuminate\Validation\Rule;

class FilterRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['view' => ['nullable', Rule::in(['successful', 'refunded', 'overdue', 'cancelled'])], 'user_id' => ['nullable', 'integer'], 'event_date' => ['nullable', 'date_format:Y-m-d', 'before:2038-01-01'], 'created_date' => ['nullable', 'date_format:Y-m-d', 'before:2038-01-01'], 'menu_added' => ['nullable', 'integer', 'in:0,1'], 'per_page' => ['nullable', 'integer', 'between:1,100'], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
