<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class WorkingHourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'shift_id' => ['sometimes', 'nullable', 'integer', 'exists:shifts,id'],
            'employee_id' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
            'day_of_week' => [$required, 'integer', 'between:0,6'],
            'start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'is_day_off' => ['sometimes', 'boolean'],
            'effective_from' => ['sometimes', 'nullable', 'date'],
            'effective_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:effective_from'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $workingHour = $this->route('workingHour');
            $shiftId = $this->input('shift_id', $workingHour?->shift_id);
            $employeeId = $this->input('employee_id', $workingHour?->employee_id);
            if ($shiftId && $employeeId) {
                $validator->errors()->add('shift_id', __('messages.scheduling.hours_scope'));
            }

            $dayOff = $this->input('is_day_off', $workingHour?->is_day_off ?? false);
            if ($dayOff) {
                return;
            }

            $start = $this->input('start_time', $workingHour?->start_time);
            $end = $this->input('end_time', $workingHour?->end_time);
            if (! $start) {
                $validator->errors()->add('start_time', __('validation.required', ['attribute' => 'start time']));
            }
            if (! $end) {
                $validator->errors()->add('end_time', __('validation.required', ['attribute' => 'end time']));
            }
            if ($start && $end && $end <= $start) {
                $validator->errors()->add('end_time', __('validation.after', ['attribute' => 'end time', 'date' => 'start time']));
            }
        }];
    }
}
