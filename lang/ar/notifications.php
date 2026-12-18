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
    'appointment' => [
        'reason' => 'السبب: :reason',
        'booked' => ['subject' => 'تم تأكيد موعد الاستشارة', 'line' => 'تم حجز موعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.'],
        'rescheduled' => ['subject' => 'تم تغيير موعد الاستشارة', 'line' => 'أصبح موعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.'],
        'cancelled' => ['subject' => 'تم إلغاء موعد الاستشارة', 'line' => 'تم إلغاء موعد الاستشارة (:reference) لـ :child الذي كان يوم :date الساعة :time.', 'next' => 'يمكنك حجز موعد جديد من بوابة أولياء الأمور.'],
        'postponed' => ['subject' => 'تم تأجيل موعد الاستشارة', 'line' => 'تم تأجيل موعد الاستشارة (:reference) لـ :child الذي كان يوم :date الساعة :time.', 'next' => 'اختر موعدًا جديدًا من بوابة أولياء الأمور.'],
        'missed' => ['subject' => 'لم يتم حضور موعد الاستشارة', 'line' => 'لم يتم حضور موعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.', 'next' => 'يمكنك حجز موعد جديد من بوابة أولياء الأمور.'],
        'reminder' => ['subject' => 'تذكير بموعد الاستشارة', 'line' => 'نذكّرك بموعد الاستشارة (:reference) لـ :child يوم :date الساعة :time.'],
    ],
];
