<?php

namespace App\Http\Resources;

use App\Models\Guardian;
use Illuminate\Http\Request;

/** @mixin Guardian */
class GuardianSummaryResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->translated('full_name'),
            'email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'phone' => $this->whenLoaded('user', fn () => $this->user?->phone),
            'city' => $this->city,
            'children_count' => $this->whenCounted('children'),
            ...$this->timestamps(),
        ];
    }
}
