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
}
