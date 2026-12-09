<?php

namespace App\Console\Commands;
use App\Support\Email;

use App\Models\House;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
                            {--name= : Nome do administrador}
                            {--email= : Email (usado para entrar)}
                            {--house= : Nome da casa de jogo (é criada se não existir)}
                            {--password= : Palavra-passe (só se o terminal não a esconder ao escrever)}';

    protected $description = 'Cria um administrador numa casa de jogo (ou muda a palavra-passe se o email já existir)';

    public function handle(): int
    {
        $name      = $this->option('name')  ?: $this->ask('Nome');
        $email     = Email::normalize($this->option('email') ?: $this->ask('Email'));
        $houseName = $this->option('house') ?: $this->ask('Nome da casa de jogo');

        $password = $this->option('password');
        if (! $password) {
            $password = $this->secret('Palavra-passe (mínimo 8 caracteres)');
            $confirm  = $this->secret('Repete a palavra-passe');
        } else {
            $confirm = $password;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'house' => $houseName, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'name'     => ['required', 'string', 'max:100'],
                'email'    => ['required', 'email'],
                'house'    => ['required', 'string', 'min:3', 'max:100'],
                'password' => ['required', 'min:8', 'confirmed'],
            ],
            [
                'password.min'       => 'A palavra-passe tem de ter pelo menos 8 caracteres.',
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

        $house = House::whereRaw('LOWER(name) = ?', [mb_strtolower($houseName)])->first()
            ?? House::create(['name' => $houseName, 'slug' => House::uniqueSlug($houseName)]);

        $user    = User::where('email', $email)->first();
        $existed = $user !== null;
        $user  ??= new User();

        $user->name     = $name;
        $user->email    = $email;
        $user->password = Hash::make($password);
        $user->house_id = $house->id;
        $user->email_verified_at ??= now();   // criada por ti na consola: já é de confiança
        $user->save();

        if (! $house->owner_id) {
            $house->owner_id = $user->id;
            $house->save();
        }

        $this->info($existed
            ? "Conta {$email} actualizada (casa: {$house->name})."
            : "Administrador {$email} criado na casa \"{$house->name}\".");
        $this->line("Endereço da casa: /c/{$house->slug}");

        return self::SUCCESS;
    }
}
