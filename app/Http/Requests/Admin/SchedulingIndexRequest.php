<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SchedulingIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'employee_id' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
            'shift_id' => ['sometimes', 'nullable', 'integer', 'exists:shifts,id'],
            'room_id' => ['sometimes', 'nullable', 'integer', 'exists:rooms,id'],
            'program_id' => ['sometimes', 'nullable', 'integer', 'exists:programs,id'],
            'specialization_id' => ['sometimes', 'nullable', 'integer', 'exists:specializations,id'],
            'child_id' => ['sometimes', 'nullable', 'integer', 'exists:children,id'],
            'service_id' => ['sometimes', 'nullable', 'integer', 'exists:services,id'],
            'type' => ['sometimes', 'nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'acceptance' => ['sometimes', 'nullable', 'string', 'max:30'],
            'day_of_week' => ['sometimes', 'nullable', 'integer', 'between:0,6'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:date_from'],
        ];
    }
}
