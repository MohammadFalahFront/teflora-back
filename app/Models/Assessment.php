<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assessment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference', 'child_id', 'assessment_tool_id', 'assessment_age_group_id', 'assessor_id',
        'booking_id', 'required_assessment_id', 'assessment_date', 'chronological_age_months',
        'developmental_age_months', 'total_score', 'max_score', 'percentage', 'summary',
        'behavior_during_assessment', 'notes', 'status', 'started_at', 'submitted_at',
        'approved_by', 'approved_at', 'sent_to_parent_at', 'sent_to_parent_by', 'parent_viewed_at',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date:Y-m-d',
            'chronological_age_months' => 'integer',
            'developmental_age_months' => 'integer',
            'total_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'summary' => 'array',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'sent_to_parent_at' => 'datetime',
            'parent_viewed_at' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AssessmentTool::class, 'assessment_tool_id');
    }

    public function ageGroup(): BelongsTo
    {
        return $this->belongsTo(AssessmentAgeGroup::class, 'assessment_age_group_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assessor_id');
    }

    public function requiredAssessment(): BelongsTo
    {
        return $this->belongsTo(RequiredAssessment::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    public function domainScores(): HasMany
    {
        return $this->hasMany(AssessmentDomainScore::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(IepPlan::class);
    }
}
