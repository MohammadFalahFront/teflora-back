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
        'guardians' => ['أولياء الأمور', 'Guardians', ['index', 'show', 'create', 'update', 'delete']],
        'children' => ['الأطفال', 'Children', ['index', 'show', 'create', 'update', 'delete']],
        'consultation_requests' => ['طلبات الاستشارة', 'Consultation requests', ['index', 'show', 'review']],
        'consultations' => ['الاستشارات', 'Consultations', ['view_all']],
        'assessments' => ['تقييمات Milestone', 'Milestone assessments', ['view_all', 'create', 'update']],
        'reports' => ['التقارير', 'Reports', ['index', 'show', 'create', 'update', 'delete', 'finalize']],
        'appointments' => ['المواعيد', 'Appointments', ['index', 'show', 'update', 'payment']],
        'appointment_requests' => ['طلبات المواعيد الخاصة', 'Custom time requests', ['index', 'show', 'schedule']],
        'booking_settings' => ['إعدادات الحجز', 'Booking settings', ['update']],
        'working_hours' => ['أوقات الدوام', 'Working hours', ['index', 'show', 'update']],
        'recommendations' => ['بنك التوصيات', 'Recommendation bank', ['index', 'show', 'create', 'update', 'delete']],
        'milestone_bank' => ['بنك Milestone', 'Milestone bank', ['index', 'show', 'create', 'update', 'delete']],
        'visitor_requests' => ['طلبات التقييم', 'Visitor requests', ['index', 'show', 'update', 'delete']],
        'activity_log' => ['سجل النشاط', 'Activity log', ['index']],
        'support_messages' => ['رسائل الدعم', 'Support messages', ['index', 'show', 'reply', 'delete']],
    ];

    public const ACTIONS = [
        'index' => ['عرض القائمة', 'List'],
        'show' => ['عرض التفاصيل', 'View'],
        'create' => ['إضافة', 'Create'],
        'update' => ['تعديل', 'Update'],
        'delete' => ['حذف', 'Delete'],
        'review' => ['قبول أو رفض', 'Accept or reject'],
        'payment' => ['تسجيل الدفع', 'Record payment'],
        'schedule' => ['تحديد موعد', 'Schedule'],
        'view_all' => ['عرض كل', 'View all'],
        'finalize' => ['اعتماد وإلغاء الاعتماد', 'Approve / unlock'],
        'reply' => ['الرد', 'Reply'],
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
