<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class AssessmentItem extends Model
{
    use HasTranslations, SoftDeletes;

    protected $fillable = [
        'assessment_tool_id', 'assessment_domain_id', 'assessment_goal_id', 'assessment_age_group_id',
        'code', 'title', 'criteria', 'materials', 'test_method', 'age_from_months', 'age_to_months',
        'max_score', 'wording', 'sort_order', 'is_active',
    ];

    public array $translatable = ['title', 'criteria', 'materials'];

    protected function casts(): array
    {
        return [
            'age_from_months' => 'integer',
            'age_to_months' => 'integer',
            'max_score' => 'decimal:2',
            'wording' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AssessmentTool::class, 'assessment_tool_id');
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(AssessmentDomain::class, 'assessment_domain_id');
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(AssessmentGoal::class, 'assessment_goal_id');
    }

    public function ageGroup(): BelongsTo
    {
        return $this->belongsTo(AssessmentAgeGroup::class, 'assessment_age_group_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class, 'assessment_item_id');
    }
}
