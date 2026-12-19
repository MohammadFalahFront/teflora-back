<?php

namespace App\Http\Requests\Admin\SupportMessage;

use App\Enums\SupportMessageStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupportMessageIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's middleware decides
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', Rule::in(SupportMessageStatus::values())],
            'user_id' => ['sometimes', 'nullable', 'integer'],
            'source' => ['sometimes', 'nullable', Rule::in(['portal', 'website'])],
            'date_from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
