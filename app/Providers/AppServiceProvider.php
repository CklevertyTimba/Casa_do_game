<?php

namespace App\Providers;

use App\Support\CurrentHouse;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // @admin ... @endadmin: só aparece a quem gere ESTA casa de jogo.
        Blade::if('admin', function () {
            $house = CurrentHouse::get();

            return $house
                && auth()->check()
                && (int) auth()->user()->house_id === (int) $house->id;
        });

        // Email de "repor palavra-passe" em português.
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Repor a palavra-passe · Casa do Game')
                ->greeting('Olá!')
                ->line('Recebemos um pedido para repor a palavra-passe da tua conta.')
                ->action('Repor palavra-passe', $url)
                ->line("Este link expira em {$minutes} minutos.")
                ->line('Se não foste tu, ignora este email. A tua palavra-passe não muda.')
                ->salutation("Cumprimentos,\nCasa do Game");
        });
    }
}
