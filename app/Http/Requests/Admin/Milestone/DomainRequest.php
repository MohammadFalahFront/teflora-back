<?php

namespace App\Http\Requests\Admin\Milestone;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create and update of a domain; on update send only what changes. */
class DomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:100'],
            'symbol' => [$required, 'string', 'max:30', Rule::unique('milestone_domains', 'symbol')->ignore($this->route('domain'))],
            'chart_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
