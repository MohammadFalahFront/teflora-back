<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\SendSupportMessageRequest;
use App\Http\Resources\SupportMessageResource;
use App\Services\SupportMessageService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Parent portal «تواصل معنا»: the parent's own messages to the centre, and its replies. */
class MySupportMessageController extends Controller
{
    public function __construct(private readonly SupportMessageService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(SupportMessageResource::collection($this->service->forParent($request->user())));
    }

    public function store(SendSupportMessageRequest $request): JsonResponse
    {
        return ApiResponse::created(new SupportMessageResource($this->service->send($request->user(), $request->validated())));
    }
}
