<?php

namespace App\Http\Requests\Admin\User;

use App\Enums\UserStatus;
use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],

            'status' => ['sometimes', 'nullable', Rule::enum(UserStatus::class)],
            'type' => ['sometimes', 'nullable', Rule::enum(UserType::class)],
        ];
    }
}
