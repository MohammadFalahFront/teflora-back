<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\AppointmentSlotsRequest;
use App\Http\Requests\Portal\BookAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\ConsultationRequest;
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

    /** The consultants with free times in the next 30 days, the days and times (of consultant_id if given), and the fee. */
    public function slots(AppointmentSlotsRequest $request): JsonResponse
    {
        $settings = $this->settings->get();

        return ApiResponse::success([
            ...$this->slots->parentAvailability($request->integer('consultant_id') ?: null),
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
            $request->integer('consultant_id') ?: null,
        )));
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
