<?php

namespace App\Http\Requests\Admin\Appointment;

use Illuminate\Foundation\Http\FormRequest;

/** The reason the parent reads: required to cancel, optional to postpone or mark a no-show. */
class AppointmentReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return ['reason' => [$this->routeIs('*.cancel') ? 'required' : 'nullable', 'string', 'max:1000']];
    }
}
