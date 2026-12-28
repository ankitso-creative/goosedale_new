<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.config('media.max_kb'),
                'mimes:jpg,jpeg,png,webp,pdf,mp4,webm',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf,video/mp4,video/webm',
                'extensions:jpg,jpeg,png,webp,pdf,mp4,webm'],
            'visibility' => ['required', 'in:private,public'],
        ];
    }
}
