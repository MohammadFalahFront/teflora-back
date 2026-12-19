<?php

namespace App\Http\Requests\Admin\Appointment;

use Illuminate\Foundation\Http\FormRequest;

/** method: cash | card, or null to undo; fee: the amount paid, for an appointment booked before a fee was set or charged differently. */
class AppointmentPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'method' => ['present', 'nullable', 'in:cash,card'],
            'fee' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }
}
