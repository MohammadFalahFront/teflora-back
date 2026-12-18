<?php

namespace App\Http\Requests\Admin\VisitorRequest;

use Illuminate\Foundation\Http\FormRequest;

class MarkContactedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'contacted' => ['required', 'boolean'],
            'contact_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
