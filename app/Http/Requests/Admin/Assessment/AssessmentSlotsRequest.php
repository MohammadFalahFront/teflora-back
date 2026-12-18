<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/** A specialist's free start times on a day. */
class AssessmentSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware or the service decides
    }

    public function rules(): array
    {
        return [
            'specialist_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'ignore_assessment_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
