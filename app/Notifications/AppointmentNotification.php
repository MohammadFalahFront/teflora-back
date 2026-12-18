<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the parent about their appointment, by email and in the portal.
 * kind: booked | rescheduled | cancelled | postponed | missed | reminder
 */
class AppointmentNotification extends Notification
{
    use Queueable;

    public const KINDS = ['booked', 'rescheduled', 'cancelled', 'postponed', 'missed', 'reminder'];

    public function __construct(private readonly Appointment $appointment, private readonly string $kind) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function replacements(object $notifiable): array
    {
        $start = $this->appointment->localStart()->locale($notifiable->preferredLocale());

        return [
            'child' => $this->appointment->child?->fullName(),
            'reference' => $this->appointment->reference,
            'date' => $start->translatedFormat('l j F Y'),
            'time' => $start->format('H:i'),
            'reason' => $this->appointment->status_reason,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->replacements($notifiable);
        $mail = (new MailMessage)
            ->subject(__("notifications.appointment.{$this->kind}.subject"))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name]))
            ->line(__("notifications.appointment.{$this->kind}.line", $r));

        if (filled($this->appointment->status_reason) && in_array($this->kind, ['cancelled', 'postponed'], true)) {
            $mail->line(__('notifications.appointment.reason', $r));
        }
        if (in_array($this->kind, ['cancelled', 'postponed', 'missed'], true)) {
            $mail->line(__("notifications.appointment.{$this->kind}.next"));
        }

        return $mail->salutation(__('notifications.salutation'));
    }

    /** The portal builds its text from these values in the reader's language. */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'appointment_'.$this->kind,
            'appointment_id' => $this->appointment->id,
            'reference' => $this->appointment->reference,
            'child_id' => $this->appointment->child_id,
            'child_name' => $this->appointment->child?->fullName(),
            'starts_at' => $this->appointment->starts_at->toIso8601String(),
            'reason' => $this->appointment->status_reason,
        ];
    }
}
