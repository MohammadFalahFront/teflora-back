<?php

namespace App\Http\Requests\Admin\Report;

use Illuminate\Foundation\Http\FormRequest;

/** A new report: the child and which of its finished consultations and assessments it covers (at least one). */
class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware decides
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'consultation_ids' => ['present', 'array', 'max:20'],
            'consultation_ids.*' => ['integer', 'distinct'],
            'assessment_ids' => ['present', 'array', 'max:20'],
            'assessment_ids.*' => ['integer', 'distinct'],
        ];
    }
}
