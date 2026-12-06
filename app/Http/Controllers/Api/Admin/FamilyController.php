<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingRequestIndexRequest;
use App\Http\Requests\Admin\ChildRequest;
use App\Http\Requests\Admin\FamilyIndexRequest;
use App\Http\Requests\Admin\GuardianRequest;
use App\Http\Requests\Admin\UpdateBookingRequestRequest;
use App\Http\Requests\PublicBookingRequest;
use App\Http\Resources\BookingRequestResource;
use App\Http\Resources\BookingRequestSummaryResource;
use App\Http\Resources\ChildResource;
use App\Http\Resources\ChildSummaryResource;
use App\Http\Resources\GuardianResource;
use App\Http\Resources\GuardianSummaryResource;
use App\Models\BookingRequest;
use App\Models\Child;
use App\Models\Guardian;
use App\Services\FamilyService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class FamilyController extends Controller
{
    public function __construct(private readonly FamilyService $service) {}

    public function guardians(FamilyIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->guardians($request->validated()), null, GuardianSummaryResource::class);
    }

    public function guardianOptions(): JsonResponse
    {
        $options = $this->service->guardianOptions()->map(fn (Guardian $guardian) => [
            'id' => $guardian->id,
            'name' => $guardian->getTranslation('full_name', app()->getLocale()),
            'phone' => $guardian->user?->phone,
        ]);

        return ApiResponse::success($options);
    }

    public function guardian(Guardian $guardian): JsonResponse
    {
        return ApiResponse::success(new GuardianResource($this->service->guardian($guardian)));
    }

    public function storeGuardian(GuardianRequest $request): JsonResponse
    {
        return ApiResponse::created(new GuardianResource($this->service->createGuardian($request->validated())));
    }

    public function updateGuardian(GuardianRequest $request, Guardian $guardian): JsonResponse
    {
        return ApiResponse::updated(new GuardianResource($this->service->updateGuardian($guardian, $request->validated())));
    }

    public function destroyGuardian(Guardian $guardian): JsonResponse
    {
        $this->service->deleteGuardian($guardian);

        return ApiResponse::deleted();
    }

    public function children(FamilyIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->children($request->validated()), null, ChildSummaryResource::class);
    }

    public function childOptions(): JsonResponse
    {
        $options = $this->service->childOptions()->map(fn (Child $child) => [
            'id' => $child->id,
            'file_no' => $child->file_no,
            'name' => trim($child->getTranslation('first_name', app()->getLocale()).' '.$child->getTranslation('last_name', app()->getLocale())),
        ]);

        return ApiResponse::success($options);
    }

    public function child(Child $child): JsonResponse
    {
        return ApiResponse::success(new ChildResource($this->service->child($child)));
    }

    public function storeChild(ChildRequest $request): JsonResponse
    {
        return ApiResponse::created(new ChildResource($this->service->createChild($request->validated(), $request->user())));
    }

    public function updateChild(ChildRequest $request, Child $child): JsonResponse
    {
        return ApiResponse::updated(new ChildResource($this->service->updateChild($child, $request->validated())));
    }

    public function destroyChild(Child $child): JsonResponse
    {
        $this->service->deleteChild($child);

        return ApiResponse::deleted();
    }

    public function bookingRequests(BookingRequestIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->bookingRequests($request->validated()), null, BookingRequestSummaryResource::class);
    }

    public function bookingRequest(BookingRequest $bookingRequest): JsonResponse
    {
        return ApiResponse::success(new BookingRequestResource($this->service->bookingRequest($bookingRequest)));
    }

    public function storeBookingRequest(PublicBookingRequest $request): JsonResponse
    {
        return ApiResponse::created(new BookingRequestResource(
            $this->service->createBookingRequest($request->validated(), $request->ip()),
        ));
    }

    public function updateBookingRequest(UpdateBookingRequestRequest $request, BookingRequest $bookingRequest): JsonResponse
    {
        return ApiResponse::updated(new BookingRequestResource(
            $this->service->updateBookingRequest($bookingRequest, $request->validated(), $request->user()),
        ));
    }

    public function destroyBookingRequest(BookingRequest $bookingRequest): JsonResponse
    {
        $this->service->deleteBookingRequest($bookingRequest);

        return ApiResponse::deleted();
    }
}
