<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\User\CreateUserRequest;
use App\Http\Requests\Admin\User\UpdateUserRequest;
use App\Http\Requests\Admin\User\UserIndexRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private readonly UserService $service) {}

    public function index(UserIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, UserResource::class);
    }

    public function show(User $user): JsonResponse
    {
        return ApiResponse::success(new UserResource($this->service->show($user)));
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        return ApiResponse::created(new UserResource($this->service->createEmployee($request->validated(), $request->user())));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        return ApiResponse::updated(new UserResource($this->service->updateUser($user, $request->validated(), $request->user())));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->service->deleteUser($user, $request->user());

        return ApiResponse::deleted();
    }
}
