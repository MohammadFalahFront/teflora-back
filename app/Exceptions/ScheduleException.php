<?php

namespace App\Exceptions;

class ScheduleException extends ApiException
{
    /** Working hours are only kept for employees allowed to conduct consultations. */
    public static function notConsultant(): self
    {
        return new self(__('messages.schedule.not_consultant'), 'not_consultant', 422);
    }

    /** Two ranges of the same day overlap. */
    public static function overlap(int $weekday): self
    {
        return new self(__('messages.schedule.overlap'), 'hours_overlap', 422, ['weekday' => $weekday]);
    }

    public static function dayOffExists(): self
    {
        return new self(__('messages.schedule.day_off_exists'), 'day_off_exists', 409);
    }
}
