<?php

namespace App\Providers;
use App\Http\Middleware\SecurityHeaders;
use App\Support\Https;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;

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
        // ----- Produção: proxies de confiança, HTTPS e cabeçalhos de segurança -----
        if ($proxies = config('casa.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        if (Https::enabled()) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }

        if (! $this->app->runningInConsole()) {
            $this->app->make(HttpKernel::class)->pushMiddleware(SecurityHeaders::class);
        }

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
