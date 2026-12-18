<?php

namespace App\Exceptions;

class FamilyException extends ApiException
{
    /** A guardian with children on file cannot be deleted. */
    public static function guardianHasChildren(int $count): self
    {
        return new self(__('messages.families.guardian_has_children'), 'guardian_has_children', 409, ['children_count' => $count]);
    }

    public static function attachmentsLimit(int $max): self
    {
        return new self(__('messages.families.attachments_limit', ['max' => $max]), 'attachments_limit', 422, ['max' => $max]);
    }
}
