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
    // Produção
    'force_https'     => (bool) env('FORCE_HTTPS', false),
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Páginas de Termos e Privacidade
    'operator_name' => env('OPERATOR_NAME', 'Casa do Game'),
    'contact_email' => env('CONTACT_EMAIL'),
    'legal_updated' => '08/12/2026',

    'email' => [
        // Confirma se o domínio existe (consulta DNS). Desligado por defeito: sem internet recusaria emails bons.
        'dns_check' => (bool) env('EMAIL_DNS_CHECK', false),

        // Emails temporários que não aceitamos.
        'disposable_domains' => [
            'mailinator.com',
            'guerrillamail.com',
            'guerrillamail.net',
            'guerrillamail.org',
            'guerrillamailblock.com',
            'sharklasers.com',
            'grr.la',
            '10minutemail.com',
            '10minutemail.net',
            '20minutemail.com',
            'tempmail.com',
            'temp-mail.org',
            'temp-mail.io',
            'tempmail.net',
            'tempmailo.com',
            'tempail.com',
            'throwawaymail.com',
            'yopmail.com',
            'yopmail.net',
            'yopmail.fr',
            'trashmail.com',
            'trashmail.net',
            'trashmail.de',
            'getnada.com',
            'nada.email',
            'dispostable.com',
            'maildrop.cc',
            'mailnesia.com',
            'mohmal.com',
            'moakt.com',
            'emailondeck.com',
            'fakeinbox.com',
            'fakemail.net',
            'minuteinbox.com',
            'mintemail.com',
            'spamgourmet.com',
            'discard.email',
            'discardmail.com',
            'tmail.ws',
            'tmpmail.org',
            'tmpmail.net',
            'burnermail.io',
            'mytemp.email',
            'inboxkitten.com',
            'mailcatch.com',
            'mailforspam.com',
            'spambox.us',
            'spam4.me',
            'trbvm.com',
            'harakirimail.com',
            'jetable.org',
        ],

        // Erros de digitação comuns: o formulário sugere o domínio certo.
        'typos' => [
            'gmial.com' => 'gmail.com',
            'gmai.com' => 'gmail.com',
            'gamil.com' => 'gmail.com',
            'gnail.com' => 'gmail.com',
            'gmail.con' => 'gmail.com',
            'gmail.cm' => 'gmail.com',
            'gmaill.com' => 'gmail.com',
            'gmil.com' => 'gmail.com',
            'gmal.com' => 'gmail.com',
            'hotmial.com' => 'hotmail.com',
            'hotmai.com' => 'hotmail.com',
            'hotnail.com' => 'hotmail.com',
            'hotmail.con' => 'hotmail.com',
            'hotmail.cm' => 'hotmail.com',
            'hotmal.com' => 'hotmail.com',
            'outlok.com' => 'outlook.com',
            'outloo.com' => 'outlook.com',
            'outlook.con' => 'outlook.com',
            'yaho.com' => 'yahoo.com',
            'yahooo.com' => 'yahoo.com',
            'yahoo.con' => 'yahoo.com',
            'yhoo.com' => 'yahoo.com',
            'icloud.con' => 'icloud.com',
            'iclould.com' => 'icloud.com',
            'live.con' => 'live.com',
        ],
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    ],

];
