<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\ReportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The parent's approved reports; each opens as its last approved copy. */
class MyReportController extends Controller
{
    public function __construct(private readonly ReportService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(ReportResource::collection($this->service->forGuardian($request->user())));
    }

    public function show(Request $request, Report $report): JsonResponse
    {
        $payload = $this->service->forParent($report, $request->user());

        return ApiResponse::success([...$payload, 'report' => new ReportResource($payload['report'])]);
    }
}
