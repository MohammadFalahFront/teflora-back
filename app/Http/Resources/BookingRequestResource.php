<?php

namespace App\Http\Resources;

use App\Models\BookingRequest;
use Illuminate\Http\Request;

/** @mixin BookingRequest */
class BookingRequestResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'guardian_name' => $this->guardian_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'city' => $this->city,
            'child_name' => $this->child_name,
            'child_date_of_birth' => $this->child_date_of_birth?->toDateString(),
            'child_gender' => $this->child_gender,
            'diagnosis' => $this->diagnosis,
            'concerns' => $this->concerns,
            'preferred_date' => $this->preferred_date?->toDateString(),
            'preferred_time' => $this->preferred_time,
            'source' => $this->source,
            'status' => $this->status,
            'handled_by' => $this->handled_by,
            'handler_name' => $this->whenLoaded('handler', fn () => $this->handler?->name),
            'converted_child_id' => $this->converted_child_id,
            'converted_child_name' => $this->whenLoaded('convertedChild', fn () => $this->convertedChild
                ? trim($this->convertedChild->getTranslation('first_name', app()->getLocale()).' '.$this->convertedChild->getTranslation('last_name', app()->getLocale()))
                : null),
            'internal_notes' => $this->internal_notes,
            ...$this->timestamps(),
        ];
    }
}
