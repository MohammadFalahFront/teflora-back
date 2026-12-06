<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentDomainScore extends Model
{
    protected $fillable = [
        'assessment_id', 'assessment_domain_id', 'score', 'max_score', 'percentage',
        'mastered_count', 'emerging_count', 'not_mastered_count', 'developmental_age_months', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'mastered_count' => 'integer',
            'emerging_count' => 'integer',
            'not_mastered_count' => 'integer',
            'developmental_age_months' => 'integer',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(AssessmentDomain::class, 'assessment_domain_id');
    }
}
