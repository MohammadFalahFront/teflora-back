<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\BookAppointmentRequest;
use App\Http\Requests\Portal\CustomTimeRequest;
use App\Http\Resources\AppointmentRequestResource;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\ConsultationRequest;
use App\Services\AppointmentRequestService;
use App\Services\AppointmentService;
use App\Services\BookingSettingsService;
use App\Services\ConsultationRequestService;
use App\Services\SlotService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Parent portal: book, move and cancel the parent's own appointments. */
class MyAppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $service,
        private readonly AppointmentRequestService $customTimes,
        private readonly ConsultationRequestService $requests,
        private readonly SlotService $slots,
        private readonly BookingSettingsService $settings,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(AppointmentResource::collection($this->service->forGuardian($request->user())));
    }

    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        $this->service->ensureOwnedBy($appointment, $request->user());

        return ApiResponse::success(new AppointmentResource($this->service->show($appointment)));
    }

    /** Free days and times for the next 30 days (no consultant names), with the fee. */
    public function slots(Request $request): JsonResponse
    {
        $settings = $this->settings->get();

        return ApiResponse::success([
            'days' => $this->slots->parentDays(),
            'slot_minutes' => $settings['slot_minutes'],
            'fee' => $settings['consultation_fee'],
            'currency' => $settings['currency'],
            'timezone' => $settings['timezone'],
        ]);
    }

    public function book(BookAppointmentRequest $request, ConsultationRequest $consultationRequest): JsonResponse
    {
        $this->requests->ensureOwnedBy($consultationRequest, $request->user());

        return ApiResponse::created(new AppointmentResource($this->service->book(
            $consultationRequest,
            $this->slots->parseLocal($request->validated('starts_at')),
            $request->user(),
        )));
    }

    public function customTime(CustomTimeRequest $request, ConsultationRequest $consultationRequest): JsonResponse
    {
        $this->requests->ensureOwnedBy($consultationRequest, $request->user());

        return ApiResponse::created(new AppointmentRequestResource($this->customTimes->submit($consultationRequest, $request->validated('preferred_times'))));
    }

    public function reschedule(BookAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $this->service->ensureOwnedBy($appointment, $request->user());

        return ApiResponse::updated(new AppointmentResource($this->service->rescheduleByParent(
            $appointment,
            $this->slots->parseLocal($request->validated('starts_at')),
        )));
    }

    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        $this->service->ensureOwnedBy($appointment, $request->user());

        return ApiResponse::updated(new AppointmentResource($this->service->cancelByParent($appointment, $request->user())));
    }
}
