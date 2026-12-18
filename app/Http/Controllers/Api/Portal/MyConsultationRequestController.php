<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\SubmitConsultationRequest;
use App\Http\Resources\ConsultationRequestResource;
use App\Models\Child;
use App\Models\ConsultationRequest;
use App\Services\ChildService;
use App\Services\ConsultationRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Parent portal: requests for the parent's own children only. */
class MyConsultationRequestController extends Controller
{
    public function __construct(
        private readonly ConsultationRequestService $service,
        private readonly ChildService $children,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(ConsultationRequestResource::collection($this->service->forGuardian($request->user())));
    }

    public function show(Request $request, ConsultationRequest $consultationRequest): JsonResponse
    {
        $this->service->ensureOwnedBy($consultationRequest, $request->user());

        return ApiResponse::success(new ConsultationRequestResource($this->service->show($consultationRequest)));
    }

    public function store(SubmitConsultationRequest $request, Child $child): JsonResponse
    {
        $this->children->ensureOwnedBy($child, $request->user());

        return ApiResponse::created(new ConsultationRequestResource($this->service->submit($child, $request->user(), $request->validated())));
    }
}
