<?php

namespace App\Http\Requests\Admin\WorkingHours;

use Illuminate\Foundation\Http\FormRequest;

class StoreDayOffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:150'],
        ];
    }
}
