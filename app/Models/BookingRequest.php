<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookingRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference', 'guardian_name', 'phone', 'email', 'city', 'child_name',
        'child_date_of_birth', 'child_gender', 'diagnosis', 'concerns', 'preferred_date',
        'preferred_time', 'source', 'status', 'handled_by', 'converted_child_id',
        'internal_notes', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'child_date_of_birth' => 'date:Y-m-d',
            'preferred_date' => 'date:Y-m-d',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function convertedChild(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'converted_child_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
