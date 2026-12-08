<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Área da plataforma: só administradores da plataforma.
 * Para os outros a página "não existe" (404), para não revelar que há uma área destas.
 */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        abort_unless((bool) $user->is_super, 404);

        return $next($request);
    }
}
