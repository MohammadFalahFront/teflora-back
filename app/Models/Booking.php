<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference', 'child_id', 'guardian_id', 'type', 'service_id', 'assessment_tool_id',
        'employee_id', 'room_id', 'booking_request_id', 'availability_slot_id', 'parent_booking_id',
        'requester_name', 'requester_phone', 'requester_relationship', 'additional_phone',
        'additional_phone_owner', 'additional_phone_relationship', 'concern_type', 'concern_notes',
        'parent_concerns', 'parent_priorities', 'uses_aids', 'aids', 'aids_notes',
        'referring_doctor', 'previous_evaluations', 'starts_at', 'ends_at', 'location_type',
        'meeting_url', 'acceptance', 'status', 'created_via', 'created_by', 'parent_notes',
        'internal_notes', 'price', 'payment_status', 'checked_in_at', 'cancelled_at',
        'cancelled_by', 'cancellation_reason', 'rescheduled_from_id', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'uses_aids' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'price' => 'decimal:2',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function bookingRequest(): BelongsTo
    {
        return $this->belongsTo(BookingRequest::class);
    }

    public function availabilitySlot(): BelongsTo
    {
        return $this->belongsTo(AvailabilitySlot::class);
    }

    public function parentBooking(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_booking_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
