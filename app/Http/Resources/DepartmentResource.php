<?php

namespace App\Http\Resources;

use App\Models\Department;
use Illuminate\Http\Request;

/** @mixin Department */
class DepartmentResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->translated('name'),
            'description' => $this->description,
            'kind' => $this->kind,
            'head_employee_id' => $this->head_employee_id,
            'head_name' => $this->whenLoaded('head', fn () => $this->head?->user?->name),
            'deputy_employee_id' => $this->deputy_employee_id,
            'deputy_name' => $this->whenLoaded('deputy', fn () => $this->deputy?->user?->name),
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'employees_count' => $this->whenCounted('employees'),
            'positions_count' => $this->whenCounted('positions'),
            ...$this->timestamps(),
        ];
    }
}
