<?php

namespace App\Console\Commands;

use App\Support\Email;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTest extends Command
{
    protected $signature = 'mail:test {email : Email que vai receber a mensagem de teste}';

    protected $description = 'Mostra a configuração de email e envia uma mensagem de teste';

    public function handle(): int
    {
        $to     = Email::normalize($this->argument('email'));
        $mailer = (string) config('mail.default');
        $cfg    = config("mail.mailers.{$mailer}", []);
        $url    = (string) config('app.url');

        $this->line("Mailer ......: {$mailer}");
        if (isset($cfg['host'])) {
            $this->line("Servidor ....: {$cfg['host']}:{$cfg['port']}");
        }
        $this->line('Remetente ...: ' . config('mail.from.address') . ' (' . config('mail.from.name') . ')');
        $this->line("APP_URL .....: {$url}   APP_ENV: " . config('app.env'));
        $this->newLine();

        $problems = [];
        if ($mailer === 'log') {
            $problems[] = 'MAIL_MAILER=log: os emails NÃO saem, ficam em storage/logs/laravel.log. Em produção usa smtp.';
        }
        if (in_array((string) config('mail.from.address'), ['', 'hello@example.com'], true)) {
            $problems[] = 'MAIL_FROM_ADDRESS ainda é o de exemplo. Usa um email do teu domínio.';
        }
        if (str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) {
            $problems[] = 'APP_URL aponta para o teu computador: os links dos emails não abrem noutros aparelhos.';
        }
        if (app()->environment('production') && ! str_starts_with($url, 'https://')) {
            $problems[] = 'Em produção o APP_URL deve começar por https://';
        }
        foreach ($problems as $problem) {
            $this->warn('AVISO: ' . $problem);
        }

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('O email de destino não é válido.');

            return self::FAILURE;
        }

        try {
            Mail::raw(
                "Este é um email de teste da Casa do Game.\nSe estás a ler isto, o envio de emails está a funcionar.",
                fn ($message) => $message->to($to)->subject('Teste de email · Casa do Game')
            );
        } catch (\Throwable $e) {
            $this->error('Falhou: ' . $e->getMessage());
            $this->line('Confere MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD e MAIL_SCHEME no .env e corre php artisan config:clear.');

            return self::FAILURE;
        }

        $this->info($mailer === 'log'
            ? 'Gravado no log (nada foi enviado de verdade).'
            : "Enviado para {$to}. Confirma a caixa de entrada e o spam.");

        return self::SUCCESS;
    }
}
