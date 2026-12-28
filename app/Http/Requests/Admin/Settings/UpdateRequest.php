<?php

namespace App\Http\Requests\Admin\Settings;

use App\Http\Requests\Admin\Profile\ShowRequest;

class UpdateRequest extends ShowRequest
{
    public function rules(): array
    {
        return ['website_title' => ['required', 'string', 'max:255'], 'result_per_page' => ['required', 'integer', 'between:1,100'], 'phone' => ['nullable', 'string', 'max:100'], 'footer_text' => ['nullable', 'string', 'max:10000'], 'meta_title' => ['nullable', 'string', 'max:255'], 'meta_description' => ['nullable', 'string', 'max:1000'], 'befor_date' => ['nullable', 'date_format:Y-m-d', 'before:2038-01-19'], 'befor_discount' => ['required', 'numeric', 'between:0,100'], 'days' => ['nullable', 'array:wed,thr,sun'], 'days.wed' => ['nullable', 'numeric', 'between:0,100'], 'days.thr' => ['nullable', 'numeric', 'between:0,100'], 'days.sun' => ['nullable', 'numeric', 'between:0,100'], 'website_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'extensions:jpg,jpeg,png', 'max:20048']];
    }
}
