<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Executa um envio de e-mail sem deixar uma falha de SMTP derrubar a requisição.
 * Falhas momentâneas (ex.: conexão fechada pelo servidor SMTP) são tentadas de novo;
 * se todas falharem, o erro vai para o log (sem destinatário em claro nem conteúdo).
 */
final class SafeMail
{
    public const ATTEMPTS = 3;

    public static function run(callable $send, string $kind): mixed
    {
        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            try {
                return $send();
            } catch (\Throwable $e) {
                if ($attempt === self::ATTEMPTS) {
                    Log::error('mail.failed', ['kind' => $kind, 'attempts' => $attempt, 'error' => $e->getMessage()]);

                    return null;
                }
                Log::warning('mail.retry', ['kind' => $kind, 'attempt' => $attempt, 'error' => $e->getMessage()]);
                usleep($attempt * 700_000); // 0,7 s, depois 1,4 s
            }
        }

        return null;
    }
}
