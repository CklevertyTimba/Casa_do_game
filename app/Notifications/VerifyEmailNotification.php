<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailNotification extends Notification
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
            ->subject('Confirma o teu email · Casa do Game')
            ->greeting('Olá!')
            ->line('Obrigado por criares a tua casa de jogo. Confirma o teu email para poderes gerir a liga.')
            ->action('Confirmar email', $this->url)
            ->line('Este link expira em 24 horas. Se não foste tu, ignora este email.')
            ->salutation("Cumprimentos,\nCasa do Game");
    }
}
