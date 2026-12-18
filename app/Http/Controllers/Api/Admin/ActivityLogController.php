<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityLog\ActivityLogIndexRequest;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/** «سجل النشاط»: read only; nothing here edits or deletes a line. */
class ActivityLogController extends Controller
{
    public function __construct(private readonly ActivityLogService $service) {}

    public function index(ActivityLogIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, ActivityLogResource::class);
    }

    public function users(): JsonResponse
    {
        return ApiResponse::success($this->service->users());
    }

    public function show(ActivityLog $activityLog): JsonResponse
    {
        return ApiResponse::success(new ActivityLogResource($activityLog));
    }
}
