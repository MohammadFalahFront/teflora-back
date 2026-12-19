<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\AssessmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A Milestone assessment booked with a specialist. Times are stored in UTC. */
class Assessment extends Model
{
    use LogsActivity;

    protected string $activityModule = 'assessments';

    protected $fillable = [
        'reference', 'child_id', 'guardian_id', 'consultation_id', 'specialist_id', 'starts_at', 'ends_at', 'status',
        'mode', 'based_on_id', 'color', 'status_reason', 'status_changed_by', 'status_changed_at', 'reschedule_count',
        'reminder_sent_at', 'booked_by', 'started_at', 'closed_at', 'fee', 'currency', 'payment_method', 'paid_at', 'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssessmentStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'status_changed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'started_at' => 'datetime',
            'closed_at' => 'datetime',
            'paid_at' => 'datetime',
            'fee' => 'decimal:2',
        ];
    }

    public function localStart(): CarbonImmutable
    {
        return $this->starts_at->setTimezone(config('booking.timezone'));
    }

    public function localEnd(): CarbonImmutable
    {
        return $this->ends_at->setTimezone(config('booking.timezone'));
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class)->withTrashed();
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id')->withTrashed();
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'specialist_id')->withTrashed();
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function basedOn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'based_on_id');
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    /** The levels done so far. */
    public function levels(): HasMany
    {
        return $this->hasMany(AssessmentLevel::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AssessmentAnswer::class);
    }
}
