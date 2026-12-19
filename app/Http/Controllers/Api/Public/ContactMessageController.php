<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\SubmitContactMessageRequest;
use App\Services\SupportMessageService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

/** The website's «تواصل معنا» form: no account, rate limited, and a bot gets the same answer but nothing is saved. */
class ContactMessageController extends Controller
{
    public function __construct(private readonly SupportMessageService $service) {}

    public function store(SubmitContactMessageRequest $request): JsonResponse
    {
        if (! $request->isBot()) {
            $this->service->sendFromWebsite(Arr::except($request->validated(), ['website']), $request->ip());
        }

        return ApiResponse::created(null, __('messages.support_messages.received'));
    }
}
