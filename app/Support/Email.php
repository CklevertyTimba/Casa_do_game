<?php

namespace App\Support;

class Email
{
    /** Minúsculas, sem espaços nem caracteres invisíveis (o que se cola de um chat costuma trazê-los). */
    public static function normalize(?string $email): string
    {
        $clean = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', (string) $email);

        return mb_strtolower(trim((string) $clean));
    }

    /** joao.silva@gmail.com -> j***@g***.com (para avisos por email). */
    public static function mask(string $email): string
    {
        [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $dot  = strrpos($domain, '.');
        $name = $dot === false ? $domain : substr($domain, 0, $dot);
        $tld  = $dot === false ? '' : substr($domain, $dot);

        return mb_substr($user, 0, 1) . '***@' . mb_substr($name, 0, 1) . '***' . $tld;
    }
}
