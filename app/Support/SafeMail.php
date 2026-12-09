<?php

namespace App\Support;

use Closure;

class SafeMail
{
    /** Tenta enviar; se o servidor de email falhar, regista o erro e devolve false (a página não parte). */
    public static function attempt(Closure $send): bool
    {
        try {
            $send();

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
