<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Translatable\HasTranslations;

/**
 * name = "{resource}.{action}" (users.create, roles.update ...); the list lives in App\Support\PermissionRegistry.
 */
class Permission extends SpatiePermission
{
    use HasTranslations;

    protected $fillable = ['name', 'guard_name', 'display_name', 'group'];

    /** {"ar","en"} */
    public array $translatable = ['display_name'];
}
