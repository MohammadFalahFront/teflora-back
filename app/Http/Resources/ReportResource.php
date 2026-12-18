<?php

namespace App\Http\Resources;

use App\Models\Report;
use Illuminate\Http\Request;

/** @mixin Report */
class ReportResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $person = fn ($user) => $user ? ['id' => $user->id, 'name' => $user->name] : null;

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'sent' => $this->wasSent(),
            'child' => $this->whenLoaded('child', fn () => $this->child ? [
                'id' => $this->child->id,
                'file_no' => $this->child->file_no,
                'full_name' => $this->child->fullName(),
                'first_name' => $this->child->first_name,
                'gender' => $this->child->gender->value,
                'guardian' => $this->child->relationLoaded('guardian') ? $person($this->child->guardian) : null,
            ] : null),
            'consultations_count' => count($this->consultation_ids ?? []),
            'assessments_count' => count($this->assessment_ids ?? []),
            'created_by' => $this->whenLoaded('creator', fn () => $person($this->creator)),
            'updated_by' => $this->whenLoaded('updater', fn () => $person($this->updater)),
            'finalized_by' => $this->whenLoaded('finalizer', fn () => $person($this->finalizer)),
            'finalized_at' => $this->finalized_at?->toIso8601String(),
            ...$this->timestamps(),
        ];
    }
}
