<?php

namespace App\Http\Resources;

use App\Models\VisitorRequest;
use Illuminate\Http\Request;

/** @mixin VisitorRequest */
class VisitorRequestResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'visitor_name' => $this->visitor_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'child_name' => $this->child_name,
            'child_date_of_birth' => $this->child_date_of_birth->toDateString(),
            'child_age_months' => (int) $this->child_date_of_birth->diffInMonths(now()),
            'child_gender' => $this->child_gender->value,
            'notes' => $this->notes,
            'contacted' => $this->contacted_at !== null,
            'contacted_at' => $this->contacted_at?->toIso8601String(),
            'contacted_by' => $this->whenLoaded('contactedBy', fn () => $this->contactedBy ? ['id' => $this->contactedBy->id, 'name' => $this->contactedBy->name] : null),
            'contact_note' => $this->contact_note,
            ...$this->timestamps(),
        ];
    }
}
