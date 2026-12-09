<?php

namespace App\Rules;

use App\Support\Email;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validações a mais do que o formato: erros de digitação, emails temporários e (opcional) domínio inexistente.
 * Use sempre junto de 'email:rfc'.
 */
class ValidEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email  = Email::normalize((string) $value);
        $at     = strrpos($email, '@');
        $domain = $at === false ? '' : substr($email, $at + 1);

        if ($domain === '' || ! str_contains($domain, '.')) {
            $fail('O email não é válido.');

            return;
        }

        $typos = config('casa.email.typos', []);

        if (isset($typos[$domain])) {
            $fail('Queres dizer ' . substr($email, 0, $at + 1) . $typos[$domain] . '?');

            return;
        }

        if (in_array($domain, config('casa.email.disposable_domains', []), true)) {
            $fail('Não aceitamos emails temporários. Usa o teu email pessoal.');

            return;
        }

        if (config('casa.email.dns_check') && ! (checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A'))) {
            $fail("Não encontrámos o domínio \"{$domain}\". Confirma se o email está bem escrito.");
        }
    }
}
