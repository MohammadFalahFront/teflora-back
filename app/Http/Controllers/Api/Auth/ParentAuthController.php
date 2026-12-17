<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ParentRegisterRequest;
use App\Http\Resources\ProfileResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Parent portal: sign up, sign in, sign out. */
class ParentAuthController extends Controller
{
    public function __construct(private readonly AuthService $service) {}

    public function register(ParentRegisterRequest $request): JsonResponse
    {
        $session = $this->service->registerParent($request->validated(), (string) $request->ip());

        return ApiResponse::created($this->session($session), __('messages.auth.registered'));
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $session = $this->service->loginParent($request->validated('email'), $request->validated('password'), (string) $request->ip());

        return ApiResponse::success($this->session($session), __('messages.auth.logged_in'));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->service->logout($request->user());

        return ApiResponse::success(null, __('messages.auth.logged_out'));
    }

    private function session(array $session): array
    {
        return [...$session, 'user' => (new ProfileResource($session['user']))->resolve()];
    }
}
