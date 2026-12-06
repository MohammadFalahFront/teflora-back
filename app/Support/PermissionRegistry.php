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
        'departments' => ['الأقسام', 'Departments', ['index', 'show', 'create', 'update', 'delete']],
        'positions' => ['المناصب', 'Positions', ['index', 'show', 'create', 'update', 'delete']],
        'shifts' => ['الدوامات', 'Shifts', ['index', 'show', 'create', 'update', 'delete']],
        'employees' => ['الموظفون', 'Employees', ['index', 'show', 'create', 'update', 'delete']],
        'guardians' => ['أولياء الأمور', 'Guardians', ['index', 'show', 'create', 'update', 'delete']],
        'children' => ['الأطفال', 'Children', ['index', 'show', 'create', 'update', 'delete']],
        'booking_requests' => ['طلبات الحجز', 'Booking requests', ['index', 'show', 'update', 'delete']],
        'working_hours' => ['ساعات العمل', 'Working hours', ['index', 'show', 'create', 'update', 'delete']],
        'holidays' => ['العطل', 'Holidays', ['index', 'show', 'create', 'update', 'delete']],
        'rooms' => ['الغرف', 'Rooms', ['index', 'show', 'create', 'update', 'delete']],
        'programs' => ['البرامج', 'Programs', ['index', 'show', 'create', 'update', 'delete']],
        'services' => ['الخدمات', 'Services', ['index', 'show', 'create', 'update', 'delete']],
        'availability_slots' => ['فترات الحجز', 'Availability slots', ['index', 'show', 'create', 'update', 'delete']],
        'bookings' => ['الحجوزات', 'Bookings', ['index', 'show', 'create', 'update', 'delete']],
        'assessment_tools' => ['أدوات التقييم', 'Assessment tools', ['index', 'show', 'create', 'update', 'delete']],
        'assessment_age_groups' => ['الفئات العمرية للتقييم', 'Assessment age groups', ['index', 'show', 'create', 'update', 'delete']],
        'assessment_domains' => ['مجالات التقييم', 'Assessment domains', ['index', 'show', 'create', 'update', 'delete']],
        'assessment_goals' => ['أهداف التقييم', 'Assessment goals', ['index', 'show', 'create', 'update', 'delete']],
        'assessment_items' => ['بنود التقييم', 'Assessment items', ['index', 'show', 'create', 'update', 'delete']],
        'assessment_score_options' => ['درجات التقييم', 'Assessment score options', ['index', 'show', 'create', 'update', 'delete']],
        'consultations' => ['الاستشارات', 'Consultations', ['index', 'show', 'create', 'update', 'delete']],
        'required_assessments' => ['التقييمات المطلوبة', 'Required assessments', ['index', 'show', 'create', 'update', 'delete']],
        'assessments' => ['التقييمات', 'Assessments', ['index', 'show', 'create', 'update', 'delete', 'submit', 'approve', 'publish']],
        'recommendations' => ['التوصيات', 'Recommendations', ['index', 'show', 'create', 'update', 'delete', 'submit', 'approve', 'publish']],
        'reports' => ['التقارير', 'Reports', ['index', 'show', 'create', 'update', 'delete', 'submit', 'approve', 'publish']],
        'iep_plans' => ['الخطط الفردية', 'Individual plans', ['index', 'show', 'create', 'update', 'delete', 'submit', 'approve', 'publish']],
        'iep_goals' => ['أهداف الخطط الفردية', 'IEP goals', ['index', 'show', 'create', 'update', 'delete']],
    ];

    public const ACTIONS = [
        'index' => ['عرض القائمة', 'List'],
        'show' => ['عرض التفاصيل', 'View'],
        'create' => ['إضافة', 'Create'],
        'update' => ['تعديل', 'Update'],
        'delete' => ['حذف', 'Delete'],
        'submit' => ['إرسال للاعتماد', 'Submit for approval'],
        'approve' => ['اعتماد', 'Approve'],
        'publish' => ['نشر', 'Publish'],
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
