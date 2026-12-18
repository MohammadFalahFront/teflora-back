<?php

return [
    // generic
    'success' => 'تمت العملية بنجاح',
    'created' => 'تمت الإضافة بنجاح',
    'updated' => 'تم التعديل بنجاح',
    'deleted' => 'تم الحذف بنجاح',
    'error' => 'حدث خطأ',

    // errors
    'validation_failed' => 'البيانات المدخلة غير صحيحة',
    'unauthenticated' => 'يجب تسجيل الدخول أولًا',
    'forbidden' => 'ليس لديك صلاحية لتنفيذ هذا الإجراء',
    'not_found' => 'العنصر المطلوب غير موجود',
    'method_not_allowed' => 'طريقة الطلب غير مسموحة',
    'too_many_requests' => 'طلبات كثيرة، حاول بعد قليل',
    'server_error' => 'حدث خطأ في الخادم، حاول لاحقًا',

    // ---- module messages: one array per module, keyed by reason ----
    'auth' => [
        'registered' => 'تم إنشاء الحساب بنجاح',
        'logged_in' => 'تم تسجيل الدخول بنجاح',
        'logged_out' => 'تم تسجيل الخروج بنجاح',
        'invalid_credentials' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة',
        'too_many_attempts' => 'محاولات دخول كثيرة. حاول بعد :seconds ثانية',
        'account_inactive' => 'حسابك غير مفعّل',
    ],
    'users' => [
        'cannot_delete_self' => 'لا يمكنك حذف حسابك',
        'cannot_deactivate_self' => 'لا يمكنك إيقاف حسابك',
        'super_admin_only' => 'هذا الإجراء لمدير النظام فقط',
        'roles_not_allowed' => 'حسابات أولياء الأمور لا تأخذ أدوارًا ولا تخصصًا',
    ],
    'roles' => [
        'super_admin_label' => 'مدير النظام',
        'system_role' => 'هذا دور أساسي في النظام ولا يمكن تعديله أو حذفه',
        'in_use' => 'هذا الدور ما زال مرتبطًا بمستخدمين. انقلهم إلى دور آخر أولًا',
        'permissions_not_owned' => 'لا يمكنك منح صلاحيات لا تملكها',
    ],
    'families' => [
        'guardian_has_children' => 'لولي الأمر أطفال مسجلون. انقل الأطفال أو احذفهم أولًا',
        'attachments_limit' => 'الحد الأقصى لمرفقات الطفل :max مرفقات',
    ],
    'visitor_requests' => [
        'received' => 'شكرًا لك! وصلنا طلبك وسنتواصل معك قريبًا',
    ],
    'milestone' => [
        'domain_in_use' => 'هذا المجال ما زال يحتوي أهدافًا. انقلها أو احذفها أولًا',
    ],
    'schedule' => [
        'not_consultant' => 'هذا الموظف غير مسموح له بإجراء الاستشارات',
        'overlap' => 'فترتان في اليوم نفسه متداخلتان',
        'day_off_exists' => 'هذا التاريخ مسجل إجازة بالفعل',
        'end_after_start' => 'يجب أن يكون وقت النهاية بعد وقت البداية',
    ],
    'consultations' => [
        'open_request_exists' => 'لهذا الطفل طلب استشارة مفتوح بالفعل',
        'already_reviewed' => 'تم الرد على هذا الطلب مسبقًا',
    ],
    'booking' => [
        'not_bookable' => 'هذا الطلب ليس بانتظار حجز موعد',
        'slot_unavailable' => 'هذا الوقت لم يعد متاحًا، اختر وقتًا آخر',
        'too_late' => 'يمكن تغيير الموعد أو إلغاؤه قبل :hours ساعة على الأقل',
        'wrong_status' => 'هذا الإجراء لا يناسب حالة الموعد الحالية',
        'not_started' => 'لا يمكن تسجيل عدم الحضور قبل وقت الموعد',
        'past_time' => 'يجب أن يكون الوقت في المستقبل',
        'custom_request_exists' => 'لديك طلب وقت خاص بانتظار رد المركز',
        'custom_request_handled' => 'تمت معالجة هذا الطلب مسبقًا',
    ],
];
