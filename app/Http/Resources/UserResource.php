<?php

namespace App\Http\Resources;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
class UserResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'type' => $this->type?->value,
            'status' => $this->status?->value,
            'locale' => $this->locale,
            'avatar' => $this->avatar,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'display_name' => $role->getTranslation('display_name', app()->getLocale()),
            ])->values()),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            ...$this->timestamps(),
        ];
    }
}
