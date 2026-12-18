<?php

namespace App\Http\Resources;

use App\Models\ConsultationRequest;
use Illuminate\Http\Request;

/** @mixin ConsultationRequest */
class ConsultationRequestResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'child' => $this->whenLoaded('child', fn () => $this->child ? [
                'id' => $this->child->id,
                'file_no' => $this->child->file_no,
                'full_name' => $this->child->fullName(),
                'gender' => $this->child->gender?->value,
                'date_of_birth' => $this->child->date_of_birth?->toDateString(),
                'age_months' => $this->child->date_of_birth ? (int) $this->child->date_of_birth->diffInMonths(now()) : null,
            ] : null),
            'guardian' => $this->whenLoaded('guardian', fn () => $this->guardian ? [
                'id' => $this->guardian->id,
                'name' => $this->guardian->name,
                'email' => $this->guardian->email,
                'phone' => $this->guardian->phone,
            ] : null),
            'main_concern' => $this->main_concern,
            'noticed_since' => $this->noticed_since,
            'previous_diagnosis' => $this->previous_diagnosis,
            'expectations' => $this->expectations,
            'review_note' => $this->review_note,
            'reviewed_by' => $this->whenLoaded('reviewer', fn () => $this->reviewer ? ['id' => $this->reviewer->id, 'name' => $this->reviewer->name] : null),
            'appointment' => $this->whenLoaded('activeAppointment', fn () => $this->activeAppointment ? new AppointmentResource($this->activeAppointment) : null),
            'custom_time_request' => $this->whenLoaded('pendingAppointmentRequest', fn () => $this->pendingAppointmentRequest ? [
                'id' => $this->pendingAppointmentRequest->id,
                'reference' => $this->pendingAppointmentRequest->reference,
                'preferred_times' => $this->pendingAppointmentRequest->preferred_times,
            ] : null),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            ...$this->timestamps(),
        ];
    }
}
