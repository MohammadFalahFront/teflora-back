<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\FinanceRequest;
use App\Services\ParentFinanceService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Parent portal «المالية»: what the parent owes and paid for consultations. */
class MyFinanceController extends Controller
{
    public function __construct(private readonly ParentFinanceService $service) {}

    public function index(FinanceRequest $request): JsonResponse
    {
        $childId = $request->validated('child_id');

        return ApiResponse::success($this->service->summary($request->user(), $childId !== null ? (int) $childId : null));
    }
}
