<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class AssessmentDomain extends Model
{
    use HasTranslations;

    protected $fillable = ['assessment_tool_id', 'parent_id', 'code', 'symbol', 'name', 'description', 'color', 'sort_order', 'is_active'];

    public array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AssessmentTool::class, 'assessment_tool_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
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
