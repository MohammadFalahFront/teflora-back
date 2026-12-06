<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class AssessmentAgeGroup extends Model
{
    use HasTranslations;

    protected $fillable = ['assessment_tool_id', 'code', 'name', 'from_months', 'to_months', 'sort_order', 'is_active'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['from_months' => 'integer', 'to_months' => 'integer', 'sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AssessmentTool::class, 'assessment_tool_id');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(AssessmentGoal::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }
}
