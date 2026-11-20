<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Base for every business-rule failure (Q-Zone style).
 *
 * Each module gets its own subclass with named constructors, so the reason
 * and the status live in one place:
 *
 *   class BookingException extends ApiException
 *   {
 *       public static function slotUnavailable(): self
 *       {
 *           return new self(__('messages.booking.slot_unavailable'), 'slot_unavailable', 409);
 *       }
 *   }
 *
 *   throw BookingException::slotUnavailable();          // inside a Service
 *
 * `reason` is what the frontend switches on; `details` (optional) go to `data`.
 */
class ApiException extends Exception
{
    /** @param  array<string, mixed>  $details */
    public function __construct(
        string $message,
        public readonly string $reason,
        public readonly int $status = 422,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return ApiResponse::error($this->getMessage(), null, $this->status, $this->reason, $this->details ?: null);
    }
}
