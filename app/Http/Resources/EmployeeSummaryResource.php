<?php

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Request;

/** @mixin Employee */
class EmployeeSummaryResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_no' => $this->employee_no,
            ...$this->translated('full_name'),
            'email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'phone' => $this->whenLoaded('user', fn () => $this->user?->phone),
            'department_id' => $this->department_id,
            'department_name' => $this->whenLoaded('department', fn () => $this->department?->getTranslation('name', app()->getLocale())),
            'position_id' => $this->position_id,
            'position_name' => $this->whenLoaded('position', fn () => $this->position?->getTranslation('name', app()->getLocale())),
            'shift_id' => $this->shift_id,
            'shift_name' => $this->whenLoaded('shift', fn () => $this->shift?->getTranslation('name', app()->getLocale())),
            'specialization_id' => $this->specialization_id,
            'specialization_name' => $this->whenLoaded('specialization', fn () => $this->specialization?->getTranslation('name', app()->getLocale())),
            'status' => $this->status,
            ...$this->timestamps(),
        ];
    }
}
