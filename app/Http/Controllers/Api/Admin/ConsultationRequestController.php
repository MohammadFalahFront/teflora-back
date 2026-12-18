<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ConsultationRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConsultationRequest\ConsultationRequestIndexRequest;
use App\Http\Requests\Admin\ConsultationRequest\ReviewConsultationRequest;
use App\Http\Resources\ConsultationRequestResource;
use App\Models\ConsultationRequest;
use App\Services\ConsultationRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ConsultationRequestController extends Controller
{
    public function __construct(private readonly ConsultationRequestService $service) {}

    public function index(ConsultationRequestIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, ConsultationRequestResource::class);
    }

    public function show(ConsultationRequest $consultationRequest): JsonResponse
    {
        return ApiResponse::success(new ConsultationRequestResource($this->service->show($consultationRequest)));
    }

    public function review(ReviewConsultationRequest $request, ConsultationRequest $consultationRequest): JsonResponse
    {
        $reviewed = $this->service->review(
            $consultationRequest,
            ConsultationRequestStatus::from($request->validated('decision')),
            $request->validated('note'),
            $request->user(),
        );

        return ApiResponse::updated(new ConsultationRequestResource($reviewed));
    }
}
