<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Specialization\CreateSpecializationRequest;
use App\Http\Requests\Admin\Specialization\SpecializationIndexRequest;
use App\Http\Requests\Admin\Specialization\UpdateSpecializationRequest;
use App\Http\Resources\SpecializationResource;
use App\Models\Specialization;
use App\Services\SpecializationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Reference controller: no logic — validated request in, service call, ApiResponse out.
 */
class SpecializationController extends Controller
{
    public function __construct(private readonly SpecializationService $service) {}

    public function index(SpecializationIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, SpecializationResource::class);
    }

    public function options(): JsonResponse
    {
        return ApiResponse::success(SpecializationResource::collection($this->service->options()));
    }

    public function show(Specialization $specialization): JsonResponse
    {
        return ApiResponse::success(new SpecializationResource($this->service->show($specialization)));
    }

    public function store(CreateSpecializationRequest $request): JsonResponse
    {
        return ApiResponse::created(new SpecializationResource($this->service->create($request->validated())));
    }

    public function update(UpdateSpecializationRequest $request, Specialization $specialization): JsonResponse
    {
        return ApiResponse::updated(new SpecializationResource($this->service->update($specialization, $request->validated())));
    }

    public function destroy(Specialization $specialization): JsonResponse
    {
        $this->service->delete($specialization);

        return ApiResponse::deleted();
    }
}
