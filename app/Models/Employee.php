<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Employee extends Model
{
    use HasTranslations, SoftDeletes;

    protected $fillable = [
        'user_id', 'employee_no', 'full_name', 'title', 'department_id', 'position_id', 'shift_id',
        'specialization_id', 'direct_manager_id', 'is_therapist', 'is_consultant', 'work_types',
        'serves_age_from_months', 'serves_age_to_months', 'gender', 'date_of_birth', 'nationality',
        'national_id', 'marital_status', 'address', 'city', 'emergency_contact_name',
        'emergency_contact_phone', 'license_no', 'license_expires_at', 'qualification',
        'years_of_experience', 'hire_date', 'end_date', 'contract_type', 'basic_salary', 'iban',
        'annual_leave_balance', 'max_caseload', 'status', 'show_on_website', 'bio', 'notes',
    ];

    public array $translatable = ['full_name', 'title', 'bio'];

    protected function casts(): array
    {
        return [
            'work_types' => 'array',
            'is_therapist' => 'boolean',
            'is_consultant' => 'boolean',
            'show_on_website' => 'boolean',
            'serves_age_from_months' => 'integer',
            'serves_age_to_months' => 'integer',
            'years_of_experience' => 'integer',
            'annual_leave_balance' => 'decimal:1',
            'basic_salary' => 'decimal:2',
            'date_of_birth' => 'date:Y-m-d',
            'hire_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'license_expires_at' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'direct_manager_id');
    }

    public function specializations(): BelongsToMany
    {
        return $this->belongsToMany(Specialization::class);
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class);
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class);
    }

    public function availabilitySlots(): HasMany
    {
        return $this->hasMany(AvailabilitySlot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
