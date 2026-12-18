<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Report\ReportChildrenRequest;
use App\Http\Requests\Admin\Report\ReportIndexRequest;
use App\Http\Requests\Admin\Report\StoreReportRequest;
use App\Http\Requests\Admin\Report\UpdateReportRequest;
use App\Http\Resources\ChildResource;
use App\Http\Resources\ReportResource;
use App\Models\Child;
use App\Models\Report;
use App\Services\ReportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $service) {}

    public function index(ReportIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, ReportResource::class);
    }

    public function authors(): JsonResponse
    {
        return ApiResponse::success($this->service->authors());
    }

    /** Children with finished consultations or assessed levels, to pick for a new report. */
    public function children(ReportChildrenRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->children($request->validated()), null, ChildResource::class);
    }

    /** What a new report of the child can cover, and its reports so far. */
    public function sources(Child $child): JsonResponse
    {
        $sources = $this->service->sources($child);

        return ApiResponse::success([
            'child' => new ChildResource($child->load('guardian:id,name,email,phone')),
            'consultations' => $sources['consultations'],
            'assessments' => $sources['assessments'],
            'reports' => ReportResource::collection($sources['reports']),
        ]);
    }

    public function store(StoreReportRequest $request): JsonResponse
    {
        $data = $request->validated();
        $report = $this->service->createReport(Child::findOrFail($data['child_id']), $data['consultation_ids'], $data['assessment_ids'], $request->user());

        return ApiResponse::created($this->payload($request, $report));
    }

    public function show(Request $request, Report $report): JsonResponse
    {
        return ApiResponse::success($this->payload($request, $report));
    }

    public function update(UpdateReportRequest $request, Report $report): JsonResponse
    {
        $report = $this->service->saveContent($report, $request->validated('content'), $request->user());

        return ApiResponse::updated(['report' => new ReportResource($report), 'can' => $this->service->abilities($report, $request->user())]);
    }

    public function finalize(Request $request, Report $report): JsonResponse
    {
        return ApiResponse::updated($this->payload($request, $this->service->finalize($report, $request->user())), __('messages.reports.finalized'));
    }

    public function unlock(Request $request, Report $report): JsonResponse
    {
        return ApiResponse::updated($this->payload($request, $this->service->unlock($report, $request->user())), __('messages.reports.unlocked'));
    }

    public function destroy(Report $report): JsonResponse
    {
        $this->service->delete($report);

        return ApiResponse::deleted();
    }

    private function payload(Request $request, Report $report): array
    {
        $payload = $this->service->payload($report, $request->user());

        return [...$payload, 'report' => new ReportResource($payload['report'])];
    }
}
