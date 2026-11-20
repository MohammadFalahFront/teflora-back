<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Translatable\HasTranslations;

class Role extends SpatieRole
{
    use HasTranslations;

    public const SUPER_ADMIN = 'super_admin';

    protected $fillable = ['name', 'guard_name', 'display_name', 'description', 'is_system'];

    /** {"ar","en"} */
    public array $translatable = ['display_name'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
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
