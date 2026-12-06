<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $service = $this->route('service');

        return [
            'program_id' => ['sometimes', 'nullable', 'integer', 'exists:programs,id'],
            'specialization_id' => ['sometimes', 'nullable', 'integer', 'exists:specializations,id'],
            'code' => [$creating ? 'required' : 'sometimes', 'string', 'max:30', 'alpha_dash', Rule::unique('services', 'code')->ignore($service?->id)],
            'name' => [$creating ? 'required' : 'sometimes', 'array'],
            'name.ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:150'],
            'name.en' => ['nullable', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'array'],
            'description.ar' => ['nullable', 'string', 'max:10000'],
            'description.en' => ['nullable', 'string', 'max:10000'],
            'type' => [$creating ? 'required' : 'sometimes', Rule::in(['consultation', 'assessment', 'therapy', 'group'])],
            'duration_minutes' => [$creating ? 'required' : 'sometimes', 'integer', 'min:5', 'max:1440'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'bookable_by_parent' => ['sometimes', 'boolean'],
            'requires_approval' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
