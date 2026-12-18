<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\ChangePasswordRequest;
use App\Http\Requests\Admin\Profile\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The signed-in employee's own profile; no permission needed. */
class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $service) {}

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new ProfileResource($this->service->show($request->user())));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        return ApiResponse::updated(new ProfileResource($this->service->update($request->user(), $request->validated())));
    }

    public function password(ChangePasswordRequest $request): JsonResponse
    {
        $this->service->changePassword($request->user(), $request->validated('current_password'), $request->validated('password'));

        return ApiResponse::updated(null, __('profile.password_changed'));
    }
}
