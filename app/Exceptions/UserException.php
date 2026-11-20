<?php

namespace App\Exceptions;

class UserException extends ApiException
{
    public static function cannotDeleteSelf(): self
    {
        return new self(__('messages.users.cannot_delete_self'), 'cannot_delete_self', 422);
    }

    public static function cannotDeactivateSelf(): self
    {
        return new self(__('messages.users.cannot_deactivate_self'), 'cannot_deactivate_self', 422);
    }

    /** Only a super admin may grant the super_admin role or manage a super admin. */
    public static function superAdminOnly(): self
    {
        return new self(__('messages.users.super_admin_only'), 'super_admin_only', 403);
    }

    /** Parents never hold dashboard roles. */
    public static function rolesNotAllowed(): self
    {
        return new self(__('messages.users.roles_not_allowed'), 'roles_not_allowed', 422);
    }
}
