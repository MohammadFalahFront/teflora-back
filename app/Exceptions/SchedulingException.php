<?php

namespace App\Exceptions;

class SchedulingException extends ApiException
{
    public static function inUse(string $resource): self
    {
        return new self(__('messages.scheduling.in_use', ['resource' => $resource]), 'in_use', 409);
    }

    public static function slotUnavailable(): self
    {
        return new self(__('messages.scheduling.slot_unavailable'), 'slot_unavailable', 409);
    }

    public static function slotCapacity(): self
    {
        return new self(__('messages.scheduling.slot_capacity'), 'slot_capacity', 409);
    }

    public static function bookingConflict(): self
    {
        return new self(__('messages.scheduling.booking_conflict'), 'booking_conflict', 409);
    }

    public static function holiday(): self
    {
        return new self(__('messages.scheduling.holiday'), 'holiday', 422);
    }

    public static function invalidWorkingHours(): self
    {
        return new self(__('messages.scheduling.invalid_working_hours'), 'invalid_working_hours', 422);
    }
}
