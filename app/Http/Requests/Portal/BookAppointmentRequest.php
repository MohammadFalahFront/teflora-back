<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

/** starts_at: "Y-m-d H:i" in the center's time zone, one of the offered slots; consultant_id: the chosen consultant (booking only). */
class BookAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'string', 'date_format:Y-m-d H:i', 'regex:/^\d{4}-\d{2}-\d{2} ([01]\d|2[0-3]):(00|30)$/'],
            'consultant_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
