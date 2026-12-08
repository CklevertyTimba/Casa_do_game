<?php

namespace App\Http\Middleware;

use App\Services\PlatformAdminService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A página de configuração só existe enquanto NÃO houver administrador da plataforma.
 * Depois disso é como se nunca tivesse existido (404).
 */
class EnsureNoPlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(app(PlatformAdminService::class)->exists(), 404);

        return $next($request);
    }
}
