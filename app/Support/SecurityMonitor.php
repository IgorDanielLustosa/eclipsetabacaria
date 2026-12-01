<?php

namespace App\Support;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Registra acessos negados e, se um mesmo IP acumular muitas negativas em pouco tempo,
 * aplica bloqueio temporário de 15 minutos e gera evento crítico na auditoria.
 */
final class SecurityMonitor
{
    private const DENIALS_THRESHOLD = 20;

    private const WINDOW_SECONDS = 600;

    private const BLOCK_SECONDS = 900;

    public static function denied(Request $request, string $message): void
    {
        $audit = app(AuditLogger::class);
        $audit->log('security.access_denied', 'security', [
            'result' => 'denied',
            'description' => mb_substr($message, 0, 200),
            'metadata' => ['method' => $request->method(), 'path' => '/'.ltrim($request->path(), '/')],
        ]);

        $key = 'denials:'.$request->ip();
        RateLimiter::hit($key, self::WINDOW_SECONDS);
        if (RateLimiter::attempts($key) === self::DENIALS_THRESHOLD) {
            RateLimiter::hit('suspicious-block:'.$request->ip(), self::BLOCK_SECONDS);
            $audit->log('security.suspicious_activity', 'security', [
                'result' => 'denied', 'critical' => true,
                'description' => 'Bloqueio temporário: muitas tentativas de acesso negado',
                'metadata' => ['denials' => self::DENIALS_THRESHOLD, 'window_seconds' => self::WINDOW_SECONDS],
            ]);
        }
    }
}
