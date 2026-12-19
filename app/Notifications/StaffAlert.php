<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A dashboard notification for staff (the bell in the dashboard's top bar). `kind` names the event; the dashboard
 * builds the text in the reader's language from the other values and opens `link` (a route name and its params).
 */
class StaffAlert extends Notification
{
    use Queueable;

    /** @param  array<string, mixed>  $data */
    public function __construct(private readonly string $kind, private readonly array $data, private readonly array $link) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, ...$this->data, 'link' => $this->link];
    }
}
