<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\UserStatus;
use App\Enums\UserType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasLocalePreference
{
    use LogsActivity;

    protected string $activityModule = 'users';

    protected array $activityHidden = ['signature_path', 'avatar'];

    /** A parent's account is logged under «أولياء الأمور». */
    public function activityModule(): string
    {
        return $this->type === UserType::Parent ? 'guardians' : 'users';
    }

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /** Roles and permissions are checked on the web guard (Sanctum authenticates through it). */
    protected string $guard_name = 'web';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'type',
        'specialization_id',
        'is_consultant',
        'is_specialist',
        'avatar',
        'signature_path',
        'locale',
        'status',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'type' => UserType::class,
            'is_consultant' => 'boolean',
            'is_specialist' => 'boolean',
            'status' => UserStatus::class,
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** The staff member's specialization (employees only). */
    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    /** A parent account's children (it is their guardian). */
    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'guardian_id');
    }

    public function isParent(): bool
    {
        return $this->type === UserType::Parent;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    /** Emails and notifications go out in the user's own language. */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('app.locale');
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->orderBy('weekday')->orderBy('start_time');
    }

    public function daysOff(): HasMany
    {
        return $this->hasMany(DayOff::class)->orderBy('date');
    }
}
