<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/** A new time, optionally with another specialist. */
class RescheduleAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware or the service decides
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'regex:/:(00|30)$/'],
            'specialist_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
