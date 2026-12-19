<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SignatureRequest;
use App\Models\User;
use App\Services\SignatureService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The signed-in employee's own signature image (printed on reports). Only its owner can draw, upload or remove it. */
class SignatureController extends Controller
{
    public function __construct(private readonly SignatureService $service) {}

    public function showMine(Request $request): JsonResponse
    {
        return $this->show($request->user());
    }

    public function storeMine(SignatureRequest $request): JsonResponse
    {
        return $this->store($request, $request->user());
    }

    public function destroyMine(Request $request): JsonResponse
    {
        return $this->destroy($request->user());
    }

    private function show(User $user): JsonResponse
    {
        return ApiResponse::success(['signature' => $this->service->dataUrl($user)]);
    }

    private function store(SignatureRequest $request, User $user): JsonResponse
    {
        $this->service->store($user, $request->file('signature'));

        return ApiResponse::updated(['signature' => $this->service->dataUrl($user)]);
    }

    private function destroy(User $user): JsonResponse
    {
        $this->service->remove($user);

        return ApiResponse::updated(['signature' => null]);
    }
}
