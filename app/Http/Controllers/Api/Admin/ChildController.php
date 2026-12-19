<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Child\ChildIndexRequest;
use App\Http\Requests\Admin\Child\CreateChildRequest;
use App\Http\Requests\Admin\Child\StoreChildAttachmentRequest;
use App\Http\Requests\Admin\Child\UpdateChildRequest;
use App\Http\Resources\ChildAttachmentResource;
use App\Http\Resources\ChildResource;
use App\Models\Child;
use App\Models\ChildAttachment;
use App\Services\ChildService;
use App\Services\ParentFinanceService;
use Illuminate\Http\Request;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChildController extends Controller
{
    public function __construct(
        private readonly ChildService $service,
        private readonly ParentFinanceService $finance,
    ) {}

    public function index(ChildIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, ChildResource::class);
    }

    /** Everything about the child; the payments only for those who handle appointments. */
    public function show(Request $request, Child $child): JsonResponse
    {
        $data = (new ChildResource($this->service->profile($child, true)))->resolve();
        $user = $request->user();
        $data['finance'] = $user->can('appointments.index') || $user->can('appointments.payment') ? $this->finance->forChild($child) : null;

        return ApiResponse::success($data);
    }

    public function store(CreateChildRequest $request): JsonResponse
    {
        return ApiResponse::created(new ChildResource($this->service->createChild($request->validated(), $request->user())));
    }

    public function update(UpdateChildRequest $request, Child $child): JsonResponse
    {
        return ApiResponse::updated(new ChildResource($this->service->update($child, $request->validated())));
    }

    public function destroy(Child $child): JsonResponse
    {
        $this->service->delete($child);

        return ApiResponse::deleted();
    }

    public function storeAttachment(StoreChildAttachmentRequest $request, Child $child): JsonResponse
    {
        $attachment = $this->service->addAttachment($child, $request->file('file'), $request->validated('title'), $request->user());

        return ApiResponse::created(new ChildAttachmentResource($attachment));
    }

    public function downloadAttachment(Child $child, ChildAttachment $attachment): StreamedResponse
    {
        return $this->service->downloadAttachment($attachment);
    }

    public function destroyAttachment(Child $child, ChildAttachment $attachment): JsonResponse
    {
        $this->service->deleteAttachment($attachment);

        return ApiResponse::deleted();
    }
}
