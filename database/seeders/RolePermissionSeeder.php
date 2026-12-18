<?php

namespace Database\Seeders;

use App\Support\ActivityLogger;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every permission listed in PermissionRegistry and the super_admin role.
 * Safe to re-run after adding or removing a module.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Setting up permissions is not an act of anyone's: it stays out of the activity log.
        ActivityLogger::quietly(fn () => $this->seed());
    }

    private function seed(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionRegistry::MODULES as $resource => [, , $actions]) {
            foreach ($actions as $action) {
                Permission::updateOrCreate(
                    ['name' => "{$resource}.{$action}", 'guard_name' => 'web'],
                    ['group' => $resource, 'display_name' => PermissionRegistry::permissionLabel($resource, $action)],
                );
            }
        }

        // Permissions of modules that left the registry are removed (and so leave every role).
        Permission::where('guard_name', 'web')->whereNotIn('name', PermissionRegistry::names())->delete();

        // Super admin holds everything; other roles are built from the dashboard.
        Role::updateOrCreate(
            ['name' => Role::SUPER_ADMIN, 'guard_name' => 'web'],
            ['is_system' => true],
        )->syncPermissions(PermissionRegistry::names());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
