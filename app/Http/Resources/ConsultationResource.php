<?php

namespace App\Http\Resources;

use App\Models\Consultation;
use Illuminate\Http\Request;

/** The consultant's result. @mixin Consultation */
class ConsultationResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'health' => $this->health,
            'consultant_recommendations' => $this->consultant_recommendations,
            'home_recommendations' => $this->home_recommendations ?? [],
            'notes' => $this->notes,
            'needs_assessment' => $this->needs_assessment,
            'assessment_note' => $this->assessment_note,
            'finished' => $this->isFinished(),
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            ...$this->timestamps(),
        ];
    }
}
