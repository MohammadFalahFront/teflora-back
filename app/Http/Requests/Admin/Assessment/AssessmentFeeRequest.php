<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/** fee: what the parent pays for this assessment; null = no fee. */
class AssessmentFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return ['fee' => ['present', 'nullable', 'numeric', 'min:0', 'max:100000']];
    }
}
