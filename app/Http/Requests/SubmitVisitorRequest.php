<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The public visitor form. `website` is a hidden trap field: people leave it empty, bots fill it. */
class SubmitVisitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'visitor_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s()\-]{7,20}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'child_name' => ['required', 'string', 'max:150'],
            'child_date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:1990-01-01'],
            'child_gender' => ['required', Rule::enum(Gender::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function isBot(): bool
    {
        return filled($this->input('website'));
    }
}
