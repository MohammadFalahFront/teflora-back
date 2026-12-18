<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VisitorRequest\MarkContactedRequest;
use App\Http\Requests\Admin\VisitorRequest\VisitorRequestIndexRequest;
use App\Http\Resources\VisitorRequestResource;
use App\Models\VisitorRequest;
use App\Services\VisitorRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class VisitorRequestController extends Controller
{
    public function __construct(private readonly VisitorRequestService $service) {}

    public function index(VisitorRequestIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, VisitorRequestResource::class);
    }

    public function show(VisitorRequest $visitorRequest): JsonResponse
    {
        return ApiResponse::success(new VisitorRequestResource($this->service->show($visitorRequest)));
    }

    public function contact(MarkContactedRequest $request, VisitorRequest $visitorRequest): JsonResponse
    {
        $updated = $this->service->setContacted($visitorRequest, $request->boolean('contacted'), $request->validated('contact_note'), $request->user());

        return ApiResponse::updated(new VisitorRequestResource($updated));
    }

    public function destroy(VisitorRequest $visitorRequest): JsonResponse
    {
        $this->service->delete($visitorRequest);

        return ApiResponse::deleted();
    }
}
