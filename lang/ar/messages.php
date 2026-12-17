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
        'roles_not_allowed' => 'حسابات أولياء الأمور لا تأخذ أدوار لوحة التحكم',
    ],
    'roles' => [
        'system_role' => 'هذا دور أساسي في النظام ولا يمكن تعديله أو حذفه',
        'in_use' => 'هذا الدور ما زال مرتبطًا بمستخدمين. انقلهم إلى دور آخر أولًا',
        'permissions_not_owned' => 'لا يمكنك منح صلاحيات لا تملكها',
    ],
    'organization' => [
        'in_use' => 'لا يمكن حذف :resource لارتباطه بموظفين أو عناصر أخرى',
        'role_not_grantable' => 'لا يمكنك إسناد هذا الدور إلى الموظف',
        'position_cycle' => 'لا يمكن جعل المنصب تابعًا لنفسه أو لأحد أبنائه',
    ],
    'families' => [
        'guardian_unavailable' => 'ولي الأمر المحدد غير متاح',
        'primary_guardian_required' => 'يجب تحديد ولي أمر أساسي واحد على الأقل',
        'child_required_for_conversion' => 'اختر ملف الطفل قبل تحويل الطلب',
        'child_unavailable' => 'ملف الطفل المحدد غير متاح',
    ],
    'scheduling' => [
        'hours_scope' => 'يجب ربط ساعات العمل بموظف أو دوام، وليس بكليهما',
        'in_use' => 'لا يمكن حذف :resource لارتباطه بسجلات أخرى',
        'slot_unavailable' => 'الفترة المحددة غير متاحة',
        'slot_capacity' => 'وصلت الفترة المحددة إلى سعتها القصوى',
        'booking_conflict' => 'يتعارض هذا الحجز مع موعد آخر',
        'holiday' => 'يقع الوقت المحدد ضمن عطلة',
        'invalid_working_hours' => 'يقع الوقت المحدد خارج ساعات العمل',
    ],
];
