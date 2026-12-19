<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SupportMessage\ReplySupportMessageRequest;
use App\Http\Requests\Admin\SupportMessage\SupportMessageIndexRequest;
use App\Http\Resources\SupportMessageResource;
use App\Models\SupportMessage;
use App\Services\SupportMessageService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** «رسائل الدعم»: parents' messages from the portal. */
class SupportMessageController extends Controller
{
    public function __construct(private readonly SupportMessageService $service) {}

    public function index(SupportMessageIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, SupportMessageResource::class);
    }

    public function counts(): JsonResponse
    {
        return ApiResponse::success($this->service->counts());
    }

    public function parents(): JsonResponse
    {
        return ApiResponse::success($this->service->parents());
    }

    public function show(Request $request, SupportMessage $supportMessage): JsonResponse
    {
        return ApiResponse::success(new SupportMessageResource($this->service->open($supportMessage, $request->user())));
    }

    public function reply(ReplySupportMessageRequest $request, SupportMessage $supportMessage): JsonResponse
    {
        return ApiResponse::updated(new SupportMessageResource($this->service->reply($supportMessage, $request->validated('reply'), $request->user())));
    }

    public function destroy(SupportMessage $supportMessage): JsonResponse
    {
        $this->service->delete($supportMessage);

        return ApiResponse::deleted();
    }
}
