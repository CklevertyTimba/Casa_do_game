<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

class VerificationMailer
{
    /**
     * Envia o email com o link (assinado, válido 24 h) para confirmar o endereço.
     */
    public function send(User $user): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(24),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        // Em desenvolvimento (MAIL_MAILER=log) o email não sai do computador:
        // mostramos o link no ecrã para poderes testar sem servidor de email.
        if (config('mail.default') === 'log' && app()->environment('local')) {
            session()->flash('dev_link', $url);
        }

        Notification::route('mail', $user->email)->notify(new VerifyEmailNotification($url));
    }
}
