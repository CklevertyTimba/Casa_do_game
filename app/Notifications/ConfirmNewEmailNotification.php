<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmNewEmailNotification extends Notification
{
    public function __construct(private string $url)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirma o teu novo email · Casa do Game')
            ->greeting('Olá!')
            ->line('Pediste para usar este email na tua conta. Confirma para concluir a mudança.')
            ->action('Confirmar novo email', $this->url)
            ->line('Este link expira em 24 horas. Se não foste tu, ignora este email: nada muda.')
            ->salutation("Cumprimentos,\nCasa do Game");
    }
}
