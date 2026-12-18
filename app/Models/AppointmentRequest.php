<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A parent found no suitable slot and asked for a time; staff assign a consultant and time. */
class AppointmentRequest extends Model
{
    use LogsActivity;

    protected string $activityModule = 'appointment_requests';

    public const PENDING = 'pending';

    public const SCHEDULED = 'scheduled';

    public const CLOSED = 'closed'; // the parent booked a slot themselves

    protected $fillable = [
        'reference', 'consultation_request_id', 'child_id', 'guardian_id', 'preferred_times', 'status',
        'appointment_id', 'handled_by', 'handled_at',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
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

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
