<?php

namespace App\Notifications;

use App\Models\SupportMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the parent, by email and in the portal, that the center replied to their message. */
class SupportMessageReplied extends Notification
{
    use Queueable;

    public function __construct(private readonly SupportMessage $message) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.support_message.replied.subject', ['reference' => $this->message->reference]))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name]))
            ->line(__('notifications.support_message.replied.line', ['subject' => $this->message->subject, 'reference' => $this->message->reference]))
            ->line($this->message->reply)
            ->line(__('notifications.support_message.replied.next'))
            ->salutation(__('notifications.salutation'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'support_message_replied',
            'support_message_id' => $this->message->id,
            'reference' => $this->message->reference,
            'subject' => $this->message->subject,
            'reply' => $this->message->reply,
        ];
    }
}
