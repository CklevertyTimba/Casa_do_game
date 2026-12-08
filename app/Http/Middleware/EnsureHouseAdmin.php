<?php

namespace App\Http\Middleware;

use App\Support\CurrentHouse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só deixa passar quem entrou, pertence à casa de jogo do endereço
 * e já confirmou o email.
 */
class EnsureHouseAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        $house = CurrentHouse::get();

        abort_unless(
            $house && (int) $user->house_id === (int) $house->id,
            403,
            'Não tens permissão para gerir esta casa de jogo.'
        );

        if (! $user->email_verified_at) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
