<?php

namespace App\Exceptions;

class MilestoneException extends ApiException
{
    /** A domain that still holds milestones cannot be deleted. */
    public static function domainInUse(int $count): self
    {
        return new self(__('messages.milestone.domain_in_use'), 'domain_in_use', 409, ['items_count' => $count]);
    }
}
