<?php

namespace App\Http\Resources;

use App\Models\Consultation;
use Illuminate\Http\Request;

/** A child a consultant marked "needs assessment", not booked yet. @mixin Consultation */
class WaitingAssessmentResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'consultation_id' => $this->id,
            'appointment_id' => $this->appointment_id,
            'reference' => $this->appointment?->reference,
            'child' => $this->child ? [
                'id' => $this->child->id,
                'file_no' => $this->child->file_no,
                'full_name' => $this->child->fullName(),
                'gender' => $this->child->gender?->value,
                'age_months' => $this->child->date_of_birth ? (int) $this->child->date_of_birth->diffInMonths(now()) : null,
            ] : null,
            'guardian' => $this->child?->guardian ? ['id' => $this->child->guardian->id, 'name' => $this->child->guardian->name, 'phone' => $this->child->guardian->phone] : null,
            'consultant' => $this->consultant ? ['id' => $this->consultant->id, 'name' => $this->consultant->name] : null,
            'assessment_note' => $this->assessment_note,
            'finished_at' => $this->finished_at?->toIso8601String(),
        ];
    }
}
