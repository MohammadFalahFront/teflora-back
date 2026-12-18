<?php

namespace App\Http\Requests\Portal;

use App\Http\Requests\Admin\Child\CreateChildRequest;
use Illuminate\Foundation\Http\FormRequest;

/** A parent edits their child: send only the fields that change. The guardian cannot be changed here. */
class UpdateMyChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return CreateChildRequest::childRules($this->route('child')?->id, partial: true);
    }
}
