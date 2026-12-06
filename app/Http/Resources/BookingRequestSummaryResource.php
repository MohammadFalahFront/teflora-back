<?php

namespace App\Http\Resources;

use App\Models\BookingRequest;
use Illuminate\Http\Request;

/** @mixin BookingRequest */
class BookingRequestSummaryResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'guardian_name' => $this->guardian_name,
            'phone' => $this->phone,
            'child_name' => $this->child_name,
            'status' => $this->status,
            ...$this->timestamps(),
        ];
    }
}
