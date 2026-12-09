<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('A tua palavra-passe foi alterada · Casa do Game')
            ->greeting('Olá!')
            ->line('A palavra-passe da tua conta foi alterada em ' . now()->format('d/m/Y H:i') . ' (' . config('app.timezone') . ').')
            ->line('Se foste tu, não precisas de fazer nada.')
            ->line('Se não foste tu, recupera a conta já e muda também a palavra-passe do teu email.')
            ->action('Recuperar a conta', route('password.request'))
            ->salutation("Cumprimentos,\nCasa do Game");
    }
}
