<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Preflight extends Command
{
    protected $signature = 'casa:preflight';

    protected $description = 'Confere se este servidor está pronto para produção (corre-o no servidor)';

    private int $nErros = 0;
    private int $nAvisos = 0;

    public function handle(): int
    {
        $this->info('Casa do Game · verificação antes de ir para o ar');
        $this->line('(corre este comando no servidor, não no teu computador de testes)');

        $this->aplicacao();
        $this->email();
        $this->baseDeDados();
        $this->servidor();
        $this->copias();

        $this->newLine();
        if ($this->nErros > 0) {
            $this->error("NÃO ESTÁ PRONTO: {$this->nErros} erro(s) e {$this->nAvisos} aviso(s). Resolve os [ERRO] e corre outra vez.");

            return self::FAILURE;
        }

        $this->info($this->nAvisos > 0
            ? "Pronto, com {$this->nAvisos} aviso(s) para veres."
            : 'Tudo certo. Pronto para ir para o ar.');

        return self::SUCCESS;
    }

    private function good(string $m): void { $this->line("  [OK]    {$m}"); }
    private function nota(string $m): void { $this->line("  [INFO]  {$m}"); }
    private function aviso(string $m): void { $this->nAvisos++; $this->line("  [AVISO] {$m}"); }
    private function erro(string $m): void { $this->nErros++; $this->line("  [ERRO]  {$m}"); }
    private function secao(string $t): void { $this->newLine(); $this->line($t); }

    private function aplicacao(): void
    {
        $this->secao('Aplicação');
        app()->isProduction() ? $this->good('APP_ENV=production') : $this->erro("APP_ENV é '" . app()->environment() . "'. Em produção tem de ser production.");
        config('app.debug') ? $this->erro('APP_DEBUG=true: mostra erros e dados internos a qualquer visitante. Põe APP_DEBUG=false.') : $this->good('APP_DEBUG=false');
        config('app.key') ? $this->good('APP_KEY definida') : $this->erro('APP_KEY em falta. Corre php artisan key:generate.');

        $url = (string) config('app.url');
        (str_starts_with($url, 'https://') && ! str_contains($url, 'localhost') && ! str_contains($url, '127.0.0.1'))
            ? $this->good("APP_URL = {$url}")
            : $this->erro("APP_URL = '{$url}'. Tem de ser o endereço público, com https://.");

        config('casa.force_https') ? $this->good('FORCE_HTTPS=true') : $this->erro('FORCE_HTTPS=false. Liga-o quando o site abrir por https://.');
        config('session.secure') ? $this->good('Cookies de sessão só por HTTPS') : $this->aviso('Cookies de sessão sem a opção "secure" (o FORCE_HTTPS=true activa-a).');
        config('logging.default') === 'daily' ? $this->good('LOG_CHANNEL=daily') : $this->aviso("LOG_CHANNEL=" . config('logging.default') . '. Recomendo daily (roda os ficheiros de log).');
        config('casa.trusted_proxies') ? $this->nota('TRUSTED_PROXIES=' . config('casa.trusted_proxies')) : $this->nota('TRUSTED_PROXIES vazio (só é preciso se o site estiver atrás de Cloudflare, Nginx ou balanceador).');
        app()->configurationIsCached() ? $this->good('config:cache aplicada') : $this->aviso('Corre php artisan config:cache (o site fica mais rápido).');
        app()->routesAreCached() ? $this->good('route:cache aplicada') : $this->aviso('Corre php artisan route:cache.');
        config('casa.contact_email') ? $this->good('CONTACT_EMAIL definido (Termos e Privacidade)') : $this->aviso('CONTACT_EMAIL vazio: a Privacidade fica sem contacto.');
        $this->nota('REGISTRATION_MODE=' . config('casa.registration'));
    }

    private function email(): void
    {
        $this->secao('Email');
        $mailer = (string) config('mail.default');

        in_array($mailer, ['log', 'array'], true)
            ? $this->erro("MAIL_MAILER={$mailer}: os emails NÃO saem. Ninguém confirma o email nem recupera a palavra-passe. Usa smtp.")
            : $this->good("MAIL_MAILER={$mailer}");

        in_array((string) config('mail.from.address'), ['', 'hello@example.com'], true)
            ? $this->erro('MAIL_FROM_ADDRESS é o de exemplo. Usa um email do teu domínio.')
            : $this->good('Remetente: ' . config('mail.from.address'));

        config('casa.email.dns_check') ? $this->good('EMAIL_DNS_CHECK=true') : $this->aviso('EMAIL_DNS_CHECK=false: não se confirma se o domínio do email existe.');
        $this->nota('Testa o envio com: php artisan mail:test o-teu@email.com');
    }

    private function baseDeDados(): void
    {
        $this->secao('Base de dados');

        try {
            DB::connection()->getPdo();
            $this->good('Liga à base de dados');
        } catch (\Throwable $e) {
            $this->erro('Não liga à base de dados: ' . $e->getMessage());

            return;
        }

        $conn = config('database.connections.' . config('database.default'), []);
        ($conn['username'] ?? '') === 'root' ? $this->erro('Está a usar o utilizador root. Cria um utilizador só para esta base de dados.') : $this->good('Utilizador da base de dados: ' . ($conn['username'] ?? '?'));
        ($conn['password'] ?? '') === '' ? $this->erro('A base de dados não tem palavra-passe.') : $this->good('A base de dados tem palavra-passe');

        $files = collect(glob(database_path('migrations/*.php')) ?: [])->map(fn ($f) => basename($f, '.php'));
        $ran   = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration') : collect();
        $todo  = $files->diff($ran);
        $todo->isEmpty() ? $this->good('Migrations todas aplicadas') : $this->erro($todo->count() . ' migration(s) por aplicar. Corre php artisan migrate --force.');

        if (config('cache.default') === 'database' && ! Schema::hasTable(config('cache.stores.database.table', 'cache'))) {
            $this->erro('CACHE_STORE=database mas falta a tabela "cache". Corre php artisan cache:table e php artisan migrate.');
        }
        if (config('session.driver') === 'database' && ! Schema::hasTable('sessions')) {
            $this->erro('SESSION_DRIVER=database mas falta a tabela "sessions". Corre php artisan session:table e php artisan migrate.');
        }

        if (! Schema::hasTable('users')) {
            return;
        }

        $key   = (string) config('casa.setup_key');
        $admin = DB::table('users')->where('is_super', true)->exists();

        if (! $admin) {
            strlen($key) >= 24
                ? $this->aviso('Ainda não há administrador da plataforma: abre /configurar-plataforma com a PLATFORM_SETUP_KEY.')
                : $this->erro('Não há administrador da plataforma e a PLATFORM_SETUP_KEY está vazia ou curta (mínimo 24 caracteres).');
        } else {
            $this->good('Administrador da plataforma criado');
            $key !== '' ? $this->aviso('A PLATFORM_SETUP_KEY ainda está no .env. Já a podes apagar.') : $this->good('PLATFORM_SETUP_KEY removida');
        }
    }

    private function servidor(): void
    {
        $this->secao('Servidor');
        version_compare(PHP_VERSION, '8.2.0', '>=') ? $this->good('PHP ' . PHP_VERSION) : $this->erro('PHP ' . PHP_VERSION . ': precisa de 8.2 ou superior.');

        foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'gd'] as $ext) {
            extension_loaded($ext) ? $this->good("extensão {$ext}") : $this->erro("falta a extensão PHP {$ext}.");
        }
        extension_loaded('zip') ? $this->good('extensão zip') : $this->aviso('falta a extensão zip: a cópia de segurança não inclui as fotografias.');

        foreach ([storage_path(), base_path('bootstrap/cache')] as $dir) {
            is_writable($dir) ? $this->good('Pasta com escrita: ' . basename($dir)) : $this->erro("A pasta {$dir} não tem permissão de escrita.");
        }

        $uploads = public_path('uploads');
        if (is_dir($uploads) && ! is_writable($uploads)) {
            $this->erro('A pasta public/uploads não tem permissão de escrita (as fotografias não vão guardar).');
        } else {
            $this->good('Pasta de fotografias (public/uploads) ok');
        }
    }

    private function copias(): void
    {
        $this->secao('Cópias de segurança');
        $files = array_merge(glob(storage_path('backups/casa-*.zip')) ?: [], glob(storage_path('backups/db-*.sql')) ?: []);

        if (! $files) {
            $this->aviso('Ainda não há nenhuma cópia. Corre php artisan casa:backup e agenda-a para todos os dias.');

            return;
        }

        $latest = max(array_map('filemtime', $files));
        (time() - $latest) < 172800
            ? $this->good('Última cópia: ' . date('d/m/Y H:i', $latest))
            : $this->aviso('A última cópia tem mais de 48 horas (' . date('d/m/Y H:i', $latest) . ').');
    }
}
