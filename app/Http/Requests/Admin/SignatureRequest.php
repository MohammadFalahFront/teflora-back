<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** A signature image: PNG (transparent is best), JPG or WEBP, up to 512 KB. */
class SignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware decides
    }

    public function rules(): array
    {
        return [
            'signature' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:512'],
        ];
    }
}
