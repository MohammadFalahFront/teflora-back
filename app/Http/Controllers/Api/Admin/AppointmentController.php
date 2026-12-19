<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Appointment\AppointmentIndexRequest;
use App\Http\Requests\Admin\Appointment\AppointmentPaymentRequest;
use App\Http\Requests\Admin\Appointment\AppointmentReasonRequest;
use App\Http\Requests\Admin\Appointment\RescheduleAppointmentRequest;
use App\Http\Requests\Admin\Appointment\SlotsRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentService;
use App\Services\SlotService;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $service,
        private readonly SlotService $slots,
    ) {}

    public function index(AppointmentIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, AppointmentResource::class);
    }

    public function show(Appointment $appointment): JsonResponse
    {
        return ApiResponse::success(new AppointmentResource($this->service->show($appointment)));
    }

    /** Free times of one day within the consultants' hours, with who is free at each (for staff dialogs). */
    public function slots(SlotsRequest $request): JsonResponse
    {
        $day = CarbonImmutable::parse($request->validated('date'), $this->slots->tz());
        $free = $this->slots->free($day, $day, $request->validated('consultant_id'), $request->validated('ignore_appointment_id'))[$day->toDateString()] ?? [];
        $names = User::whereIn('id', collect($free)->flatten()->unique())->pluck('name', 'id');

        return ApiResponse::success(collect($free)->map(fn (array $ids, string $time) => [
            'time' => $time,
            'consultants' => collect($ids)->map(fn (int $id) => ['id' => $id, 'name' => $names[$id] ?? null])->values(),
        ])->values());
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $moved = $this->service->reschedule(
            $appointment,
            $this->slots->parseLocal($request->validated('starts_at')),
            $request->validated('consultant_id'),
            $request->user(),
        );

        return ApiResponse::updated(new AppointmentResource($moved));
    }

    public function postpone(AppointmentReasonRequest $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated(new AppointmentResource($this->service->postpone($appointment, $request->validated('reason'), $request->user())));
    }

    public function cancel(AppointmentReasonRequest $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated(new AppointmentResource($this->service->cancel($appointment, $request->validated('reason'), $request->user())));
    }

    public function missed(AppointmentReasonRequest $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated(new AppointmentResource($this->service->markMissed($appointment, $request->validated('reason'), $request->user())));
    }

    public function payment(AppointmentPaymentRequest $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::updated(new AppointmentResource($this->service->setPayment($appointment, $request->validated('method'), $request->user(), $request->validated('fee'), $request->has('fee'))));
    }
}
