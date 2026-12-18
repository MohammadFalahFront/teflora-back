<?php

namespace App\Http\Requests\Portal;

use App\Http\Requests\Admin\Child\CreateChildRequest;
use Illuminate\Foundation\Http\FormRequest;

/** A parent adds a child; the guardian is always the signed-in parent. */
class CreateMyChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return CreateChildRequest::childRules();
    }
}
