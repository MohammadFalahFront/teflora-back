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
            'has_signature' => filled($this->signature_path),
            'is_consultant' => (bool) $this->is_consultant,
            'is_specialist' => (bool) $this->is_specialist,
            'specialization' => $this->whenLoaded('specialization', fn () => $this->specialization ? [
                'id' => $this->specialization->id,
                'name' => $this->specialization->getTranslation('name', app()->getLocale()),
            ] : null),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->label(),
                'is_system' => (bool) $role->is_system,
            ])->values()),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            ...$this->timestamps(),
        ];
    }
}
