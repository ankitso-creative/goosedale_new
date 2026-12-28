<?php

namespace App\Http\Requests\Admin\BookingPlaces;

class SoldRequest extends FilterRequest
{
    public function rules(): array
    {
        return ['sold' => ['required', 'integer', 'in:0,1']];
    }
}
