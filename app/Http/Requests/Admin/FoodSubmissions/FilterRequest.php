<?php

namespace App\Http\Requests\Admin\FoodSubmissions;

use App\Http\Requests\Admin\Profile\ShowRequest;

class FilterRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:255'], 'user_id' => ['nullable', 'integer'], 'event_date' => ['nullable', 'date_format:Y-m-d', 'before:2038-01-01'], 'page' => ['nullable', 'integer', 'min:1'], 'per_page' => ['nullable', 'integer', 'between:1,100']];
    }
}
