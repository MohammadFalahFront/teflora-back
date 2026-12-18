<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the parent their child's report is ready (or was approved again after changes), by email and in the portal.
 * kind: ready | updated
 */
class ReportNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Report $report, private readonly string $kind) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = ['child' => $this->report->child?->fullName(), 'reference' => $this->report->reference];

        return (new MailMessage)
            ->subject(__("notifications.report.{$this->kind}.subject"))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name]))
            ->line(__("notifications.report.{$this->kind}.line", $r))
            ->line(__('notifications.report.next'))
            ->salutation(__('notifications.salutation'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'report_'.$this->kind,
            'report_id' => $this->report->id,
            'reference' => $this->report->reference,
            'child_id' => $this->report->child_id,
            'child_name' => $this->report->child?->fullName(),
        ];
    }
}
