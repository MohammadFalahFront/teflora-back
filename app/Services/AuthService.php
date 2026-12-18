<?php

namespace App\Services;

use App\Support\ActivityLogger;
use App\Enums\UserType;
use App\Exceptions\AuthException;
use App\Models\User;
use Illuminate\Support\Arr;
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

    public function __construct(private readonly GuardianService $guardians) {}

    /**
     * Parent portal sign-up: the parent (guardian) account, signed in right away.
     * The parent then adds their children from the portal.
     *
     * @return array{token: string, token_type: string, user: User}
     */
    public function registerParent(array $data, string $ip): array
    {
        $parent = $this->guardians->createGuardian(Arr::only($data, ['name', 'email', 'phone', 'password', 'locale']));

        return $this->startSession($parent, $ip);
    }

    /**
     * Parent portal sign-in. A staff account gets the same answer as a wrong password.
     *
     * @return array{token: string, token_type: string, user: User}
     */
    public function loginParent(string $email, string $password, string $ip): array
    {
        return $this->login($email, $password, $ip, UserType::Parent);
    }

    /** @return array{token: string, token_type: string, user: User} */
    public function login(string $email, string $password, string $ip, ?UserType $type = null): array
    {
        $key = 'login:'.sha1(Str::lower($email).'|'.$ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw AuthException::tooManyAttempts(RateLimiter::availableIn($key));
        }

        $user = User::where('email', $email)
            ->when($type, fn ($query) => $query->where('type', $type))
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            ActivityLogger::auth('login_failed', $user, $user ? null : Str::limit($email, 200));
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

        return $this->startSession($user, $ip);
    }

    /** @return array{token: string, token_type: string, user: User} */
    private function startSession(User $user, string $ip): array
    {
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $ip])->save();
        ActivityLogger::auth('login', $user);

        return [
            'token' => $user->createToken(self::TOKEN_NAME)->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $this->profile($user),
        ];
    }

    /** Ends only the session (token) the request came with. */
    public function logout(User $user): void
    {
        ActivityLogger::auth('logout', $user);
        $user->currentAccessToken()?->delete();
    }

    /** The signed-in user with everything the frontend needs to show/hide screens. */
    public function profile(User $user): User
    {
        return $user->load(['roles', 'specialization']);
    }
}
