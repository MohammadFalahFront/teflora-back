<?php

namespace App\Http\Requests\Admin\Recommendation;

use Illuminate\Foundation\Http\FormRequest;

/** Send only what changes. */
class UpdateRecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return CreateRecommendationRequest::recommendationRules(partial: true);
    }
}
