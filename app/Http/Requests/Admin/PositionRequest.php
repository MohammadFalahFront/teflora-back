<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'array'],
            'name.ar' => [$required, 'string', 'max:100'],
            'name.en' => ['nullable', 'string', 'max:100'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:positions,id'],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'org_level' => [$required, 'string', 'max:20'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:32767'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
