<?php

namespace App\Http\Requests\Admin\Orders;

use App\Http\Requests\Admin\Profile\ShowRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailabilityRequest extends ShowRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return parent::authorize();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['nullable', 'integer', 'min:1', 'exists:tbl_order,id'],
        ];
    }
}
