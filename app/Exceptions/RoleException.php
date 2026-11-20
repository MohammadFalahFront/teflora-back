<?php

namespace App\Exceptions;

class RoleException extends ApiException
{
    /** super_admin and other system roles are fixed. */
    public static function systemRole(): self
    {
        return new self(__('messages.roles.system_role'), 'system_role', 403);
    }

    public static function inUse(int $users): self
    {
        return new self(__('messages.roles.in_use'), 'in_use', 409, ['users_count' => $users]);
    }

    /** @param  list<string>  $permissions */
    public static function permissionsNotOwned(array $permissions): self
    {
        return new self(__('messages.roles.permissions_not_owned'), 'permissions_not_owned', 403, ['permissions' => $permissions]);
    }
}
