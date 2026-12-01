<?php

namespace App\Console\Commands;

use App\Services\AuditLogger;
use Illuminate\Console\Command;

/** Verifica a cadeia HMAC da auditoria (detecta alteração, remoção ou reordenação). */
class VerifyAudit extends Command
{
    protected $signature = 'audit:verify';

    protected $description = 'Verifica a integridade da cadeia de auditoria';

    public function handle(AuditLogger $audit): int
    {
        $broken = $audit->verify();
        if ($broken) {
            $this->error("Cadeia de auditoria quebrada a partir do registro #{$broken}.");
            logger()->critical('audit.chain_broken', ['first_invalid_id' => $broken]);

            return self::FAILURE;
        }
        $this->info('Auditoria íntegra.');

        return self::SUCCESS;
    }
}
