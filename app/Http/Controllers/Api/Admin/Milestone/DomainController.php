<?php

namespace App\Http\Controllers\Api\Admin\Milestone;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Milestone\DomainRequest;
use App\Http\Resources\MilestoneDomainResource;
use App\Models\MilestoneDomain;
use App\Services\MilestoneDomainService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class DomainController extends Controller
{
    public function __construct(private readonly MilestoneDomainService $service) {}

    /** Every domain (there are few), in display order. */
    public function index(): JsonResponse
    {
        return ApiResponse::success(MilestoneDomainResource::collection($this->service->all()));
    }

    public function store(DomainRequest $request): JsonResponse
    {
        return ApiResponse::created(new MilestoneDomainResource($this->service->create($request->validated())));
    }

    public function update(DomainRequest $request, MilestoneDomain $domain): JsonResponse
    {
        return ApiResponse::updated(new MilestoneDomainResource($this->service->update($domain, $request->validated())));
    }

    public function destroy(MilestoneDomain $domain): JsonResponse
    {
        $this->service->delete($domain);

        return ApiResponse::deleted();
    }
}
