<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Registra automaticamente criação, edição (valores anteriores e novos) e exclusão
 * feitas por usuários autenticados. O model define o módulo em AUDIT_MODULE.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            // Closure com retorno void: listeners que retornam false interrompem os demais.
            static::registerModelEvent($event, function (Model $model) use ($event): void {
                if (! Auth::check()) {
                    return;
                }
                app(AuditLogger::class)->model($event, $model, static::AUDIT_MODULE);
            });
        }
    }
}
