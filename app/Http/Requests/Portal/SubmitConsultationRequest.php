<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

/** What the parent tells about the child's condition. */
class SubmitConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'main_concern' => ['required', 'string', 'min:10', 'max:3000'],
            'noticed_since' => ['nullable', 'string', 'max:150'],
            'previous_diagnosis' => ['nullable', 'string', 'max:2000'],
            'expectations' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
