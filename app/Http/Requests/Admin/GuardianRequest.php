<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class GuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $guardian = $this->route('guardian');

        return [
            'user' => [$creating ? 'required' : 'sometimes', 'array'],
            'user.email' => [$creating ? 'required' : 'sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($guardian?->user_id)],
            'user.phone' => [$creating ? 'required' : 'sometimes', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($guardian?->user_id)],
            'user.password' => [$creating ? 'required' : 'sometimes', 'string', Password::min(8), 'confirmed'],
            'user.password_confirmation' => [$creating ? 'required_with:user.password' : 'sometimes', 'string'],
            'user.status' => ['sometimes', Rule::enum(UserStatus::class)],
            'user.locale' => ['sometimes', Rule::in(['ar', 'en'])],
            'full_name' => [$creating ? 'required' : 'sometimes', 'array'],
            'full_name.ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'full_name.en' => ['nullable', 'string', 'max:100'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('guardians', 'national_id')->ignore($guardian?->id)],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:50'],
            'gender' => ['sometimes', 'nullable', Rule::in(['male', 'female'])],
            'secondary_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'occupation' => ['sometimes', 'nullable', 'string', 'max:255'],
            'workplace' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'district' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'preferred_contact' => ['sometimes', Rule::in(['phone', 'email', 'whatsapp'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ];
    }
}
