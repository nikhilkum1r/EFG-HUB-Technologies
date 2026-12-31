<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One entry in the customer's notification centre. Emails are sent separately (Mailables).
 */
class CustomerNotification extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $link = 'account',
        public readonly string $tone = 'info',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, body: string, link: string, tone: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'link' => $this->link, 'tone' => $this->tone];
    }
}
