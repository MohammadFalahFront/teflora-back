<?php

namespace App\Notifications;

use App\Enums\ConsultationRequestStatus;
use App\Models\ConsultationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the parent, by email and in the portal, that their request was accepted or rejected. */
class ConsultationRequestReviewed extends Notification
{
    use Queueable;

    public function __construct(private readonly ConsultationRequest $request) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function accepted(): bool
    {
        return $this->request->status === ConsultationRequestStatus::Accepted;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $key = $this->accepted() ? 'accepted' : 'rejected';
        $mail = (new MailMessage)
            ->subject(__("notifications.consultation_request.{$key}.subject"))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name]))
            ->line(__("notifications.consultation_request.{$key}.line", [
                'child' => $this->request->child?->fullName(),
                'reference' => $this->request->reference,
            ]));

        if (filled($this->request->review_note)) {
            $mail->line(__('notifications.consultation_request.note', ['note' => $this->request->review_note]));
        }
        if ($this->accepted()) {
            $mail->line(__('notifications.consultation_request.accepted.next'));
        }

        return $mail->salutation(__('notifications.salutation'));
    }

    /** What the portal shows; texts are built there from these values in the reader's language. */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'consultation_request_'.$this->request->status->value,
            'consultation_request_id' => $this->request->id,
            'reference' => $this->request->reference,
            'child_id' => $this->request->child_id,
            'child_name' => $this->request->child?->fullName(),
            'note' => $this->request->review_note,
        ];
    }
}
