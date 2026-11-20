<?php

namespace App\Services;

use App\Exceptions\AuthException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Sign in / sign out / current user (Sanctum tokens).
 * Lockout follows Q-Zone: 3 wrong passwords for an email from one IP lock it for 30 seconds.
 */
class AuthService
{
    public const MAX_ATTEMPTS = 3;

    public const LOCKOUT_SECONDS = 30;

    public const TOKEN_NAME = 'teflora-api';

    /** @return array{token: string, token_type: string, user: User} */
    public function login(string $email, string $password, string $ip): array
    {
        $key = 'login:'.sha1(Str::lower($email).'|'.$ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw AuthException::tooManyAttempts(RateLimiter::availableIn($key));
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                throw AuthException::tooManyAttempts(RateLimiter::availableIn($key));
            }

            throw AuthException::invalidCredentials(RateLimiter::remaining($key, self::MAX_ATTEMPTS));
        }

        // The password was right, so this is not a guessing attempt.
        RateLimiter::clear($key);

        if (! $user->isActive()) {
            throw AuthException::accountInactive();
        }

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $ip])->save();

        return [
            'token' => $user->createToken(self::TOKEN_NAME)->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $this->profile($user),
        ];
    }

    /** Ends only the session (token) the request came with. */
    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    /** The signed-in user with everything the frontend needs to show/hide screens. */
    public function profile(User $user): User
    {
        return $user->load('roles');
    }
}
