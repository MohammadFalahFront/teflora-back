<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Recommendation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'child_id', 'consultation_id', 'assessment_id', 'author_id', 'service_id', 'program_id',
        'category', 'title', 'body', 'sessions_per_week', 'priority', 'status', 'visible_to_parent',
        'parent_acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'sessions_per_week' => 'integer',
            'visible_to_parent' => 'boolean',
            'parent_acknowledged_at' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'author_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
