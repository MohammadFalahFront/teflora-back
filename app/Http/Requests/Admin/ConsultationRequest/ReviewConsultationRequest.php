<?php

namespace App\Http\Requests\Admin\ConsultationRequest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** decision: accepted | rejected, with an optional note the parent reads. */
class ReviewConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
