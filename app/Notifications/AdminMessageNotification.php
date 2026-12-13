<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Aviso del administrador dentro de la cuenta (campanita). El correo sale aparte, desde AdminMessenger. */
class AdminMessageNotification extends Notification
{
    public function __construct(private readonly int $adminMessageId, private readonly string $subject, private readonly string $body)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'admin_message_id' => $this->adminMessageId,
            'title'            => $this->subject,
            'message'          => $this->body,
            'action_url'       => '/notifications',
        ];
    }
}
