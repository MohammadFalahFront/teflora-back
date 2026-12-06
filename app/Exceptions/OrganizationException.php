<?php

namespace App\Exceptions;

class OrganizationException extends ApiException
{
    public static function inUse(string $resource): self
    {
        return new self(__('messages.organization.in_use', ['resource' => $resource]), 'in_use', 409);
    }

    public static function invalidRole(): self
    {
        return new self(__('messages.organization.role_not_grantable'), 'permissions_not_owned', 403);
    }

    public static function positionCycle(): self
    {
        return new self(__('messages.organization.position_cycle'), 'position_cycle', 422);
    }
}
