<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangeRequestedNotification extends Notification
{
    public function __construct(private string $maskedNew)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pediram para mudar o email da tua conta · Casa do Game')
            ->greeting('Olá!')
            ->line('Foi pedido para mudar o email da tua conta para ' . $this->maskedNew . '.')
            ->line('A mudança só acontece depois de o novo email ser confirmado. Se foste tu, não precisas de fazer nada.')
            ->line('Se não foste tu, muda já a palavra-passe da tua conta.')
            ->salutation("Cumprimentos,\nCasa do Game");
    }
}
