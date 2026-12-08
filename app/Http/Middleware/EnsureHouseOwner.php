<?php

namespace App\Http\Middleware;

use App\Support\CurrentHouse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só o DONO da casa (quem a criou) gere a equipa e as definições.
 * Corre depois do EnsureHouseAdmin.
 */
class EnsureHouseOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $house = CurrentHouse::get();

        abort_unless(
            $house && (int) $house->ownerUserId() === (int) $request->user()?->id,
            403,
            'Só o dono da casa de jogo pode fazer isto.'
        );

        return $next($request);
    }
}
