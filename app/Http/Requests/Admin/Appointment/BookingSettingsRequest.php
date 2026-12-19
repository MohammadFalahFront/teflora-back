<?php

namespace App\Http\Requests\Admin\Appointment;

use Illuminate\Foundation\Http\FormRequest;

class BookingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'assessment_fee' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
        ];
    }
}
