<?php

namespace App\Http\Requests\Admin\Recommendation;

use Illuminate\Foundation\Http\FormRequest;

class RecommendationOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['specialization_id' => ['sometimes', 'nullable', 'integer']];
    }
}
