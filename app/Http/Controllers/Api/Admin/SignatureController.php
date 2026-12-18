<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SignatureRequest;
use App\Models\User;
use App\Services\SignatureService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Signature images: the signed-in employee's own (/signature), or any employee's from the users page. */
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

    public function show(User $user): JsonResponse
    {
        return ApiResponse::success(['signature' => $this->service->dataUrl($user)]);
    }

    public function store(SignatureRequest $request, User $user): JsonResponse
    {
        $this->service->store($user, $request->file('signature'));

        return ApiResponse::updated(['signature' => $this->service->dataUrl($user)]);
    }

    public function destroy(User $user): JsonResponse
    {
        $this->service->remove($user);

        return ApiResponse::updated(['signature' => null]);
    }
}
