<?php

namespace App\Http\Resources;

use App\Models\AppointmentRequest;
use Illuminate\Http\Request;

/** @mixin AppointmentRequest */
class AppointmentRequestResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'preferred_times' => $this->preferred_times,
            'child' => $this->whenLoaded('child', fn () => $this->child ? [
                'id' => $this->child->id,
                'file_no' => $this->child->file_no,
                'full_name' => $this->child->fullName(),
                'gender' => $this->child->gender?->value,
                'age_months' => $this->child->date_of_birth ? (int) $this->child->date_of_birth->diffInMonths(now()) : null,
            ] : null),
            'guardian' => $this->whenLoaded('guardian', fn () => $this->guardian ? [
                'id' => $this->guardian->id,
                'name' => $this->guardian->name,
                'email' => $this->guardian->email,
                'phone' => $this->guardian->phone,
            ] : null),
            'consultation_request' => $this->whenLoaded('consultationRequest', fn () => $this->consultationRequest ? [
                'id' => $this->consultationRequest->id,
                'reference' => $this->consultationRequest->reference,
                'main_concern' => $this->consultationRequest->main_concern,
            ] : null),
            'appointment' => $this->whenLoaded('appointment', fn () => $this->appointment ? new AppointmentResource($this->appointment) : null),
            'handled_by' => $this->whenLoaded('handler', fn () => $this->handler ? ['id' => $this->handler->id, 'name' => $this->handler->name] : null),
            'handled_at' => $this->handled_at?->toIso8601String(),
            ...$this->timestamps(),
        ];
    }
}
