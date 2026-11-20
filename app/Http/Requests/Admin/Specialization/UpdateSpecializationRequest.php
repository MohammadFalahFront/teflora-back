<?php

namespace App\Http\Requests\Admin\Specialization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpecializationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'string', 'max:30', 'alpha_dash', Rule::unique('specializations', 'code')->ignore($this->route('specialization'))],
            'name' => ['sometimes', 'array'],
            'name.ar' => ['required_with:name', 'string', 'max:100'],
            'name.en' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
