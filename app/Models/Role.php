<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

class Role extends SpatieRole
{
    use LogsActivity;

    protected string $activityModule = 'roles';

    public const SUPER_ADMIN = 'super_admin';

    protected $fillable = ['name', 'guard_name', 'description', 'is_system'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /** What people see: custom roles show their name; the system role a translated label. */
    public function label(): string
    {
        return $this->name === self::SUPER_ADMIN ? __('messages.roles.super_admin_label') : $this->name;
    }

    /**
     * Spatie resolves the user model from the *default* guard, which becomes
     * "sanctum" (no provider) once auth:sanctum runs — withCount('users') then
     * fails. Our only role holders are App\Models\User, so name it directly.
     */
    public function users(): BelongsToMany
    {
        return $this->morphedByMany(
            User::class,
            'model',
            config('permission.table_names.model_has_roles'),
            app(PermissionRegistrar::class)->pivotRole,
            config('permission.column_names.model_morph_key'),
        );
    }
}
