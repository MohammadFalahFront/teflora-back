<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;

/** @mixin Booking */
class BookingResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'child_id' => $this->child_id,
            'child_name' => $this->whenLoaded('child', fn () => $this->child?->getTranslation('first_name', app()->getLocale()).' '.$this->child?->getTranslation('last_name', app()->getLocale())),
            'guardian_id' => $this->guardian_id,
            'guardian_name' => $this->whenLoaded('guardian', fn () => $this->guardian?->getTranslation('full_name', app()->getLocale())),
            'employee_id' => $this->employee_id,
            'employee_name' => $this->whenLoaded('employee', fn () => $this->employee?->user?->name),
            'room_id' => $this->room_id,
            'room_name' => $this->whenLoaded('room', fn () => $this->room?->getTranslation('name', app()->getLocale())),
            'service_id' => $this->service_id,
            'service_name' => $this->whenLoaded('service', fn () => $this->service?->getTranslation('name', app()->getLocale())),
            'availability_slot_id' => $this->availability_slot_id,
            'booking_request_id' => $this->booking_request_id,
            'type' => $this->type,
            'requester_name' => $this->requester_name,
            'requester_phone' => $this->requester_phone,
            'requester_relationship' => $this->requester_relationship,
            'additional_phone' => $this->additional_phone,
            'additional_phone_owner' => $this->additional_phone_owner,
            'additional_phone_relationship' => $this->additional_phone_relationship,
            'concern_type' => $this->concern_type,
            'concern_notes' => $this->concern_notes,
            'parent_concerns' => $this->parent_concerns,
            'parent_priorities' => $this->parent_priorities,
            'uses_aids' => $this->uses_aids,
            'aids' => $this->aids,
            'aids_notes' => $this->aids_notes,
            'referring_doctor' => $this->referring_doctor,
            'previous_evaluations' => $this->previous_evaluations,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'location_type' => $this->location_type,
            'meeting_url' => $this->meeting_url,
            'acceptance' => $this->acceptance,
            'status' => $this->status,
            'parent_notes' => $this->parent_notes,
            'internal_notes' => $this->internal_notes,
            'price' => $this->price,
            'payment_status' => $this->payment_status,
            'cancellation_reason' => $this->cancellation_reason,
            ...$this->timestamps(),
        ];
    }
}
