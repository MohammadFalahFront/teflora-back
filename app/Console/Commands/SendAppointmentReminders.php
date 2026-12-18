<?php

namespace App\Console\Commands;

use App\Services\AppointmentService;
use App\Services\AssessmentService;
use Illuminate\Console\Command;

/** Runs every 15 minutes from the scheduler: reminds parents 24 hours before a consultation or an assessment. */
class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Email and notify parents about appointments within the reminder window';

    public function handle(AppointmentService $service, AssessmentService $assessments): int
    {
        $this->info('Reminders sent: '.($service->sendReminders() + $assessments->sendReminders()));

        return self::SUCCESS;
    }
}
