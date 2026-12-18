<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Child\StoreChildAttachmentRequest;
use App\Http\Requests\Portal\CreateMyChildRequest;
use App\Http\Requests\Portal\UpdateMyChildRequest;
use App\Http\Resources\ChildAttachmentResource;
use App\Http\Resources\ChildResource;
use App\Models\Child;
use App\Models\ChildAttachment;
use App\Services\ChildService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Parent portal: the signed-in parent's own children only. */
class MyChildController extends Controller
{
    public function __construct(private readonly ChildService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(ChildResource::collection($this->service->forGuardian($request->user())));
    }

    public function show(Request $request, Child $child): JsonResponse
    {
        $this->service->ensureOwnedBy($child, $request->user());

        return ApiResponse::success(new ChildResource($this->service->profile($child)));
    }

    public function update(UpdateMyChildRequest $request, Child $child): JsonResponse
    {
        $this->service->ensureOwnedBy($child, $request->user());
        $this->service->update($child, $request->validated());

        return ApiResponse::updated(new ChildResource($this->service->profile($child->refresh())));
    }

    public function store(CreateMyChildRequest $request): JsonResponse
    {
        $data = [...$request->validated(), 'guardian_id' => $request->user()->id];

        return ApiResponse::created(new ChildResource($this->service->createChild($data, $request->user())));
    }

    public function storeAttachment(StoreChildAttachmentRequest $request, Child $child): JsonResponse
    {
        $this->service->ensureOwnedBy($child, $request->user());
        $attachment = $this->service->addAttachment($child, $request->file('file'), $request->validated('title'), $request->user());

        return ApiResponse::created(new ChildAttachmentResource($attachment));
    }

    public function downloadAttachment(Request $request, Child $child, ChildAttachment $attachment): StreamedResponse
    {
        $this->service->ensureOwnedBy($child, $request->user());

        return $this->service->downloadAttachment($attachment);
    }
}
