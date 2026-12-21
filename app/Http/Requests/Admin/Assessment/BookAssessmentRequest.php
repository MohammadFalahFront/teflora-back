<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/** Staff book a specialist and a time ("Y-m-d H:i" in the center's time, on :00 or :30). */
class BookAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware or the service decides
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'consultation_id' => ['sometimes', 'nullable', 'integer', 'exists:consultations,id'],
            'specialist_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'regex:/:(00|30)$/'],
            // Left out: the assessment fee of the booking settings.
            'fee' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }
}
