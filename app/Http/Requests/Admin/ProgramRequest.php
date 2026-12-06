<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $program = $this->route('program');

        return [
            'slug' => [$creating ? 'required' : 'sometimes', 'string', 'max:255', 'alpha_dash', Rule::unique('programs', 'slug')->ignore($program?->id)],
            'name' => [$creating ? 'required' : 'sometimes', 'array'],
            'name.ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:150'],
            'name.en' => ['nullable', 'string', 'max:150'],
            'short_description' => ['sometimes', 'nullable', 'array'],
            'short_description.ar' => ['nullable', 'string', 'max:500'],
            'short_description.en' => ['nullable', 'string', 'max:500'],
            'description' => ['sometimes', 'nullable', 'array'],
            'description.ar' => ['nullable', 'string', 'max:10000'],
            'description.en' => ['nullable', 'string', 'max:10000'],
            'min_age_months' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1200'],
            'max_age_months' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1200'],
            'max_children' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:255'],
            'monthly_fee' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:50'],
            'show_on_website' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:32767'],
        ];
    }
}
