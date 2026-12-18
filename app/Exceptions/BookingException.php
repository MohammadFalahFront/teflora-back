<?php

namespace App\Exceptions;

class BookingException extends ApiException
{
    /** The request is not waiting for a booking (pending, rejected, already booked...). */
    public static function notBookable(string $status): self
    {
        return new self(__('messages.booking.not_bookable'), 'not_bookable', 409, ['status' => $status]);
    }

    /** The chosen time is no longer free (or is not an offered slot). */
    public static function slotUnavailable(): self
    {
        return new self(__('messages.booking.slot_unavailable'), 'slot_unavailable', 409);
    }

    /** The parent may change or cancel only up to N hours before. */
    public static function tooLateToChange(int $hours): self
    {
        return new self(__('messages.booking.too_late', ['hours' => $hours]), 'too_late_to_change', 409, ['hours' => $hours]);
    }

    /** The action does not fit the appointment's status. */
    public static function wrongStatus(string $status): self
    {
        return new self(__('messages.booking.wrong_status'), 'wrong_status', 409, ['status' => $status]);
    }

    /** No-show can only be marked once the start time has passed. */
    public static function notStartedYet(): self
    {
        return new self(__('messages.booking.not_started'), 'not_started_yet', 409);
    }

    public static function pastTime(): self
    {
        return new self(__('messages.booking.past_time'), 'past_time', 422);
    }

    public static function customRequestExists(int $id): self
    {
        return new self(__('messages.booking.custom_request_exists'), 'custom_request_exists', 409, ['appointment_request_id' => $id]);
    }

    public static function customRequestHandled(string $status): self
    {
        return new self(__('messages.booking.custom_request_handled'), 'custom_request_handled', 409, ['status' => $status]);
    }
}
