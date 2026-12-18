<?php

namespace App\Http\Requests\Admin\VisitorRequest;

use Illuminate\Foundation\Http\FormRequest;

class VisitorRequestIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contacted' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}
