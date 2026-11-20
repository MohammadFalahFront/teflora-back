<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\ProfileResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $service) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $session = $this->service->login($request->validated('email'), $request->validated('password'), (string) $request->ip());

        return ApiResponse::success([
            'token' => $session['token'],
            'token_type' => $session['token_type'],
            'user' => (new ProfileResource($session['user']))->resolve(),
        ], __('messages.auth.logged_in'));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->service->logout($request->user());

        return ApiResponse::success(null, __('messages.auth.logged_out'));
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new ProfileResource($this->service->profile($request->user())));
    }
}
