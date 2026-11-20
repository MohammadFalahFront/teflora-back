<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserType;
use App\Http\Middleware\SetLocale;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException as PermissionDenied;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [SetLocale::class]);

        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'user.type' => EnsureUserType::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // API callers get a 401 JSON, never a redirect to a login page.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));

        // Every /api/* failure leaves in the ApiResponse shape.
        // App\Exceptions\ApiException (and subclasses) render themselves.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return match (true) {
                $e instanceof ValidationException => ApiResponse::error(__('messages.validation_failed'), $e->errors(), 422, 'validation_failed'),

                $e instanceof AuthenticationException => ApiResponse::error(__('messages.unauthenticated'), null, 401, 'unauthenticated'),

                $e instanceof PermissionDenied,
                $e instanceof AuthorizationException,
                $e instanceof AccessDeniedHttpException => ApiResponse::error(__('messages.forbidden'), null, 403, 'forbidden'),

                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => ApiResponse::error(__('messages.not_found'), null, 404, 'not_found'),

                $e instanceof MethodNotAllowedHttpException => ApiResponse::error(__('messages.method_not_allowed'), null, 405, 'method_not_allowed'),

                $e instanceof ThrottleRequestsException => ApiResponse::error(__('messages.too_many_requests'), null, 429, 'too_many_requests'),

                $e instanceof HttpExceptionInterface => ApiResponse::error($e->getMessage() ?: __('messages.error'), null, $e->getStatusCode(), 'http_error'),

                // Never leak internals in production; show them while debugging.
                default => ApiResponse::error(
                    config('app.debug') ? $e->getMessage() : __('messages.server_error'),
                    null,
                    500,
                    'server_error',
                    config('app.debug') ? ['exception' => $e::class, 'file' => $e->getFile().':'.$e->getLine()] : null,
                ),
            };
        });
    })->create();
