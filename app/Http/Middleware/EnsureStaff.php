<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Painel administrativo: somente equipe. Exige 2FA para o Super Administrador e
 * confirmação do código para qualquer usuário com 2FA ativo.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->isStaff(), 403, 'Área restrita à equipe.');

        if (config('security.require_admin_mfa') && $user->isSuperAdmin() && ! $user->hasMfa()) {
            return redirect()->route('mfa.setup')->with('error', 'Configure a verificação em duas etapas para acessar o painel.');
        }
        if ($user->hasMfa() && $request->session()->get('mfa_passed') !== $user->id) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('mfa.challenge');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
