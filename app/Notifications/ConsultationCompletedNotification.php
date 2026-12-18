<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The consultation is finished and its result is in the parent portal. */
class ConsultationCompletedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Appointment $appointment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = ['child' => $this->appointment->child?->fullName(), 'reference' => $this->appointment->reference];
        $mail = (new MailMessage)
            ->subject(__('notifications.consultation.completed.subject'))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name]))
            ->line(__('notifications.consultation.completed.line', $r))
            ->line(__('notifications.consultation.completed.next'));
        if ($this->appointment->consultation?->needs_assessment) {
            $mail->line(__('notifications.consultation.completed.assessment'));
        }

        return $mail->salutation(__('notifications.salutation'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'consultation_completed',
            'appointment_id' => $this->appointment->id,
            'reference' => $this->appointment->reference,
            'child_id' => $this->appointment->child_id,
            'child_name' => $this->appointment->child?->fullName(),
            'needs_assessment' => (bool) $this->appointment->consultation?->needs_assessment,
        ];
    }
}
