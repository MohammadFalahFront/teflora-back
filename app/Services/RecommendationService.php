<?php

namespace App\Services;

use App\Models\Recommendation;
use Illuminate\Database\Eloquent\Collection;

/** @extends BaseService<Recommendation> */
class RecommendationService extends BaseService
{
    protected string $model = Recommendation::class;

    protected array $with = ['specialization:id,name'];

    protected array $searchable = ['title', 'body'];

    /** Active recommendations for the consultation's picker, optionally of one specialization. */
    public function options(?int $specializationId = null): Collection
    {
        return Recommendation::query()
            ->with('specialization:id,name')
            ->where('is_active', true)
            ->when($specializationId, fn ($q) => $q->where('specialization_id', $specializationId))
            ->orderBy('title')
            ->get();
    }

    protected function beforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
