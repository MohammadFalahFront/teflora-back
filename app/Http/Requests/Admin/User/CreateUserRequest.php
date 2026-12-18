<?php

namespace App\Http\Requests\Admin\User;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Creates a staff (EMPLOYEE) account (the type is set by the service, never by the payload). */
class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
            'status' => ['sometimes', Rule::enum(UserStatus::class)],
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
            'specialization_id' => ['nullable', 'integer', Rule::exists('specializations', 'id')],
            'is_consultant' => ['sometimes', 'boolean'],
            'is_specialist' => ['sometimes', 'boolean'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')],
        ];
    }
}
