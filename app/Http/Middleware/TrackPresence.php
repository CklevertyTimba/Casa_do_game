<?php

namespace App\Http\Middleware;

use App\Support\CurrentHouse;
use App\Support\Presence;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Regista que a casa está "online". Corre DEPOIS de a resposta ser enviada
 * (terminate), por isso não atrasa nenhuma página, e nunca pode causar um erro.
 */
class TrackPresence
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($response->getStatusCode() >= 400) {
                return;
            }

            $house = CurrentHouse::get();

            if (! $house) {
                return;
            }

            $user     = $request->user();
            $isMember = $user && (int) $user->house_id === (int) $house->id;

            // O administrador da plataforma a espreitar uma casa não a põe "online".
            if ($user && $user->is_super && ! $isMember) {
                return;
            }

            Presence::touch($house->id, 'seen');

            if ($isMember) {
                Presence::touch($house->id, 'admin');
            }

            if ($request->routeIs('tv.ranking', 'tv.data')) {
                Presence::touch($house->id, 'tv');
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
