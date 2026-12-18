<?php

namespace App\Http\Resources;

use App\Models\Recommendation;
use Illuminate\Http\Request;

/** @mixin Recommendation */
class RecommendationResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'specialization_id' => $this->specialization_id,
            'specialization' => $this->whenLoaded('specialization', fn () => $this->specialization ? ['id' => $this->specialization->id, 'name' => $this->specialization->name] : null),
            'is_active' => (bool) $this->is_active,
            ...$this->timestamps(),
        ];
    }
}
