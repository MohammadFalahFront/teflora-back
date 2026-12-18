<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Recommendation\CreateRecommendationRequest;
use App\Http\Requests\Admin\Recommendation\RecommendationIndexRequest;
use App\Http\Requests\Admin\Recommendation\RecommendationOptionsRequest;
use App\Http\Requests\Admin\Recommendation\UpdateRecommendationRequest;
use App\Http\Resources\RecommendationResource;
use App\Models\Recommendation;
use App\Services\RecommendationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class RecommendationController extends Controller
{
    public function __construct(private readonly RecommendationService $service) {}

    public function index(RecommendationIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginate($request->validated()), null, RecommendationResource::class);
    }

    public function options(RecommendationOptionsRequest $request): JsonResponse
    {
        return ApiResponse::success(RecommendationResource::collection($this->service->options($request->validated('specialization_id'))));
    }

    public function show(Recommendation $recommendation): JsonResponse
    {
        return ApiResponse::success(new RecommendationResource($this->service->show($recommendation)));
    }

    public function store(CreateRecommendationRequest $request): JsonResponse
    {
        return ApiResponse::created(new RecommendationResource($this->service->show($this->service->create($request->validated()))));
    }

    public function update(UpdateRecommendationRequest $request, Recommendation $recommendation): JsonResponse
    {
        return ApiResponse::updated(new RecommendationResource($this->service->show($this->service->update($recommendation, $request->validated()))));
    }

    public function destroy(Recommendation $recommendation): JsonResponse
    {
        $this->service->delete($recommendation);

        return ApiResponse::deleted();
    }
}
