<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RequiredAssessment extends Model
{
    protected $fillable = [
        'consultation_id', 'child_id', 'assessment_tool_id', 'assessment_age_group_id', 'assigned_to',
        'requested_by', 'reason', 'due_date', 'priority', 'status', 'assigned_at', 'booking_id', 'notes',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date:Y-m-d', 'assigned_at' => 'datetime'];
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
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

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(Assessment::class);
    }
}
