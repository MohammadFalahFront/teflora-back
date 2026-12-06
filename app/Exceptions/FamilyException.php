<?php

namespace App\Exceptions;

class FamilyException extends ApiException
{
    public static function guardianUnavailable(): self
    {
        return new self(__('messages.families.guardian_unavailable'), 'guardian_unavailable', 422);
    }

    public static function primaryGuardianRequired(): self
    {
        return new self(__('messages.families.primary_guardian_required'), 'primary_guardian_required', 422);
    }

    public static function childUnavailable(): self
    {
        return new self(__('messages.families.child_unavailable'), 'child_unavailable', 422);
    }
}
