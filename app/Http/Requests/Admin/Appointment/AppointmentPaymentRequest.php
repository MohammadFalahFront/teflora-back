<?php

namespace App\Http\Requests\Admin\Appointment;

use Illuminate\Foundation\Http\FormRequest;

/** method: cash | card, or null to undo. */
class AppointmentPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return ['method' => ['present', 'nullable', 'in:cash,card']];
    }
}
