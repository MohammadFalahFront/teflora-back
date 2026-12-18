<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** What happened in a consultation: the consultant's result and whether the child needs a Milestone assessment. */
class Consultation extends Model
{
    use LogsActivity;

    protected string $activityModule = 'consultations';

    public function activityLabel(): string
    {
        return $this->appointment?->reference ?? '#'.$this->id;
    }

    protected $fillable = [
        'appointment_id', 'child_id', 'consultant_id', 'health', 'consultant_recommendations', 'home_recommendations',
        'notes', 'needs_assessment', 'assessment_note', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'home_recommendations' => 'array',
            'needs_assessment' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    /** At least one of the four parts has text. */
    public function hasResult(): bool
    {
        return filled($this->health) || filled($this->consultant_recommendations) || filled($this->notes)
            || collect($this->home_recommendations ?? [])->filter(fn ($line) => filled($line))->isNotEmpty();
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class)->withTrashed();
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consultant_id')->withTrashed();
    }
}
