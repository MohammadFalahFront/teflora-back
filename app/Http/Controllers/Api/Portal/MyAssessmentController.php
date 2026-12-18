<?php

namespace App\Http\Controllers\Api\Portal;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AssessmentResource;
use App\Models\Assessment;
use App\Services\AssessmentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The parent's Milestone assessments; the result shows the levels done so far. */
class MyAssessmentController extends Controller
{
    public function __construct(private readonly AssessmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(AssessmentResource::collection($this->service->forGuardian($request->user())));
    }

    public function show(Request $request, Assessment $assessment): JsonResponse
    {
        $this->service->ensureOwnedBy($assessment, $request->user());

        return ApiResponse::success([
            'assessment' => new AssessmentResource($this->service->show($assessment)),
            'remaining_levels' => $this->service->remainingLevels($assessment),
            ...($assessment->status === AssessmentStatus::InProgress ? ['levels' => []] : $this->service->result($assessment)),
        ]);
    }
}
