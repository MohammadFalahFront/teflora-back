<?php

namespace App\Http\Resources;

use App\Models\Specialization;
use Illuminate\Http\Request;

/** @mixin Specialization */
class SpecializationResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            ...$this->translated('name'),
            'color' => $this->color,
            'is_active' => $this->is_active,
            ...$this->timestamps(),
        ];
    }
}
