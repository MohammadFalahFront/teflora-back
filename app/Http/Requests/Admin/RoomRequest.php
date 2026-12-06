<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'array'],
            'name.ar' => [$required, 'string', 'max:100'],
            'name.en' => ['nullable', 'string', 'max:100'],
            'type' => [$required, 'string', 'max:20'],
            'capacity' => [$required, 'integer', 'min:1', 'max:255'],
            'has_camera' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
