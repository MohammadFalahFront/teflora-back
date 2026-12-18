<?php

namespace App\Notifications;

use App\Models\Assessment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the parent about their child's Milestone assessment, by email and in the portal.
 * kind: booked | rescheduled | cancelled | postponed | missed | reminder | result
 */
class AssessmentNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Assessment $assessment, private readonly string $kind) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $start = $this->assessment->localStart()->locale($notifiable->preferredLocale());
        $r = [
            'child' => $this->assessment->child?->fullName(),
            'reference' => $this->assessment->reference,
            'date' => $start->translatedFormat('l j F Y'),
            'time' => $start->format('H:i'),
            'reason' => $this->assessment->status_reason,
        ];
        $key = $this->kind === 'result' ? 'result_'.$this->assessment->status->value : $this->kind;
        $mail = (new MailMessage)
            ->subject(__("notifications.assessment.{$key}.subject"))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name]))
            ->line(__("notifications.assessment.{$key}.line", $r));
        if (filled($this->assessment->status_reason) && in_array($this->kind, ['cancelled', 'postponed'], true)) {
            $mail->line(__('notifications.appointment.reason', $r));
        }
        if (in_array($this->kind, ['postponed', 'missed', 'result'], true)) {
            $mail->line(__("notifications.assessment.{$key}.next"));
        }

        return $mail->salutation(__('notifications.salutation'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'assessment_'.$this->kind,
            'assessment_id' => $this->assessment->id,
            'reference' => $this->assessment->reference,
            'child_id' => $this->assessment->child_id,
            'child_name' => $this->assessment->child?->fullName(),
            'starts_at' => $this->assessment->starts_at->toIso8601String(),
            'status' => $this->assessment->status->value,
            'reason' => $this->assessment->status_reason,
        ];
    }
}
