<?php

namespace App\Enums;

/**
 * scheduled → in_progress → completed (all three levels) | incomplete (levels left, to continue later)
 * | finished (closed by the specialist with levels left). Staff also postpone, cancel and mark no-shows.
 */
enum AssessmentStatus: string
{
    case Scheduled = 'scheduled';
    case Postponed = 'postponed';
    case InProgress = 'in_progress';
    case Incomplete = 'incomplete';
    case Completed = 'completed';
    case Finished = 'finished';
    case Missed = 'missed';
    case Cancelled = 'cancelled';

    /** Statuses that hold the specialist's time. */
    public static function busy(): array
    {
        return [self::Scheduled->value, self::InProgress->value, self::Incomplete->value, self::Completed->value, self::Finished->value];
    }

    /** A child has at most one of these at a time. */
    public static function open(): array
    {
        return [self::Scheduled->value, self::Postponed->value, self::InProgress->value, self::Incomplete->value];
    }

    /** Has a result the parent can read (its done levels). */
    public static function withResult(): array
    {
        return [self::Incomplete->value, self::Completed->value, self::Finished->value];
    }
}
