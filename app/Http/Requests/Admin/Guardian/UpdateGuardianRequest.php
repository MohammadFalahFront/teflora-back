<?php

namespace App\Http\Requests\Admin\Guardian;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Send only what changes; a new password (set by staff) ends the parent's open sessions. */
class UpdateGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        $id = $this->route('guardian')?->id;

        return [
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^[0-9+\s()\-]{7,20}$/', Rule::unique('users', 'phone')->ignore($id)],
            'password' => ['sometimes', 'string', 'max:255', Password::min(8), 'confirmed'],
            'status' => ['sometimes', Rule::enum(UserStatus::class)],
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
        ];
    }
}
