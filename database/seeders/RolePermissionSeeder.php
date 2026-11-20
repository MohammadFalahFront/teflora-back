<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every permission listed in PermissionRegistry and the super_admin role.
 * Safe to re-run after adding a module.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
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

        // Super admin holds everything; other roles are built from the dashboard.
        Role::updateOrCreate(
            ['name' => Role::SUPER_ADMIN, 'guard_name' => 'web'],
            ['display_name' => ['ar' => 'مدير النظام', 'en' => 'Super admin'], 'is_system' => true],
        )->syncPermissions(PermissionRegistry::names());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
