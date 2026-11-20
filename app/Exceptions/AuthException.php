<?php

namespace App\Exceptions;

class AuthException extends ApiException
{
    public static function invalidCredentials(int $attemptsLeft): self
    {
        return new self(__('messages.auth.invalid_credentials'), 'invalid_credentials', 401, ['attempts_left' => $attemptsLeft]);
    }

    public static function tooManyAttempts(int $seconds): self
    {
        return new self(__('messages.auth.too_many_attempts', ['seconds' => $seconds]), 'too_many_attempts', 429, ['retry_after' => $seconds]);
    }

    /** Right password, but the account is deactivated or suspended (also used by the `active` middleware). */
    public static function accountInactive(): self
    {
        return new self(__('messages.auth.account_inactive'), 'account_inactive', 403);
    }
}
