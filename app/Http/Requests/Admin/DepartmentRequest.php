<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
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
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'kind' => [$required, Rule::in(['clinical', 'administrative', 'support'])],
            'head_employee_id' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
            'deputy_employee_id' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:32767'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
