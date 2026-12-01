<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueio temporário (nunca permanente) de clientes com comportamento suspeito,
 * por exemplo muitas tentativas de acesso negado. Ver App\Support\SecurityMonitor.
 */
class BlockSuspiciousClients
{
    public function handle(Request $request, Closure $next): Response
    {
        if (RateLimiter::tooManyAttempts('suspicious-block:'.$request->ip(), 1)) {
            abort(429, 'Muitas requisições suspeitas. Tente novamente mais tarde.');
        }

        return $next($request);
    }
}
