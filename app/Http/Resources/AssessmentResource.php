<?php

namespace App\Http\Resources;

use App\Models\Assessment;
use Illuminate\Http\Request;

/** Times in UTC (starts_at) and in the center's own time (local). @mixin Assessment */
class AssessmentResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $start = $this->localStart();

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
            'specialist' => $this->whenLoaded('specialist', fn () => $this->specialist ? ['id' => $this->specialist->id, 'name' => $this->specialist->name] : null),
            // The consultation that recommended it.
            'consultation' => $this->whenLoaded('consultation', fn () => $this->consultation ? [
                'id' => $this->consultation->id,
                'appointment_id' => $this->consultation->appointment_id,
                'reference' => $this->consultation->appointment?->reference,
                'consultant' => $this->consultation->consultant ? ['id' => $this->consultation->consultant->id, 'name' => $this->consultation->consultant->name] : null,
                'assessment_note' => $this->consultation->assessment_note,
            ] : null),
            'mode' => $this->mode,
            'color' => $this->color,
            'based_on' => $this->whenLoaded('basedOn', fn () => $this->basedOn ? [
                'id' => $this->basedOn->id,
                'reference' => $this->basedOn->reference,
                'color' => $this->basedOn->color,
                'date' => $this->basedOn->localStart()->toDateString(),
            ] : null),
            'levels_done' => $this->whenLoaded('levels', fn () => $this->levels->sortBy(fn ($l) => $l->level?->number)->values()->map(fn ($l) => [
                'id' => $l->level_id,
                'number' => $l->level?->number,
                'name' => $l->level?->name,
                'done_at' => $l->done_at?->toIso8601String(),
            ])),
            'status_reason' => $this->status_reason,
            'status_changed_by' => $this->whenLoaded('statusChangedBy', fn () => $this->statusChangedBy ? ['id' => $this->statusChangedBy->id, 'name' => $this->statusChangedBy->name] : null),
            'status_changed_at' => $this->status_changed_at?->toIso8601String(),
            'reschedule_count' => $this->reschedule_count,
            'started_at' => $this->started_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'fee' => $this->fee !== null ? (float) $this->fee : null,
            'currency' => $this->currency,
            'paid' => $this->paid_at !== null,
            'payment_method' => $this->payment_method,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'paid_by' => $this->whenLoaded('paidBy', fn () => $this->paidBy ? ['id' => $this->paidBy->id, 'name' => $this->paidBy->name] : null),
            ...$this->timestamps(),
        ];
    }
}
