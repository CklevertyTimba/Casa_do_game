<?php

namespace App\Http\Middleware;

use App\Support\Https;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // HTTPS obrigatório (só com FORCE_HTTPS=true). Se o pedido já veio por HTTPS através de um
        // proxy (Cloudflare, Nginx), não redireciona, para nunca criar um ciclo infinito.
        if (Https::enabled() && ! $request->secure() && $request->header('X-Forwarded-Proto') !== 'https') {
            // 307 (temporário): um 301 ficaria guardado no browser mesmo depois de desligares o HTTPS.
            return redirect()->secure($request->getRequestUri(), 307);
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->secure() && ! Https::isLocalHost($request->getHost())) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
