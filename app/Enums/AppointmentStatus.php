<?php

namespace App\Enums;

/** Booking sets scheduled, postponed, cancelled and missed; the consultation itself sets the rest. */
enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Incomplete = 'incomplete';
    case Finished = 'finished';
    case Missed = 'missed';
    case Cancelled = 'cancelled';
    case Postponed = 'postponed';

    /** Statuses that hold the consultant's time. */
    public static function busy(): array
    {
        return [self::Scheduled->value, self::InProgress->value, self::Completed->value, self::Incomplete->value, self::Finished->value];
    }

    /** Statuses of an appointment still to happen (a request has at most one). */
    public static function active(): array
    {
        return [self::Scheduled->value, self::Postponed->value, self::InProgress->value];
    }
}
