<?php

namespace App\Http\Resources;

use App\Models\Shift;
use Illuminate\Http\Request;

/** @mixin Shift */
class ShiftResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->translated('name'),
            'grace_minutes' => $this->grace_minutes,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
            'employees_count' => $this->whenCounted('employees'),
            ...$this->timestamps(),
        ];
    }
}
