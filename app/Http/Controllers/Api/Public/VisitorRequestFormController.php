<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitVisitorRequest;
use App\Services\VisitorRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

/** The public visitor form: no account, rate limited, and a bot gets the same answer but nothing is saved. */
class VisitorRequestFormController extends Controller
{
    public function __construct(private readonly VisitorRequestService $service) {}

    public function store(SubmitVisitorRequest $request): JsonResponse
    {
        if (! $request->isBot()) {
            $this->service->submit(Arr::except($request->validated(), ['website']), $request->ip());
        }

        return ApiResponse::created(null, __('messages.visitor_requests.received'));
    }
}
