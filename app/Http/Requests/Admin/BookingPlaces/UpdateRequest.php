<?php

namespace App\Http\Requests\Admin\BookingPlaces;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_admin === true;
    }

    public function rules(): array
    {
        return ['table_booking_date' => ['required', 'date_format:Y-m-d', 'before:2038-01-19'], 'table_of_ten' => ['required', 'integer', 'between:0,100000'], 'table_of_twelve' => ['required', 'integer', 'between:0,100000'], 'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'], 'discount' => ['required', 'integer', 'between:0,100'], 'category' => ['required', 'integer', 'in:0,1'], 'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'extensions:jpg,jpeg,png', 'max:20048']];
    }
}
