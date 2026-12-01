<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Executa um envio de e-mail sem deixar uma falha de SMTP derrubar a requisição.
 * O erro vai para o log (sem destinatário em claro nem conteúdo do e-mail).
 */
final class SafeMail
{
    public static function run(callable $send, string $kind): mixed
    {
        try {
            return $send();
        } catch (\Throwable $e) {
            Log::error('mail.failed', ['kind' => $kind, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
