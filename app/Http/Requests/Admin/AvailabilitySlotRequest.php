<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AvailabilitySlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'employee_id' => [$required, 'integer', 'exists:employees,id'],
            'room_id' => ['sometimes', 'nullable', 'integer', 'exists:rooms,id'],
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'allowed_types' => [$required, 'array', 'min:1'],
            'allowed_types.*' => ['string', 'distinct', 'in:consultation,assessment,therapy,group'],
            'starts_at' => [$required, 'date'],
            'ends_at' => [$required, 'date'],
            'capacity' => [$required, 'integer', 'min:1', 'max:255'],
            'status' => ['sometimes', 'in:available,blocked'],
            'color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $slot = $this->route('availabilitySlot');
            $startsAt = $this->input('starts_at', $slot?->starts_at?->toDateTimeString());
            $endsAt = $this->input('ends_at', $slot?->ends_at?->toDateTimeString());
            if ($startsAt && $endsAt && strtotime($endsAt) <= strtotime($startsAt)) {
                $validator->errors()->add('ends_at', __('validation.after', ['attribute' => 'ends at', 'date' => 'starts at']));
            }
        }];
    }
}
