<?php

namespace App\Http\Requests\Admin\Guardian;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Creates a parent account from the dashboard (the type is set by the service). */
class CreateGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\s()\-]{7,20}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'max:255', Password::min(8), 'confirmed'],
            'status' => ['sometimes', Rule::enum(UserStatus::class)],
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
        ];
    }
}
