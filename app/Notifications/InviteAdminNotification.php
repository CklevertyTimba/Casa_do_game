<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InviteAdminNotification extends Notification
{
    public function __construct(
        private string $houseName,
        private string $inviterName,
        private string $url,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Convite para gerir a casa de jogo {$this->houseName}")
            ->greeting('Olá!')
            ->line("{$this->inviterName} convidou-te para ajudares a gerir a casa de jogo \"{$this->houseName}\" no Casa do Game.")
            ->action('Aceitar o convite', $this->url)
            ->line('Este convite vale 7 dias. Se não esperavas este email, ignora-o.')
            ->salutation("Cumprimentos,\nCasa do Game");
    }
}
