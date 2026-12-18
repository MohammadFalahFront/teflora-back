<?php

namespace App\Http\Controllers\Api\Admin\Milestone;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Milestone\ItemIndexRequest;
use App\Http\Requests\Admin\Milestone\ItemRequest;
use App\Http\Resources\MilestoneItemResource;
use App\Http\Resources\MilestoneLevelResource;
use App\Models\MilestoneItem;
use App\Services\MilestoneItemService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ItemController extends Controller
{
    public function __construct(private readonly MilestoneItemService $service) {}

    public function levels(): JsonResponse
    {
        return ApiResponse::success(MilestoneLevelResource::collection($this->service->levels()));
    }

    /** All milestones of one level (at most a few dozen), ordered by domain. */
    public function index(ItemIndexRequest $request): JsonResponse
    {
        return ApiResponse::success(MilestoneItemResource::collection($this->service->forLevel((int) $request->validated('level_id'))));
    }

    public function show(MilestoneItem $item): JsonResponse
    {
        return ApiResponse::success(new MilestoneItemResource($this->service->show($item)));
    }

    public function store(ItemRequest $request): JsonResponse
    {
        return ApiResponse::created(new MilestoneItemResource($this->service->show($this->service->create($request->validated()))));
    }

    public function update(ItemRequest $request, MilestoneItem $item): JsonResponse
    {
        return ApiResponse::updated(new MilestoneItemResource($this->service->show($this->service->update($item, $request->validated()))));
    }

    public function destroy(MilestoneItem $item): JsonResponse
    {
        $this->service->delete($item);

        return ApiResponse::deleted();
    }
}
