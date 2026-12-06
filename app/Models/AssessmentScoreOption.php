<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class AssessmentScoreOption extends Model
{
    use HasTranslations;

    protected $fillable = ['assessment_tool_id', 'symbol', 'label', 'value', 'outcome', 'color', 'sort_order'];

    public array $translatable = ['label'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'sort_order' => 'integer'];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AssessmentTool::class, 'assessment_tool_id');
    }
}
