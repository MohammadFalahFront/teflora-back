<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');

        return [
            'child_id' => [$creating ? 'required' : 'sometimes', 'integer', 'exists:children,id'],
            'guardian_id' => ['sometimes', 'nullable', 'integer', 'exists:guardians,id'],
            'type' => [$creating ? 'required' : 'sometimes', 'in:consultation,assessment,therapy,group'],
            'service_id' => ['sometimes', 'nullable', 'integer', 'exists:services,id'],
            'booking_request_id' => ['sometimes', 'nullable', 'integer', 'exists:booking_requests,id'],
            'availability_slot_id' => [$creating ? 'required' : 'sometimes', 'integer', 'exists:availability_slots,id'],
            'starts_at' => [$creating ? 'required' : 'sometimes', 'date'],
            'ends_at' => [$creating ? 'required' : 'sometimes', 'date'],
            'location_type' => ['sometimes', 'in:in_person,online'],
            'meeting_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'acceptance' => ['sometimes', 'in:pending,accepted,rejected'],
            'status' => ['sometimes', 'in:pending,confirmed,cancelled,completed,no_show'],
            'requester_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'requester_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'requester_relationship' => ['sometimes', 'nullable', 'string', 'max:20'],
            'additional_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'additional_phone_owner' => ['sometimes', 'nullable', 'string', 'max:255'],
            'additional_phone_relationship' => ['sometimes', 'nullable', 'string', 'max:20'],
            'concern_type' => ['sometimes', 'nullable', 'string', 'max:30'],
            'concern_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'parent_concerns' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'parent_priorities' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'uses_aids' => ['sometimes', 'boolean'],
            'aids' => ['sometimes', 'nullable', 'string', 'max:255'],
            'aids_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'referring_doctor' => ['sometimes', 'nullable', 'string', 'max:255'],
            'previous_evaluations' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'payment_status' => ['sometimes', 'in:unpaid,pending,paid,refunded,waived'],
            'parent_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'cancellation_reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $booking = $this->route('booking');
            $start = $this->input('starts_at', $booking?->starts_at?->toDateTimeString());
            $end = $this->input('ends_at', $booking?->ends_at?->toDateTimeString());
            if ($start && $end && strtotime($end) <= strtotime($start)) {
                $validator->errors()->add('ends_at', __('validation.after', ['attribute' => 'ends at', 'date' => 'starts at']));
            }
        }];
    }
}
