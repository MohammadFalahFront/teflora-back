<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps each API area for its own users:
 *   admin area -> user.type:admin,employee
 * Fine-grained access (what a staff member may do) is the route's permission.
 */
class EnsureUserType
{
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        if (! in_array($request->user()?->type?->value, $types, true)) {
            throw new AuthorizationException;
        }

        return $next($request);
    }
}
