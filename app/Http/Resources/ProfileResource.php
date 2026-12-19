<?php

namespace App\Http\Resources;

use App\Support\PermissionRegistry;
use Illuminate\Http\Request;

/**
 * The signed-in user (login / me): the account plus every permission it holds,
 * so the dashboard can show or hide its screens and buttons.
 */
class ProfileResource extends UserResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            // The general manager holds every permission in the registry, seeded on this server or not.
            'permissions' => $this->resource->isSuperAdmin()
                ? collect(PermissionRegistry::names())->sort()->values()
                : $this->resource->getAllPermissions()->pluck('name')->sort()->values(),
        ];
    }
}
