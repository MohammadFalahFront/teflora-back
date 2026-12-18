<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\AssessmentStatus;
use Illuminate\Validation\Rule;

/** List filters. */
class AssessmentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware or the service decides
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', Rule::enum(AssessmentStatus::class)],
            'specialist_id' => ['sometimes', 'nullable', 'integer'],
            'date_from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'with_result' => ['sometimes', 'boolean'], // only those with at least one level done
            'date_to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
