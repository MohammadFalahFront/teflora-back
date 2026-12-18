<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

/** When the family can come, in the parent's own words. */
class CustomTimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['preferred_times' => ['required', 'string', 'min:5', 'max:1000']];
    }
}
