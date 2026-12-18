<?php

namespace App\Http\Requests\Admin\Report;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What was typed on the report's pages, sent whole each time:
 * case_description, consultations.{id}.{health, consultant_recommendations, home_recommendations[], notes},
 * assessments.{id}.{hidden_levels[], summary.{level_id}[{symbol, name, strengths[], weaknesses[], practice[]}]},
 * conclusion, team[{user_id, name, role, specialty}].
 */
class UpdateReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware decides
    }

    public function rules(): array
    {
        $long = ['nullable', 'string', 'max:10000'];
        $line = ['nullable', 'string', 'max:2000'];

        return [
            'content' => ['required', 'array'],
            'content.case_description' => $long,
            'content.conclusion' => $long,
            'content.consultations' => ['sometimes', 'array'],
            'content.consultations.*' => ['array'],
            'content.consultations.*.health' => $long,
            'content.consultations.*.consultant_recommendations' => $long,
            'content.consultations.*.notes' => $long,
            'content.consultations.*.home_recommendations' => ['sometimes', 'array', 'max:50'],
            'content.consultations.*.home_recommendations.*' => $line,
            'content.assessments' => ['sometimes', 'array'],
            'content.assessments.*' => ['array'],
            'content.assessments.*.hidden_levels' => ['sometimes', 'array'],
            'content.assessments.*.hidden_levels.*' => ['integer'],
            'content.assessments.*.summary' => ['sometimes', 'array'],
            'content.assessments.*.summary.*' => ['array'],
            'content.assessments.*.summary.*.*' => ['array'],
            'content.assessments.*.summary.*.*.symbol' => ['nullable', 'string', 'max:50'],
            'content.assessments.*.summary.*.*.name' => ['nullable', 'string', 'max:255'],
            'content.assessments.*.summary.*.*.strengths' => ['sometimes', 'array', 'max:100'],
            'content.assessments.*.summary.*.*.strengths.*' => $line,
            'content.assessments.*.summary.*.*.weaknesses' => ['sometimes', 'array', 'max:100'],
            'content.assessments.*.summary.*.*.weaknesses.*' => $line,
            'content.assessments.*.summary.*.*.practice' => ['sometimes', 'array', 'max:100'],
            'content.assessments.*.summary.*.*.practice.*' => $line,
            'content.team' => ['sometimes', 'array', 'max:12'],
            'content.team.*' => ['array'],
            'content.team.*.user_id' => ['nullable', 'integer'],
            'content.team.*.name' => ['nullable', 'string', 'max:150'],
            'content.team.*.role' => ['nullable', 'string', 'max:150'],
            'content.team.*.specialty' => ['nullable', 'string', 'max:150'],
        ];
    }
}
