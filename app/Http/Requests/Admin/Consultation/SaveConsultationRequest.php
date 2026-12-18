<?php

namespace App\Http\Requests\Admin\Consultation;

use Illuminate\Foundation\Http\FormRequest;

/** The result as written so far; send only what changed. Finishing (route *.finish) requires the assessment decision. */
class SaveConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the service checks that this is the appointment's consultant
    }

    public function rules(): array
    {
        return [
            'health' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'consultant_recommendations' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'home_recommendations' => ['sometimes', 'nullable', 'array', 'max:30'],
            'home_recommendations.*' => ['nullable', 'string', 'max:1000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'needs_assessment' => $this->routeIs('*.finish') ? ['required', 'boolean'] : ['sometimes', 'nullable', 'boolean'],
            'assessment_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
