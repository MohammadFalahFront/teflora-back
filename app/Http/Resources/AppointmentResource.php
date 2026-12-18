<?php

namespace App\Http\Resources;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Http\Request;

/** Times are given in UTC (starts_at) and in the center's own time (local). @mixin Appointment */
class AppointmentResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $start = $this->localStart();
        $changeHours = (int) config('booking.parent_change_hours');
        $isPostponed = $this->status === AppointmentStatus::Postponed;

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'local' => [
                'date' => $start->toDateString(),
                'time' => $start->format('H:i'),
                'end_time' => $this->localEnd()->format('H:i'),
                'weekday' => $start->dayOfWeek,
            ],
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
            'consultant' => $this->whenLoaded('consultant', fn () => $this->consultant ? ['id' => $this->consultant->id, 'name' => $this->consultant->name] : null),
            'consultation_request' => $this->whenLoaded('consultationRequest', fn () => $this->consultationRequest ? [
                'id' => $this->consultationRequest->id,
                'reference' => $this->consultationRequest->reference,
            ] : null),
            // The result; a parent never sees an unfinished draft.
            'consultation' => $this->whenLoaded('consultation', fn () => $this->consultation && ($this->consultation->isFinished() || ! $request->user()?->isParent())
                ? new ConsultationResource($this->consultation) : null),
            'fee' => $this->fee !== null ? (float) $this->fee : null,
            'currency' => $this->currency,
            'paid' => $this->paid_at !== null,
            'payment_method' => $this->payment_method,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'paid_by' => $this->whenLoaded('paidBy', fn () => $this->paidBy ? ['id' => $this->paidBy->id, 'name' => $this->paidBy->name] : null),
            'status_reason' => $this->status_reason,
            'status_changed_by' => $this->whenLoaded('statusChangedBy', fn () => $this->statusChangedBy ? ['id' => $this->statusChangedBy->id, 'name' => $this->statusChangedBy->name] : null),
            'status_changed_at' => $this->status_changed_at?->toIso8601String(),
            'reschedule_count' => $this->reschedule_count,
            'reminder_sent_at' => $this->reminder_sent_at?->toIso8601String(),
            // What the parent may do from the portal now.
            'parent_can_change' => $isPostponed || ($this->status === AppointmentStatus::Scheduled && $this->starts_at->gte(now()->addHours($changeHours))),
            'parent_can_cancel' => $isPostponed || ($this->status === AppointmentStatus::Scheduled && $this->starts_at->gte(now()->addHours($changeHours))),
            ...$this->timestamps(),
        ];
    }
}
