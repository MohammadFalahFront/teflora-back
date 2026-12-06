<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class AssessmentGoal extends Model
{
    use HasTranslations;

    protected $fillable = ['assessment_tool_id', 'assessment_domain_id', 'assessment_age_group_id', 'code', 'title', 'question', 'sort_order', 'is_active'];

    public array $translatable = ['title', 'question'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AssessmentTool::class, 'assessment_tool_id');
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(AssessmentDomain::class, 'assessment_domain_id');
    }

    public function ageGroup(): BelongsTo
    {
        return $this->belongsTo(AssessmentAgeGroup::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }
}
