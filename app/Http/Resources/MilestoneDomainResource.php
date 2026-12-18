<?php

namespace App\Http\Resources;

use App\Models\MilestoneDomain;
use Illuminate\Http\Request;

/** @mixin MilestoneDomain */
class MilestoneDomainResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'symbol' => $this->symbol,
            'chart_title' => $this->chart_title,
            'display_order' => $this->display_order,
            'items_count' => $this->whenCounted('items'),
        ];
    }
}
