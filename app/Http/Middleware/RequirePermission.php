<?php

namespace App\Http\Middleware;

use App\Services\StoreContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso: ->middleware('permission:orders.view') ou 'permission:kitchen.view|orders.view' (qualquer uma).
 * A permissão é avaliada na loja ativa do painel (StoreContext), validada no servidor.
 */
class RequirePermission
{
    public function __construct(private StoreContext $stores) {}

    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        $storeId = $user ? $this->stores->id($user) : null;
        $allowed = $user && collect(explode('|', $permissions))
            ->contains(fn ($p) => $user->hasPermission($p, $storeId) || $user->hasPermission($p, null));

        abort_unless($allowed, 403, 'Você não tem permissão para acessar este recurso.');

        return $next($request);
    }
}
