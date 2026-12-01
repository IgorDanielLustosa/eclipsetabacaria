<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reautenticação para operações críticas. Se a senha não foi confirmada nos últimos
 * minutos (auth.password_timeout), exige o campo `confirm_password` na própria requisição;
 * o painel abre um diálogo e reenvia a operação.
 */
class RequireRecentPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);
        if (time() - $confirmedAt <= (int) config('auth.password_timeout', 900)) {
            return $next($request);
        }

        $password = (string) $request->input('confirm_password', '');
        if ($password !== '' && Hash::check($password, $request->user()->password)) {
            $request->session()->put('auth.password_confirmed_at', time());
            $request->request->remove('confirm_password');

            return $next($request);
        }
        if ($password !== '') {
            app(AuditLogger::class)->log('auth.reauth_failed', 'auth', ['entity' => $request->user(), 'result' => 'failure']);
        }

        throw ValidationException::withMessages([
            'confirm_password' => $password === '' ? 'Confirme sua senha para continuar.' : 'Senha incorreta.',
        ]);
    }
}
