<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Active consultants for dropdowns (filters, assigning a time). */
class ConsultantController extends Controller
{
    public function options(): JsonResponse
    {
        return ApiResponse::success(User::query()
            ->where('type', UserType::Employee)->where('status', UserStatus::Active)->where('is_consultant', true)
            ->orderBy('name')->get(['id', 'name']));
    }
}
