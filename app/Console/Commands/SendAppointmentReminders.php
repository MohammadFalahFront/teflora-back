<?php

namespace App\Console\Commands;

use App\Services\AppointmentService;
use Illuminate\Console\Command;

/** Runs every 15 minutes from the scheduler: reminds parents 24 hours before. */
class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Email and notify parents about appointments within the reminder window';

    public function handle(AppointmentService $service): int
    {
        $this->info('Reminders sent: '.$service->sendReminders());

        return self::SUCCESS;
    }
}
