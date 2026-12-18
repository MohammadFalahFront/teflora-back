<?php

/** Booking rules. Times are stored in UTC; working hours and slots are in the center's own time zone. */
return [
    'timezone' => env('CENTER_TIMEZONE', 'Asia/Amman'),
    'slot_minutes' => 30,          // one consultation
    'horizon_days' => 30,          // how far ahead a parent can book
    'min_notice_hours' => 2,       // no booking closer than this
    'parent_change_hours' => 24,   // a parent may cancel or move up to this long before
    'reminder_hours' => 24,        // reminder this long before
    'start_early_minutes' => 30,   // the consultant / specialist may open it this long before its time
    'assessment_minutes' => 60,    // one Milestone assessment appointment
    // The colors an assessment can be drawn in (as Sawa); continuing the last assessment may not reuse its color.
    'assessment_colors' => ['00B8D9', '36B37E', 'FFAB00', 'FF5630', '6554C0'],
];
