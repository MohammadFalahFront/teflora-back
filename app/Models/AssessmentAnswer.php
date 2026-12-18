<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One milestone's mark in an assessment, with the colors of its chart box. */
class AssessmentAnswer extends Model
{
    protected $fillable = ['assessment_id', 'item_id', 'score', 'total', 'lower_color', 'upper_color', 'carried'];

    protected function casts(): array
    {
        return ['score' => 'float', 'total' => 'float', 'carried' => 'boolean'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(MilestoneItem::class, 'item_id');
    }
}
