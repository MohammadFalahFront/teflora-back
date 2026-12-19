<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\ChangePasswordRequest;
use App\Http\Requests\Portal\Profile\UpdateParentProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Parent portal: the parent's own account. */
class MyProfileController extends Controller
{
    public function __construct(private readonly ProfileService $service) {}

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new ProfileResource($request->user()));
    }

    public function update(UpdateParentProfileRequest $request): JsonResponse
    {
        $this->service->update($request->user(), $request->validated());

        return ApiResponse::updated(new ProfileResource($request->user()->refresh()));
    }

    public function password(ChangePasswordRequest $request): JsonResponse
    {
        $this->service->changePassword($request->user(), $request->validated('current_password'), $request->validated('password'));

        return ApiResponse::updated(null, __('profile.password_changed'));
    }
}
