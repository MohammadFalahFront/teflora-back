<?php

namespace App\Http\Requests\Admin\Child;

use Illuminate\Foundation\Http\FormRequest;

/** One file per request: pdf or image, up to 10 MB. Used by the dashboard and the portal. */
class StoreChildAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'title' => ['nullable', 'string', 'max:150'],
        ];
    }
}
