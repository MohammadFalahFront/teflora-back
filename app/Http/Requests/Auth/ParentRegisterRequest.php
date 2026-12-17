<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Parent portal sign-up (type and status are set by the service, never by the payload). */
class ParentRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s()\-]{7,20}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'max:255', Password::min(8), 'confirmed'],
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
        ];
    }
}
