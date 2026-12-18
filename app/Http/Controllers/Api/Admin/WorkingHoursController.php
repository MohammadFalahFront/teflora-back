<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WorkingHours\SetWeekRequest;
use App\Http\Requests\Admin\WorkingHours\StoreDayOffRequest;
use App\Http\Requests\Admin\WorkingHours\WorkingHoursIndexRequest;
use App\Http\Resources\ConsultantResource;
use App\Models\DayOff;
use App\Models\User;
use App\Services\WorkingHoursService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class WorkingHoursController extends Controller
{
    public function __construct(private readonly WorkingHoursService $service) {}

    public function index(WorkingHoursIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, ConsultantResource::class);
    }

    public function show(User $consultant): JsonResponse
    {
        return ApiResponse::success(new ConsultantResource($this->service->show($consultant)));
    }

    public function update(SetWeekRequest $request, User $consultant): JsonResponse
    {
        return ApiResponse::updated(new ConsultantResource($this->service->setWeek($consultant, $request->validated('hours'))));
    }

    public function storeDayOff(StoreDayOffRequest $request, User $consultant): JsonResponse
    {
        $this->service->addDayOff($consultant, $request->validated());

        return ApiResponse::created(new ConsultantResource($this->service->show($consultant)));
    }

    public function destroyDayOff(User $consultant, DayOff $dayOff): JsonResponse
    {
        abort_unless($dayOff->user_id === $consultant->id, 404);
        $this->service->deleteDayOff($dayOff);

        return ApiResponse::deleted();
    }
}
