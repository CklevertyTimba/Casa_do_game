<?php

namespace App\Console\Commands;

use App\Exceptions\PlatformAdminAlreadyExists;
use App\Models\User;
use App\Services\PlatformAdminService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class PromotePlatformAdmin extends Command
{
    protected $signature = 'platform:promote
                            {email : Email da conta}
                            {--name= : Nome (só quando a conta ainda não existe)}
                            {--password= : Palavra-passe (só quando a conta ainda não existe; se faltar, é pedida)}
                            {--revoke : Retira o acesso de administrador da plataforma}';

    protected $description = 'Cria (ou promove) o administrador da plataforma. Só pode haver um e não precisa de casa de jogo.';

    public function handle(PlatformAdminService $admins): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $user  = User::where('email', $email)->first();

        if ($this->option('revoke')) {
            return $this->revoke($admins, $user, $email);
        }

        try {
            if ($user) {
                $admins->promote($user);
                $this->info("{$email} é agora o administrador da plataforma (dashboard em /plataforma).");

                return self::SUCCESS;
            }

            return $this->createAccount($admins, $email);
        } catch (PlatformAdminAlreadyExists $e) {
            $this->error($e->getMessage());
            $this->line('Só pode haver um. Para trocar, retira primeiro o acesso ao actual:');
            $this->line('  php artisan platform:promote <email-do-actual> --revoke');

            return self::FAILURE;
        }
    }

    private function createAccount(PlatformAdminService $admins, string $email): int
    {
        $this->line("Ainda não existe nenhuma conta com {$email}. Vou criá-la (sem casa de jogo).");

        $name     = $this->option('name') ?: $this->ask('Nome');
        $password = $this->option('password');

        if ($password) {
            $confirm = $password;
        } else {
            $password = $this->secret('Palavra-passe (mínimo 10 caracteres)');
            $confirm  = $this->secret('Repete a palavra-passe');
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'name'     => ['required', 'string', 'max:100'],
                'email'    => ['required', 'email', 'max:255'],
                'password' => ['required', 'min:10', 'confirmed'],
            ],
            [
                'password.min'       => 'A palavra-passe tem de ter pelo menos 10 caracteres.',
                'password.confirmed' => 'As duas palavras-passe não são iguais.',
                'email.email'        => 'O email não é válido.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admins->create($name, $email, $password);

        $this->info("Administrador da plataforma criado: {$email}");
        $this->line('Entra em /login e vais directo ao dashboard da plataforma.');

        return self::SUCCESS;
    }

    private function revoke(PlatformAdminService $admins, ?User $user, string $email): int
    {
        if (! $user) {
            $this->error("Não existe nenhuma conta com {$email}.");

            return self::FAILURE;
        }

        $admins->revoke($user);

        $this->info("{$email} deixou de ser administrador da plataforma.");
        $this->warn('Agora a página /configurar-plataforma volta a estar disponível (protegida pela chave do .env) até criares um novo administrador.');

        return self::SUCCESS;
    }
}
