<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GoogleLinkedNotification extends Notification
{

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('A tua conta foi ligada ao Google · Casa do Game')
            ->greeting('Olá!')
            ->line('A tua conta passou a poder entrar com a conta Google que usa este email.')
            ->line('Se foste tu, não precisas de fazer nada.')
            ->line('Se não foste tu, muda a palavra-passe da tua conta e escreve-nos.')
            ->salutation("Cumprimentos,\nCasa do Game");
    }
}
