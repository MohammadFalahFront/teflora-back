<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Appointment\BookingSettingsRequest;
use App\Services\BookingSettingsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BookingSettingsController extends Controller
{
    public function __construct(private readonly BookingSettingsService $service) {}

    public function show(): JsonResponse
    {
        return ApiResponse::success($this->service->get());
    }

    public function update(BookingSettingsRequest $request): JsonResponse
    {
        return ApiResponse::updated($this->service->update($request->validated()));
    }
}
