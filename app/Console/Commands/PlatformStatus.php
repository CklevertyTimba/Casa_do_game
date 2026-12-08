<?php

namespace App\Console\Commands;

use App\Services\PlatformAdminService;
use Illuminate\Console\Command;

class PlatformStatus extends Command
{
    protected $signature = 'platform:status';

    protected $description = 'Mostra quem é o administrador da plataforma e o estado da página de configuração';

    public function handle(PlatformAdminService $admins): int
    {
        $admin = $admins->current();

        if ($admin) {
            $this->info('Administrador da plataforma:');
            $this->line("  Nome:  {$admin->name}");
            $this->line("  Email: {$admin->email}");
            $this->line('  Criado em: ' . ($admin->created_at?->format('d/m/Y H:i') ?? '—'));
            $this->line('  Email confirmado: ' . ($admin->email_verified_at ? 'sim' : 'não'));
            $this->newLine();
            $this->line('A página /configurar-plataforma está DESACTIVADA (já existe administrador).');
            $this->line('Para mudar a palavra-passe:  php artisan user:password ' . $admin->email);
        } else {
            $this->warn('Ainda NÃO há administrador da plataforma.');
            $this->line('A página /configurar-plataforma está disponível, protegida pela chave do .env.');
        }

        $this->newLine();
        $this->line('Chave de configuração (PLATFORM_SETUP_KEY): ' . (filled(config('casa.setup_key')) ? 'definida' : 'NÃO definida'));

        return self::SUCCESS;
    }
}
