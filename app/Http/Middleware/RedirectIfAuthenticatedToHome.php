<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Para as páginas só de visitantes (entrar, criar conta, repor palavra-passe).
 * Quem já entrou é enviado para a página inicial, que o leva à sua casa de jogo.
 *
 * Substitui o middleware "guest" do Laravel, que redirecciona para a rota
 * "dashboard" (e esta agora precisa de saber a casa).
 */
class RedirectIfAuthenticatedToHome
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
