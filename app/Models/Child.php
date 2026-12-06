<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Child extends Model
{
    use HasTranslations, SoftDeletes;

    protected $fillable = [
        'file_no', 'first_name', 'last_name', 'date_of_birth', 'gender', 'birth_place',
        'nationality', 'national_id', 'photo', 'primary_diagnosis', 'secondary_diagnoses',
        'diagnosis_date', 'diagnosed_by', 'severity_level', 'blood_type', 'allergies',
        'medications', 'medical_conditions', 'dietary_restrictions', 'primary_language',
        'communication_method', 'behavior_notes', 'likes', 'dislikes', 'previous_services',
        'current_school', 'grade', 'needs_transport', 'photo_consent', 'status', 'joined_at',
        'left_at', 'leave_reason', 'created_by',
    ];

    public array $translatable = ['first_name', 'last_name'];

    protected function casts(): array
    {
        return [
            'secondary_diagnoses' => 'array',
            'date_of_birth' => 'date:Y-m-d',
            'diagnosis_date' => 'date:Y-m-d',
            'joined_at' => 'date:Y-m-d',
            'left_at' => 'date:Y-m-d',
            'needs_transport' => 'boolean',
            'photo_consent' => 'boolean',
        ];
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class)->withPivot([
            'relationship', 'is_primary', 'can_pickup', 'receives_notifications',
        ])->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
