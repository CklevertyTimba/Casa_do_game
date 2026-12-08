<?php

return [

    /*
    | Quem pode criar uma casa de jogo (/registar):
    |   open   = qualquer pessoa
    |   code   = só quem tiver o código de convite (REGISTRATION_CODE)
    |   closed = ninguém (as casas são criadas por ti com "php artisan admin:create")
    */
    'registration' => env('REGISTRATION_MODE', 'open'),

    'registration_code' => env('REGISTRATION_CODE'),

    /*
    | Chave de configuração da plataforma. Sem ela, a página de criação do
    | administrador (/configurar-plataforma) não funciona. Escolhe uma frase longa
    | e secreta e põe-na no .env:  PLATFORM_SETUP_KEY=...
    */
    'setup_key' => env('PLATFORM_SETUP_KEY'),

    /*
    | Início de sessão com a Google. O botão só aparece se as duas chaves estiverem definidas
    | no .env (GOOGLE_CLIENT_ID e GOOGLE_CLIENT_SECRET).
    */
    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    ],

];
