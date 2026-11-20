<?php

namespace App\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Request;

/** @mixin Role */
class RoleResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            ...$this->translated('display_name'),
            'description' => $this->description,
            'is_system' => (bool) $this->is_system,
            'users_count' => $this->whenCounted('users'),
            'permissions_count' => $this->whenCounted('permissions'),
            'permissions' => $this->whenLoaded('permissions', fn () => $this->permissions->pluck('name')->sort()->values()),
            ...$this->timestamps(),
        ];
    }
}
