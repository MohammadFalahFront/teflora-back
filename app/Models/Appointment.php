<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\AppointmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A 30-minute consultation booked with one consultant. Times are stored in UTC. */
class Appointment extends Model
{
    use LogsActivity;

    protected string $activityModule = 'appointments';

    protected $fillable = [
        'reference', 'consultation_request_id', 'child_id', 'guardian_id', 'consultant_id', 'starts_at', 'ends_at',
        'status', 'fee', 'currency', 'payment_method', 'paid_at', 'paid_by', 'status_reason', 'status_changed_by',
        'status_changed_at', 'reschedule_count', 'reminder_sent_at', 'booked_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'paid_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'fee' => 'decimal:2',
        ];
    }

    /** Start time in the center's time zone. */
    public function localStart(): CarbonImmutable
    {
        return $this->starts_at->setTimezone(config('booking.timezone'));
    }

    public function localEnd(): CarbonImmutable
    {
        return $this->ends_at->setTimezone(config('booking.timezone'));
    }

    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }

    public function consultationRequest(): BelongsTo
    {
        return $this->belongsTo(ConsultationRequest::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class)->withTrashed();
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id')->withTrashed();
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consultant_id')->withTrashed();
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }
}
