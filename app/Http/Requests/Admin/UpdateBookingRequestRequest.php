<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBookingRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'in:new,contacted,converted,closed'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'converted_child_id' => ['sometimes', 'nullable', 'integer', 'exists:children,id'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $request = $this->route('bookingRequest');
                $status = $this->input('status') ?? $request?->status;
                $child = array_key_exists('converted_child_id', $this->all())
                    ? $this->input('converted_child_id')
                    : $request?->converted_child_id;
                if ($status === 'converted' && ! $child) {
                    $validator->errors()->add('converted_child_id', __('messages.families.child_required_for_conversion'));
                }
            },
        ];
    }
}
