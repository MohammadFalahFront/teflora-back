<?php

return [
    'greeting' => 'مرحبًا :name،',
    'salutation' => 'مع تحيات فريق تيفلورا',
    'consultation_request' => [
        'note' => 'ملاحظة الفريق: :note',
        'accepted' => [
            'subject' => 'تم قبول طلب الاستشارة',
            'line' => 'تم قبول طلب الاستشارة (:reference) الخاص بـ :child.',
            'next' => 'ادخل إلى بوابة أولياء الأمور لاختيار موعد الاستشارة.',
        ],
        'rejected' => [
            'subject' => 'بخصوص طلب الاستشارة',
            'line' => 'نعتذر، لم يتم قبول طلب الاستشارة (:reference) الخاص بـ :child. يمكنك تقديم طلب جديد في أي وقت.',
        ],
    ],
    'consultation' => [
        'completed' => [
            'subject' => 'نتيجة الاستشارة جاهزة',
            'line' => 'انتهت استشارة :child (:reference)، ونتيجتها وتوصيات المستشار متاحة الآن.',
            'next' => 'ادخل إلى بوابة أولياء الأمور لقراءة النتيجة.',
            'assessment' => 'أوصى المستشار بإجراء تقييم Milestone للطفل، وسنتواصل معك لتحديد موعده.',
        ],
    ],
    'assessment' => [
        'booked' => ['subject' => 'موعد تقييم Milestone', 'line' => 'تم تحديد موعد تقييم Milestone (:reference) لـ :child يوم :date الساعة :time.'],
        'rescheduled' => ['subject' => 'تغيّر موعد التقييم', 'line' => 'أصبح موعد تقييم :child (:reference) يوم :date الساعة :time.'],
        'cancelled' => ['subject' => 'تم إلغاء موعد التقييم', 'line' => 'تم إلغاء موعد تقييم :child (:reference) الذي كان يوم :date الساعة :time.'],
        'postponed' => ['subject' => 'تم تأجيل موعد التقييم', 'line' => 'تم تأجيل موعد تقييم :child (:reference) الذي كان يوم :date الساعة :time.', 'next' => 'سنتواصل معك لتحديد الموعد الجديد.'],
        'missed' => ['subject' => 'لم يتم حضور موعد التقييم', 'line' => 'لم يتم حضور موعد تقييم :child (:reference) يوم :date الساعة :time.', 'next' => 'سنتواصل معك لتحديد موعد جديد.'],
        'reminder' => ['subject' => 'تذكير بموعد التقييم', 'line' => 'نذكّرك بموعد تقييم Milestone لـ :child (:reference) يوم :date الساعة :time.'],
        'result_completed' => ['subject' => 'نتيجة تقييم Milestone جاهزة', 'line' => 'انتهى تقييم :child (:reference) بكل مستوياته.', 'next' => 'ادخل إلى بوابة أولياء الأمور لرؤية النتيجة والرسم البياني ونقاط القوة والاحتياج.'],
        'result_finished' => ['subject' => 'نتيجة تقييم Milestone جاهزة', 'line' => 'انتهى تقييم :child (:reference).', 'next' => 'ادخل إلى بوابة أولياء الأمور لرؤية النتيجة والرسم البياني ونقاط القوة والاحتياج.'],
        'result_incomplete' => ['subject' => 'نتيجة جزئية لتقييم Milestone', 'line' => 'أُنجز جزء من مستويات تقييم :child (:reference)، وسيُستكمل الباقي لاحقًا.', 'next' => 'يمكنك رؤية نتيجة المستويات المنجزة في بوابة أولياء الأمور.'],
    ],
    'appointment' => [
        'reason' => 'السبب: :reason',
        'booked' => ['subject' => 'تم تأكيد موعد الاستشارة', 'line' => 'تم حجز موعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.'],
        'rescheduled' => ['subject' => 'تم تغيير موعد الاستشارة', 'line' => 'أصبح موعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.'],
        'cancelled' => ['subject' => 'تم إلغاء موعد الاستشارة', 'line' => 'تم إلغاء موعد الاستشارة (:reference) لـ :child الذي كان يوم :date الساعة :time.', 'next' => 'يمكنك حجز موعد جديد من بوابة أولياء الأمور.'],
        'postponed' => ['subject' => 'تم تأجيل موعد الاستشارة', 'line' => 'تم تأجيل موعد الاستشارة (:reference) لـ :child الذي كان يوم :date الساعة :time.', 'next' => 'اختر موعدًا جديدًا من بوابة أولياء الأمور.'],
        'missed' => ['subject' => 'لم يتم حضور موعد الاستشارة', 'line' => 'لم يتم حضور موعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.', 'next' => 'يمكنك حجز موعد جديد من بوابة أولياء الأمور.'],
        'reminder' => ['subject' => 'تذكير بموعد الاستشارة', 'line' => 'نذكّرك بموعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.'],
    ],

    'report' => [
        'ready' => ['subject' => 'تقرير الحالة جاهز', 'line' => 'تقرير حالة :child (:reference) جاهز.'],
        'updated' => ['subject' => 'تم تحديث تقرير الحالة', 'line' => 'تم تحديث تقرير حالة :child (:reference) واعتماده من جديد.'],
        'next' => 'يمكنك قراءته وحفظه بصيغة PDF من بوابة أولياء الأمور.',
    ],
    'support_message' => [
        'replied' => [
            'subject' => 'رد على رسالتك (:reference)',
            'line' => 'ردّ فريق تيفلورا على رسالتك «:subject» (:reference):',
            'next' => 'يمكنك قراءة الرد في بوابة أولياء الأمور.',
        ],
    ],
];
