<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consultation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_id', 'child_id', 'consultant_id', 'consultation_date', 'health_notes',
        'findings', 'summary', 'consultant_recommendations', 'status', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['consultation_date' => 'date:Y-m-d', 'findings' => 'array', 'completed_at' => 'datetime'];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'consultant_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function requiredAssessments(): HasMany
    {
        return $this->hasMany(RequiredAssessment::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }
}
