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
            ...$this->translated('first_name'),
            ...$this->translated('last_name'),
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'birth_place' => $this->birth_place,
            'nationality' => $this->nationality,
            'national_id' => $this->national_id,
            'photo' => $this->photo,
            'primary_diagnosis' => $this->primary_diagnosis,
            'secondary_diagnoses' => $this->secondary_diagnoses,
            'diagnosis_date' => $this->diagnosis_date?->toDateString(),
            'diagnosed_by' => $this->diagnosed_by,
            'severity_level' => $this->severity_level,
            'blood_type' => $this->blood_type,
            'allergies' => $this->allergies,
            'medications' => $this->medications,
            'medical_conditions' => $this->medical_conditions,
            'dietary_restrictions' => $this->dietary_restrictions,
            'primary_language' => $this->primary_language,
            'communication_method' => $this->communication_method,
            'behavior_notes' => $this->behavior_notes,
            'likes' => $this->likes,
            'dislikes' => $this->dislikes,
            'previous_services' => $this->previous_services,
            'current_school' => $this->current_school,
            'grade' => $this->grade,
            'needs_transport' => $this->needs_transport,
            'photo_consent' => $this->photo_consent,
            'status' => $this->status,
            'joined_at' => $this->joined_at?->toDateString(),
            'left_at' => $this->left_at?->toDateString(),
            'leave_reason' => $this->leave_reason,
            'guardians' => $this->whenLoaded('guardians', fn () => $this->guardians->map(fn ($guardian) => [
                'id' => $guardian->id,
                'name' => $guardian->getTranslation('full_name', app()->getLocale()),
                'email' => $guardian->user?->email,
                'phone' => $guardian->user?->phone,
                'relationship' => $guardian->pivot->relationship,
                'is_primary' => (bool) $guardian->pivot->is_primary,
                'can_pickup' => (bool) $guardian->pivot->can_pickup,
                'receives_notifications' => (bool) $guardian->pivot->receives_notifications,
            ])->values()),
            ...$this->timestamps(),
        ];
    }
}
