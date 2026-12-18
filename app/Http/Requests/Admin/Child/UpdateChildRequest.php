<?php

namespace App\Http\Requests\Admin\Child;

use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Send only what changes. Moving a child to another guardian is a guardian_id change. */
class UpdateChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        return [
            'guardian_id' => ['sometimes', 'integer', Rule::exists('users', 'id')
                ->where('type', UserType::Parent->value)->whereNull('deleted_at')],
            ...CreateChildRequest::childRules($this->route('child')?->id, partial: true),
        ];
    }
}
