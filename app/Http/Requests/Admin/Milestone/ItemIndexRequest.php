<?php

namespace App\Http\Requests\Admin\Milestone;

use Illuminate\Foundation\Http\FormRequest;

/** The page reads one level (its tab) at a time. */
class ItemIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return ['level_id' => ['required', 'integer', 'exists:milestone_levels,id']];
    }
}
