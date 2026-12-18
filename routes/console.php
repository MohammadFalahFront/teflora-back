<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Appointment reminders (needs the server's cron: * * * * * php artisan schedule:run)
Illuminate\Support\Facades\Schedule::command('appointments:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
