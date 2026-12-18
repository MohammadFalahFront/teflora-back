<?php

namespace App\Services;

use App\Support\ActivityLogger;
use App\Exceptions\RoleException;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Roles and the permissions they carry.
 * Rules: system roles (super_admin) are fixed; a role with users cannot be
 * deleted; a non-super-admin cannot grant permissions they do not hold.
 *
 * @extends BaseService<Role>
 */
class RoleService extends BaseService
{
    protected string $model = Role::class;

    protected array $withCount = ['users', 'permissions'];

    protected array $searchable = ['name', 'description'];

    /** Roles a staff form can offer (super_admin only to a super admin). */
    public function options(User $actor): Collection
    {
        return Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('name', '!=', Role::SUPER_ADMIN))
            ->orderBy('id')
            ->get();
    }

    /** @param  Role  $role */
    public function show(Model $role): Role
    {
        return $role->load('permissions')->loadCount($this->withCount);
    }

    public function createRole(array $data, User $actor): Role
    {
        $permissions = $data['permissions'] ?? [];
        $this->guardOwned($permissions, $actor);

        return DB::transaction(function () use ($data, $permissions) {
            $role = Role::create([...Arr::except($data, ['permissions']), 'guard_name' => 'web', 'is_system' => false]);
            $role->syncPermissions($permissions);
            ActivityLogger::attach($role, ['permissions' => [[], $this->sorted($permissions)]]);

            return $this->show($role->refresh());
        });
    }

    public function updateRole(Role $role, array $data, User $actor): Role
    {
        if ($role->is_system) {
            throw RoleException::systemRole();
        }

        $permissions = $data['permissions'] ?? null;
        if ($permissions !== null) {
            $this->guardOwned($permissions, $actor);

            // Keep what the role already holds that this editor cannot see/grant.
            $permissions = array_values(array_unique([
                ...$permissions,
                ...$role->permissions->pluck('name')->reject(fn ($p) => $this->owns($actor, $p))->all(),
            ]));
        }

        return DB::transaction(function () use ($role, $data, $permissions) {
            $attributes = Arr::except($data, ['permissions']);
            if ($attributes !== []) {
                $role->update($attributes);
            }
            if ($permissions !== null) {
                $before = $role->permissions->pluck('name')->sort()->values()->all();
                $role->syncPermissions($permissions);
                ActivityLogger::attach($role, ['permissions' => [$before, $this->sorted($permissions)]]);
            }

            return $this->show($role->refresh());
        });
    }

    private function sorted(array $names): array
    {
        return collect($names)->map(fn ($p) => is_string($p) ? $p : $p->name)->unique()->sort()->values()->all();
    }

    public function deleteRole(Role $role): void
    {
        if ($role->is_system) {
            throw RoleException::systemRole();
        }

        $users = $role->users()->count();
        if ($users > 0) {
            throw RoleException::inUse($users);
        }

        DB::transaction(function () use ($role) {
            $role->syncPermissions([]);
            $role->delete();
        });
    }

    /**
     * Every permission, grouped by module for the role form.
     *
     * @return list<array{group: string, label: string, permissions: list<array{name: string, label: string}>}>
     */
    public function permissionGroups(): array
    {
        $permissions = Permission::orderBy('id')->get()->groupBy('group');
        $locale = app()->getLocale();

        return collect(PermissionRegistry::MODULES)
            ->keys()
            ->filter(fn ($group) => $permissions->has($group))
            ->map(fn ($group) => [
                'group' => $group,
                'label' => PermissionRegistry::label($group)[$locale] ?? $group,
                'permissions' => $permissions[$group]->map(fn (Permission $p) => [
                    'name' => $p->name,
                    'label' => $p->getTranslation('display_name', $locale),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /** @param  list<string>  $permissions */
    private function guardOwned(array $permissions, User $actor): void
    {
        $missing = array_values(array_filter($permissions, fn ($p) => ! $this->owns($actor, $p)));

        if ($missing !== []) {
            throw RoleException::permissionsNotOwned($missing);
        }
    }

    private function owns(User $actor, string $permission): bool
    {
        return $actor->isSuperAdmin() || $actor->hasPermissionTo($permission);
    }
}
