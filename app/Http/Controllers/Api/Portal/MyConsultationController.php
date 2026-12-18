<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\ConsultationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The parent's finished consultations and their results. */
class MyConsultationController extends Controller
{
    public function __construct(private readonly ConsultationService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(AppointmentResource::collection($this->service->finishedFor($request->user())));
    }

    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        return ApiResponse::success(new AppointmentResource($this->service->finishedOf($appointment, $request->user())));
    }
}
