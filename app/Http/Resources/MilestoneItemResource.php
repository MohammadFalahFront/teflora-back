<?php

namespace App\Http\Resources;

use App\Models\MilestoneItem;
use Illuminate\Http\Request;

/** @mixin MilestoneItem */
class MilestoneItemResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level_id' => $this->level_id,
            'domain_id' => $this->domain_id,
            'level' => $this->whenLoaded('level', fn () => ['id' => $this->level->id, 'number' => $this->level->number, 'name' => $this->level->name]),
            'domain' => $this->whenLoaded('domain', fn () => ['id' => $this->domain->id, 'name' => $this->domain->name, 'symbol' => $this->domain->symbol]),
            'display_order' => $this->display_order,
            'wording' => MilestoneItem::normalizeWording($this->wording),
            ...$this->timestamps(),
        ];
    }
}
