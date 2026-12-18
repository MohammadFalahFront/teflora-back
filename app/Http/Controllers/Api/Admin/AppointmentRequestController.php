<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Appointment\RescheduleAppointmentRequest;
use App\Http\Requests\Admin\AppointmentRequest\AppointmentRequestIndexRequest;
use App\Http\Resources\AppointmentRequestResource;
use App\Models\AppointmentRequest;
use App\Services\AppointmentRequestService;
use App\Services\AppointmentService;
use App\Services\SlotService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Custom-time requests: parents who found no suitable slot. */
class AppointmentRequestController extends Controller
{
    public function __construct(
        private readonly AppointmentRequestService $service,
        private readonly AppointmentService $appointments,
        private readonly SlotService $slots,
    ) {}

    public function index(AppointmentRequestIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, AppointmentRequestResource::class);
    }

    public function show(AppointmentRequest $appointmentRequest): JsonResponse
    {
        return ApiResponse::success(new AppointmentRequestResource($this->service->show($appointmentRequest)));
    }

    public function schedule(RescheduleAppointmentRequest $request, AppointmentRequest $appointmentRequest): JsonResponse
    {
        $this->appointments->scheduleCustom(
            $appointmentRequest,
            (int) $request->validated('consultant_id'),
            $this->slots->parseLocal($request->validated('starts_at')),
            $request->user(),
        );

        return ApiResponse::updated(new AppointmentRequestResource($this->service->show($appointmentRequest->refresh())));
    }
}
