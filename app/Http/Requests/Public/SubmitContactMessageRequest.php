<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

/** The public «تواصل معنا» form. `website` is a hidden trap field: people leave it empty, bots fill it. */
class SubmitContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s()\-]{7,20}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function isBot(): bool
    {
        return filled($this->input('website'));
    }
}
