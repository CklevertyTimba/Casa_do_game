<?php

namespace App\Http\Middleware;

use App\Models\House;
use App\Support\CurrentHouse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lê a casa do endereço (/c/{casa}/...), guarda-a como casa activa e
 * faz com que route() preencha sozinho o {casa} em todos os links.
 */
class SetCurrentHouse
{
    public function handle(Request $request, Closure $next): Response
    {
        CurrentHouse::forget();

        $route = $request->route();
        $value = $route?->parameter('house');

        $house = $value instanceof House
            ? $value
            : (is_string($value) ? House::where('slug', $value)->first() : null);

        abort_unless($house, 404, 'Casa de jogo não encontrada.');

        if ($house->suspended_at && ! $request->user()?->is_super) {
            abort(403, 'Esta casa de jogo está suspensa.');
        }

        CurrentHouse::set($house);
        URL::defaults(['house' => $house->slug]);

        // Os controladores não precisam do {casa}; sem isto, receberiam-no como primeiro argumento.
        $route->forgetParameter('house');

        return $next($request);
    }
}
