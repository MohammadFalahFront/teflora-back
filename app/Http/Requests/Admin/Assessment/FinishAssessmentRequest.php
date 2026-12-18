<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/** The levels answered in this sitting; with levels left, close (true) or keep it to continue later (false). */
class FinishAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware or the service decides
    }

    public function rules(): array
    {
        return [
            'level_ids' => ['required', 'array', 'min:1', 'max:3'],
            'level_ids.*' => ['integer', 'exists:milestone_levels,id'],
            'close' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}
