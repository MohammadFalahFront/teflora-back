<?php

namespace App\Http\Requests\Portal\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The parent's own name, email, phone and language; the same rules as at sign-up. */
class UpdateParentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^[0-9+\s()\-]{7,20}$/', Rule::unique('users', 'phone')->ignore($id)],
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
        ];
    }
}
