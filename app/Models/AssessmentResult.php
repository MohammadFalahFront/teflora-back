<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentResult extends Model
{
    protected $fillable = [
        'assessment_id', 'assessment_item_id', 'assessment_score_option_id', 'score',
        'include_in_plan', 'method', 'notes',
    ];

    protected function casts(): array
    {
        return ['score' => 'decimal:2', 'include_in_plan' => 'boolean'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(AssessmentItem::class, 'assessment_item_id');
    }

    public function scoreOption(): BelongsTo
    {
        return $this->belongsTo(AssessmentScoreOption::class, 'assessment_score_option_id');
    }
}
