<?php

namespace App\Models\Concerns;

use App\Models\AdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Registra criação, edição e exclusão feitas por usuários autenticados
 * (auditoria das ações administrativas). Modelos podem restringir os eventos
 * definindo o método estático auditedEvents().
 */
trait LogsAdminActivity
{
    /** @return list<string> */
    protected static function auditedEvents(): array
    {
        return ['created', 'updated', 'deleted'];
    }

    public static function bootLogsAdminActivity(): void
    {
        $map = ['created' => 'INSERT', 'updated' => 'UPDATE', 'deleted' => 'DELETE'];

        foreach (static::auditedEvents() as $event) {
            static::registerModelEvent($event, function (Model $model) use ($map, $event): void {
                $userId = Auth::id();
                if ($userId === null) {
                    return;
                }
                AdminActivity::create([
                    'user_id' => $userId,
                    'table_name' => $model->getTable(),
                    'action' => $map[$event],
                    'record_id' => (string) $model->getKey(),
                ]);
            });
        }
    }
}
