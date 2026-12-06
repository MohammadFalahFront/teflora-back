<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;

/** @mixin Booking */
class BookingSummaryResource extends BaseResource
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
            'type' => $this->type,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'acceptance' => $this->acceptance,
            'status' => $this->status,
            ...$this->timestamps(),
        ];
    }
}
