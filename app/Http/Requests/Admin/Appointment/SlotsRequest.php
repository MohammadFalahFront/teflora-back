<?php

namespace App\Http\Requests\Admin\Appointment;

use Illuminate\Foundation\Http\FormRequest;

class SlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'consultant_id' => ['sometimes', 'nullable', 'integer'],
            'ignore_appointment_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
