<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "new" or "continue" (the child's last assessment), and the assessment's color. */
class StartAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware or the service decides
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['new', 'continue'])],
            'color' => ['required', 'string', Rule::in(config('booking.assessment_colors'))],
        ];
    }
}
