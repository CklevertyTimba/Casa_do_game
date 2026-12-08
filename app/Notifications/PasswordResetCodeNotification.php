<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetCodeNotification extends Notification
{
    public function __construct(private string $code, private int $minutes)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->code} é o teu código de recuperação · Casa do Game")
            ->greeting('Olá!')
            ->line('Recebemos um pedido para repor a palavra-passe da tua conta. Usa este código:')
            ->line("**{$this->code}**")
            ->line("O código vale {$this->minutes} minutos e só pode ser usado uma vez.")
            ->line('Se não foste tu, ignora este email: a tua palavra-passe não muda.')
            ->salutation("Cumprimentos,\nCasa do Game");
    }
}
