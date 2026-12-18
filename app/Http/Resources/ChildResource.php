<?php

namespace App\Http\Resources;

use App\Models\Child;
use Illuminate\Http\Request;

/** @mixin Child */
class ChildResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'file_no' => $this->file_no,
            'full_name' => $this->fullName(),
            'first_name' => $this->first_name,
            'date_of_birth' => $this->date_of_birth->toDateString(),
            'age_months' => (int) $this->date_of_birth->diffInMonths(now()),
            'gender' => $this->gender->value,
            'birth_place' => $this->birth_place,
            'national_id' => $this->national_id,
            'nationality' => $this->nationality,
            'address' => $this->address,
            'guardian' => $this->whenLoaded('guardian', fn () => $this->guardian ? [
                'id' => $this->guardian->id,
                'name' => $this->guardian->name,
                'email' => $this->guardian->email,
                'phone' => $this->guardian->phone,
            ] : null),
            'attachments_count' => $this->whenCounted('attachments'),
            'attachments' => ChildAttachmentResource::collection($this->whenLoaded('attachments')),
            'consultation_requests' => ConsultationRequestResource::collection($this->whenLoaded('consultationRequests')),
            'appointments' => AppointmentResource::collection($this->whenLoaded('appointments')),
            'assessments' => AssessmentResource::collection($this->whenLoaded('assessments')),
            'reports' => ReportResource::collection($this->whenLoaded('reports')),
            'reports_count' => $this->whenCounted('reports'),
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null),
            ...$this->timestamps(),
        ];
    }
}
