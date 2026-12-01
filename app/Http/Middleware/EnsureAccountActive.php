<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Encerra imediatamente a sessão de contas que deixaram de estar ativas
 * (suspensas, bloqueadas, desativadas) mesmo que já estivessem logadas.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->isActive()) {
            app(AuditLogger::class)->log('auth.session_terminated', 'auth', [
                'user' => $user, 'entity' => $user, 'result' => 'denied', 'description' => 'Sessão encerrada: conta '.$user->status->value,
            ]);
            $message = $user->status->loginMessage();
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', $message);
        }

        return $next($request);
    }
}
