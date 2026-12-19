<?php

namespace App\Http\Requests\Admin\SupportMessage;

use Illuminate\Foundation\Http\FormRequest;

class ReplySupportMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware decides
    }

    public function rules(): array
    {
        return [
            'reply' => ['required', 'string', 'min:2', 'max:5000'],
        ];
    }
}
