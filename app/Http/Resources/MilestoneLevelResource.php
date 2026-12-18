<?php

namespace App\Http\Resources;

use App\Models\MilestoneLevel;
use Illuminate\Http\Request;

/** @mixin MilestoneLevel */
class MilestoneLevelResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'name' => $this->name,
            'age_from_months' => $this->age_from_months,
            'age_to_months' => $this->age_to_months,
            'items_count' => $this->whenCounted('items'),
        ];
    }
}
