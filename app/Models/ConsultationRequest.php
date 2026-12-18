<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\AppointmentStatus;
use App\Enums\ConsultationRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A parent's request for a consultation about one child, with what they noticed. */
class ConsultationRequest extends Model
{
    use LogsActivity;

    protected string $activityModule = 'consultation_requests';

    protected $fillable = [
        'reference', 'child_id', 'guardian_id', 'main_concern', 'noticed_since', 'previous_diagnosis',
        'expectations', 'status', 'review_note', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ConsultationRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class)->withTrashed();
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->latest('id');
    }

    /** The appointment still to happen, if any. */
    public function activeAppointment(): HasOne
    {
        return $this->hasOne(Appointment::class)->whereIn('status', AppointmentStatus::active())->latestOfMany();
    }

    /** A custom-time request still waiting for staff, if any. */
    public function pendingAppointmentRequest(): HasOne
    {
        return $this->hasOne(AppointmentRequest::class)->where('status', AppointmentRequest::PENDING)->latestOfMany();
    }
}
