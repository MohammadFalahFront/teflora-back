<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Guardian\CreateGuardianRequest;
use App\Http\Requests\Admin\Guardian\GuardianIndexRequest;
use App\Http\Requests\Admin\Guardian\UpdateGuardianRequest;
use App\Http\Resources\GuardianResource;
use App\Models\User;
use App\Services\GuardianService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class GuardianController extends Controller
{
    public function __construct(private readonly GuardianService $service) {}

    public function index(GuardianIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, GuardianResource::class);
    }

    public function options(): JsonResponse
    {
        return ApiResponse::success(GuardianResource::collection($this->service->options()));
    }

    public function show(User $guardian): JsonResponse
    {
        return ApiResponse::success(new GuardianResource($this->service->show($guardian)));
    }

    public function store(CreateGuardianRequest $request): JsonResponse
    {
        return ApiResponse::created(new GuardianResource($this->service->createGuardian($request->validated())));
    }

    public function update(UpdateGuardianRequest $request, User $guardian): JsonResponse
    {
        return ApiResponse::updated(new GuardianResource($this->service->updateGuardian($guardian, $request->validated())));
    }

    public function destroy(User $guardian): JsonResponse
    {
        $this->service->delete($guardian);

        return ApiResponse::deleted();
    }
}
