<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class HolidayRequest extends FormRequest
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
            'start_date' => [$required, 'date'],
            'end_date' => [$required, 'date'],
            'is_recurring' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $holiday = $this->route('holiday');
            $start = $this->input('start_date', $holiday?->start_date?->toDateString());
            $end = $this->input('end_date', $holiday?->end_date?->toDateString());
            if ($start && $end && $end < $start) {
                $validator->errors()->add('end_date', __('validation.after_or_equal', ['attribute' => 'end date', 'date' => 'start date']));
            }
        }];
    }
}
