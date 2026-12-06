<?php

namespace App\Http\Resources;

use App\Models\Position;
use Illuminate\Http\Request;

/** @mixin Position */
class PositionResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'parent_name' => $this->whenLoaded('parent', fn () => $this->parent?->getTranslation('name', app()->getLocale())),
            'department_id' => $this->department_id,
            'department_name' => $this->whenLoaded('department', fn () => $this->department?->getTranslation('name', app()->getLocale())),
            ...$this->translated('name'),
            'org_level' => $this->org_level,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'children_count' => $this->whenCounted('children'),
            'employees_count' => $this->whenCounted('employees'),
            ...$this->timestamps(),
        ];
    }
}
