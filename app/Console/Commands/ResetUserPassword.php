<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ResetUserPassword extends Command
{
    protected $signature = 'user:password
                            {email : Email da conta}
                            {--password= : Palavra-passe nova (se faltar, é pedida)}';

    protected $description = 'Define uma palavra-passe nova para uma conta (recuperação, quando não dá para usar o email)';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $user  = User::where('email', $email)->first();

        if (! $user) {
            $this->error("Não existe nenhuma conta com {$email}.");
            $this->line('Para ver quem é o administrador da plataforma: php artisan platform:status');

            return self::FAILURE;
        }

        $password = $this->option('password');

        if ($password) {
            $confirm = $password;
        } else {
            $password = $this->secret('Palavra-passe nova');
            $confirm  = $this->secret('Repete a palavra-passe');
        }

        // O administrador da plataforma exige uma palavra-passe mais comprida.
        $minimum = $user->is_super ? 10 : 8;

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirm],
            ['password' => ['required', "min:{$minimum}", 'confirmed']],
            [
                'password.min'       => "A palavra-passe desta conta tem de ter pelo menos {$minimum} caracteres.",
                'password.confirmed' => 'As duas palavras-passe não são iguais.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user->password       = Hash::make($password);
        $user->remember_token = Str::random(60);   // anula o "manter sessão iniciada"
        $user->save();

        // Termina as sessões que já estivessem abertas com a palavra-passe antiga.
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $this->info("Palavra-passe de {$email} actualizada.");

        if (! $user->email_verified_at) {
            $this->warn('Atenção: o email desta conta ainda não está confirmado.');
        }

        return self::SUCCESS;
    }
}
