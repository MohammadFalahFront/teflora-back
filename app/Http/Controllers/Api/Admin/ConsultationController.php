<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Appointment\AppointmentIndexRequest;
use App\Http\Requests\Admin\Appointment\AppointmentReasonRequest;
use App\Http\Requests\Admin\Consultation\SaveConsultationRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\ChildResource;
use App\Http\Resources\ConsultationRequestResource;
use App\Models\Appointment;
use App\Services\ConsultationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsultationController extends Controller
{
    public function __construct(private readonly ConsultationService $service) {}

    public function index(AppointmentIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listFor($request->user(), $request->validated()), null, AppointmentResource::class);
    }

    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        $this->service->ensureCanView($appointment, $request->user());

        return ApiResponse::success($this->payload($request, $appointment));
    }

    public function start(Request $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated($this->payload($request, $this->service->start($appointment, $request->user())));
    }

    public function update(SaveConsultationRequest $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated($this->payload($request, $this->service->saveResult($appointment, $request->validated(), $request->user())));
    }

    public function finish(SaveConsultationRequest $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated($this->payload($request, $this->service->finish($appointment, $request->validated(), $request->user())));
    }

    public function missed(AppointmentReasonRequest $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated($this->payload($request, $this->service->markMissed($appointment, $request->validated('reason'), $request->user())));
    }

    private function payload(Request $request, Appointment $appointment): array
    {
        $details = $this->service->details($appointment);

        return [
            'appointment' => new AppointmentResource($details['appointment']),
            'request' => $details['request'] ? new ConsultationRequestResource($details['request']) : null,
            'child' => $details['child'] ? new ChildResource($details['child']) : null,
            'history' => AppointmentResource::collection($details['history']),
            'can' => $this->service->abilities($details['appointment'], $request->user()),
        ];
    }
}
