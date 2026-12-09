<?php

namespace App\Support;

class Https
{
    /**
     * O HTTPS obrigatório só vale num servidor a sério. Em localhost, 127.0.0.1 ou numa rede de casa
     * (192.168.x, 10.x, ...) não existe certificado, e forçar https deixaria o site impossível de abrir.
     */
    public static function enabled(): bool
    {
        if (! config('casa.force_https')) {
            return false;
        }

        if (app()->runningInConsole()) {
            return true;
        }

        return ! self::isLocalHost((string) request()->getHost());
    }

    public static function isLocalHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        return false;
    }
}
