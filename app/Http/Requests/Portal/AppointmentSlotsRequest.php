<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

/** consultant_id: only this consultant's free times; without it, the times any consultant is free. */
class AppointmentSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['consultant_id' => ['sometimes', 'nullable', 'integer']];
    }
}
