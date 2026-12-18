<?php

namespace App\Http\Requests\Admin\Appointment;

use Illuminate\Foundation\Http\FormRequest;

/** A new time ("Y-m-d H:i", center time) and optionally another consultant. Used to schedule custom-time requests too. */
class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'string', 'date_format:Y-m-d H:i', 'regex:/^\d{4}-\d{2}-\d{2} ([01]\d|2[0-3]):(00|30)$/'],
            'consultant_id' => [$this->routeIs('*.schedule') ? 'required' : 'nullable', 'integer', 'exists:users,id'],
        ];
    }
}
