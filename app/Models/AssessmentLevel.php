<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A level done in an assessment. */
class AssessmentLevel extends Model
{
    public $timestamps = false;

    protected $fillable = ['assessment_id', 'level_id', 'done_at', 'done_by'];

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(MilestoneLevel::class, 'level_id');
    }

    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
