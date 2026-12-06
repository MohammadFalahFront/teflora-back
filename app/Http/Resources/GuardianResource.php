<?php

namespace App\Http\Resources;

use App\Models\Guardian;
use Illuminate\Http\Request;

/** @mixin Guardian */
class GuardianResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            ...$this->translated('full_name'),
            'email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'phone' => $this->whenLoaded('user', fn () => $this->user?->phone),
            'user_status' => $this->whenLoaded('user', fn () => $this->user?->status?->value),
            'national_id' => $this->national_id,
            'nationality' => $this->nationality,
            'gender' => $this->gender,
            'secondary_phone' => $this->secondary_phone,
            'occupation' => $this->occupation,
            'workplace' => $this->workplace,
            'city' => $this->city,
            'district' => $this->district,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'preferred_contact' => $this->preferred_contact,
            'notes' => $this->notes,
            'children_count' => $this->whenCounted('children'),
            'children' => $this->whenLoaded('children', fn () => $this->children->map(fn ($child) => [
                'id' => $child->id,
                'file_no' => $child->file_no,
                'name' => trim($child->getTranslation('first_name', app()->getLocale()).' '.$child->getTranslation('last_name', app()->getLocale())),
                'relationship' => $child->pivot->relationship,
                'is_primary' => (bool) $child->pivot->is_primary,
                'can_pickup' => (bool) $child->pivot->can_pickup,
                'receives_notifications' => (bool) $child->pivot->receives_notifications,
            ])->values()),
            ...$this->timestamps(),
        ];
    }
}
