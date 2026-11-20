<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Role\CreateRoleRequest;
use App\Http\Requests\Admin\Role\RoleIndexRequest;
use App\Http\Requests\Admin\Role\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\RoleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $service) {}

    public function index(RoleIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, RoleResource::class);
    }

    public function options(Request $request): JsonResponse
    {
        return ApiResponse::success(RoleResource::collection($this->service->options($request->user())));
    }

    public function show(Role $role): JsonResponse
    {
        return ApiResponse::success(new RoleResource($this->service->show($role)));
    }

    public function store(CreateRoleRequest $request): JsonResponse
    {
        return ApiResponse::created(new RoleResource($this->service->createRole($request->validated(), $request->user())));
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        return ApiResponse::updated(new RoleResource($this->service->updateRole($role, $request->validated(), $request->user())));
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->service->deleteRole($role);

        return ApiResponse::deleted();
    }

    /** Every permission, grouped by module, for the role form. */
    public function permissions(): JsonResponse
    {
        return ApiResponse::success($this->service->permissionGroups());
    }
}
