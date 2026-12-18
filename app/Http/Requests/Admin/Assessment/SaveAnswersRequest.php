<?php

namespace App\Http\Requests\Admin\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/** Answers as they are given: 0, 0.5 or 1 (after a ½ in the continued assessment: 0 or 0.5). */
class SaveAnswersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware or the service decides
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1', 'max:500'],
            'answers.*.item_id' => ['required', 'integer'],
            'answers.*.score' => ['required', 'numeric', 'in:0,0.5,1'],
        ];
    }
}
