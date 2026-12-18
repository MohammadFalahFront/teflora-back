<?php

namespace App\Http\Resources;

use App\Models\Child;
use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User (type = parent) */
class GuardianResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status?->value,
            'locale' => $this->locale,
            'children_count' => $this->whenCounted('children'),
            'children' => $this->whenLoaded('children', fn () => $this->children->map(fn (Child $child) => $child->setRelation('guardian', $this->resource))->map(fn (Child $child) => [
                'id' => $child->id,
                'file_no' => $child->file_no,
                'full_name' => $child->fullName(),
                'gender' => $child->gender->value,
                'date_of_birth' => $child->date_of_birth->toDateString(),
            ])->values()),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            ...$this->timestamps(),
        ];
    }
}
