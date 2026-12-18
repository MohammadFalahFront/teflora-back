<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\Gender;
use Database\Factories\ChildFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A child of the center. Exactly one guardian (a parent account). */
class Child extends Model
{
    use LogsActivity;

    protected string $activityModule = 'children';

    public function activityLabel(): string
    {
        return $this->fullName();
    }

    /** @use HasFactory<ChildFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'file_no', 'guardian_id', 'first_name', 'date_of_birth',
        'gender', 'birth_place', 'national_id', 'nationality', 'address', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'gender' => Gender::class,
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ChildAttachment::class)->latest('id');
    }

    /** First name followed by the guardian's name (the father's name and the family name). */
    public function consultationRequests(): HasMany
    {
        return $this->hasMany(ConsultationRequest::class)->latest('id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->latest('starts_at');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class)->latest('starts_at');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class)->latest('id');
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.($this->guardian?->name ?? ''));
    }

    /** @param  Builder<Child>  $query */
    public function scopeOfGuardian(Builder $query, User $guardian): void
    {
        $query->where('guardian_id', $guardian->id);
    }
}
