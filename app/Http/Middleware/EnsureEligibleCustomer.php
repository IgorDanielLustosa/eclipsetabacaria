<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Catálogo, carrinho e compras: somente clientes com conta ativa, e-mail verificado,
 * maioridade recalculada no servidor e permissão de compra.
 */
class EnsureEligibleCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->isEligibleCustomer(), 403, 'Acesso restrito a clientes maiores de 18 anos com cadastro verificado.');

        $response = $next($request);
        // Conteúdo privado: sem cache compartilhado e fora de mecanismos de busca.
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
