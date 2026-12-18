<?php

namespace App\Exceptions;

class ConsultationException extends ApiException
{
    /** One open request per child: pending or accepted. */
    public static function openRequestExists(int $requestId): self
    {
        return new self(__('messages.consultations.open_request_exists'), 'open_request_exists', 409, ['request_id' => $requestId]);
    }

    /** Only a pending request can be accepted or rejected. */
    public static function alreadyReviewed(string $status): self
    {
        return new self(__('messages.consultations.already_reviewed'), 'already_reviewed', 409, ['status' => $status]);
    }

    /** Only the appointment's own consultant conducts it; others with "view all" only read it. */
    public static function notYours(): self
    {
        return new self(__('messages.consultations.not_yours'), 'not_your_consultation', 403);
    }

    /** Neither a consultant nor allowed to see all consultations. */
    public static function noAccess(): self
    {
        return new self(__('messages.consultations.no_access'), 'forbidden', 403);
    }

    public static function tooEarly(int $minutes): self
    {
        return new self(__('messages.consultations.too_early', ['minutes' => $minutes]), 'too_early', 409, ['minutes' => $minutes]);
    }

    /** start, save and finish each need a certain appointment status. */
    public static function wrongStatus(string $status): self
    {
        return new self(__('messages.consultations.wrong_status'), 'wrong_status', 409, ['status' => $status]);
    }

    public static function emptyResult(): self
    {
        return new self(__('messages.consultations.empty_result'), 'empty_result', 422);
    }
}
