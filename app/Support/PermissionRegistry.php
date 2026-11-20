<?php

namespace App\Support;

/**
 * The single list of permissions, "{resource}.{action}".
 * Read by RolePermissionSeeder (to create them) and by GET /api/admin/permissions
 * (to show them grouped in the role form). Add a module here when you add its routes.
 */
class PermissionRegistry
{
    /** resource => [label ar, label en, actions] */
    public const MODULES = [
        'users' => ['المستخدمون', 'Users', ['index', 'show', 'create', 'update', 'delete']],
        'roles' => ['الأدوار', 'Roles', ['index', 'show', 'create', 'update', 'delete']],
        'permissions' => ['الصلاحيات', 'Permissions', ['index']],
        'specializations' => ['التخصصات', 'Specializations', ['index', 'show', 'create', 'update', 'delete']],
    ];

    public const ACTIONS = [
        'index' => ['عرض القائمة', 'List'],
        'show' => ['عرض التفاصيل', 'View'],
        'create' => ['إضافة', 'Create'],
        'update' => ['تعديل', 'Update'],
        'delete' => ['حذف', 'Delete'],
    ];

    /** @return list<string> */
    public static function names(): array
    {
        $names = [];
        foreach (self::MODULES as $resource => [, , $actions]) {
            foreach ($actions as $action) {
                $names[] = "{$resource}.{$action}";
            }
        }

        return $names;
    }

    /** @return array{ar: string, en: string} */
    public static function label(string $resource): array
    {
        [$ar, $en] = self::MODULES[$resource] ?? [$resource, $resource];

        return ['ar' => $ar, 'en' => $en];
    }

    /** @return array{ar: string, en: string} */
    public static function permissionLabel(string $resource, string $action): array
    {
        $module = self::label($resource);
        [$ar, $en] = self::ACTIONS[$action] ?? [$action, $action];

        return ['ar' => "{$ar} {$module['ar']}", 'en' => "{$en} {$module['en']}"];
    }
}
