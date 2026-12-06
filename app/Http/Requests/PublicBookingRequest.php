<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guardian_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s()\-]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'child_name' => ['required', 'string', 'max:150'],
            'child_date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'child_gender' => ['nullable', 'in:male,female'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'concerns' => ['nullable', 'string', 'max:5000'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'preferred_time' => ['nullable', 'string', 'max:20'],
        ];
    }
}
