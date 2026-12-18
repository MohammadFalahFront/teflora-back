<?php

namespace App\Http\Requests\Admin\Recommendation;

use Illuminate\Foundation\Http\FormRequest;

class CreateRecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return self::recommendationRules();
    }

    /** @return array<string, array<int, string>> */
    public static function recommendationRules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:150'],
            'body' => [$required, 'string', 'max:5000'],
            'specialization_id' => ['sometimes', 'nullable', 'integer', 'exists:specializations,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
