<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Quem está "online" numa casa de jogo.
 *
 *  - Casa online ........ houve actividade (visitante, administrador ou TV) nos últimos 3 minutos
 *  - Administrador ...... um administrador da casa usou o sistema nos últimos 5 minutos
 *  - TV aberta .......... o ecrã de TV pediu dados nos últimos 90 segundos (actualiza-se de 20 em 20 s)
 */
class Presence
{
    public const ONLINE_SECONDS = 180;
    public const ADMIN_SECONDS  = 300;
    public const TV_SECONDS     = 90;

    /** Para não escrever na base de dados a cada pedido: no máximo 1 escrita por casa e tipo de 15 em 15 s. */
    private const THROTTLE_SECONDS = 15;

    private const COLUMNS = [
        'seen'  => 'last_seen_at',
        'admin' => 'last_admin_seen_at',
        'tv'    => 'last_tv_seen_at',
    ];

    public static function touch(int $houseId, string $kind): void
    {
        $column = self::COLUMNS[$kind] ?? null;

        if (! $column) {
            return;
        }

        if (! Cache::add("presence:{$houseId}:{$kind}", 1, self::THROTTLE_SECONDS)) {
            return;
        }

        DB::table('houses')->where('id', $houseId)->update([$column => now()]);
    }

    public static function within(?Carbon $at, int $seconds): bool
    {
        return $at !== null && $at->greaterThan(now()->subSeconds($seconds));
    }

    /** "agora mesmo", "há 42 s", "há 5 min", "há 3 h", "há 2 d". */
    public static function ago(?Carbon $at): string
    {
        if ($at === null) {
            return 'nunca';
        }

        $seconds = max(0, now()->timestamp - $at->timestamp);

        return match (true) {
            $seconds < 10    => 'agora mesmo',
            $seconds < 60    => "há {$seconds} s",
            $seconds < 3600  => 'há ' . intdiv($seconds, 60) . ' min',
            $seconds < 86400 => 'há ' . intdiv($seconds, 3600) . ' h',
            default          => 'há ' . intdiv($seconds, 86400) . ' d',
        };
    }
}
