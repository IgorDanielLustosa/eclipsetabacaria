<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/**
 * Auditoria centralizada e encadeada.
 *
 * Cada registro guarda o hash do anterior e um HMAC-SHA256 (chave derivada de APP_KEY)
 * do seu conteúdo. Alterar, remover ou reordenar registros diretamente no banco quebra a
 * cadeia, o que é detectado por `php artisan audit:verify`. Sem a APP_KEY não é possível
 * recalcular hashes válidos.
 */
class AuditLogger
{
    /** Campos nunca registrados. */
    private const SECRET = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'token', '_token', 'password_confirmation', 'current_password'];

    /** Dados pessoais minimizados: registra-se apenas que mudaram. */
    private const MASKED = ['birthdate', 'cpf'];

    private const HASHED_FIELDS = [
        'user_id', 'user_name', 'user_role', 'on_behalf_of_id', 'store_id', 'action', 'module', 'entity_type', 'entity_id',
        'description', 'old_values', 'new_values', 'result', 'critical', 'reason', 'ip', 'user_agent', 'metadata', 'created_at',
    ];

    /**
     * @param  array{entity?: Model|null, entity_type?: string|null, entity_id?: string|int|null, old?: array|null, new?: array|null,
     *     result?: string, description?: string|null, reason?: string|null, store_id?: int|null, critical?: bool,
     *     metadata?: array|null, user?: User|null, on_behalf_of?: User|null}  $data
     */
    public function log(string $action, string $module, array $data = []): AuditLog
    {
        $user = array_key_exists('user', $data) ? $data['user'] : Auth::user();
        $entity = $data['entity'] ?? null;

        $row = [
            'user_id' => $user?->id,
            'user_name' => $user ? Str::limit("{$user->name} <{$user->email}>", 117) : null,
            'user_role' => $user?->roleLabel(),
            'on_behalf_of_id' => $data['on_behalf_of']?->id ?? null,
            'store_id' => $data['store_id'] ?? $this->storeOf($entity),
            'action' => $action,
            'module' => $module,
            'entity_type' => $data['entity_type'] ?? ($entity ? class_basename($entity) : null),
            'entity_id' => isset($data['entity_id']) ? (string) $data['entity_id'] : ($entity?->getKey() !== null ? (string) $entity->getKey() : null),
            'description' => isset($data['description']) ? Str::limit($data['description'], 252) : null,
            'old_values' => $this->sanitize($data['old'] ?? null),
            'new_values' => $this->sanitize($data['new'] ?? null),
            'result' => $data['result'] ?? 'success',
            'critical' => (bool) ($data['critical'] ?? false),
            'reason' => isset($data['reason']) ? Str::limit($data['reason'], 252) : null,
            'ip' => $this->viaConsole() ? null : Request::ip(),
            'user_agent' => $this->viaConsole() ? 'console' : Str::limit((string) Request::userAgent(), 252),
            'metadata' => $this->sanitize($data['metadata'] ?? null),
            'created_at' => now()->format('Y-m-d H:i:s.u'),
        ];

        return DB::transaction(function () use ($row) {
            $prev = AuditLog::query()->latest('id')->lockForUpdate()->value('hash');
            $row['prev_hash'] = $prev;
            $row['hash'] = $this->hash($prev, $row);

            return AuditLog::query()->create($row);
        });
    }

    /** Auditoria automática de models (criação, edição, exclusão). */
    public function model(string $event, Model $model, string $module): void
    {
        if ($event === 'updated') {
            $changes = collect($model->getChanges())->except(['updated_at'])->all();
            if ($changes === []) {
                return;
            }
            $old = array_intersect_key($model->getOriginal(), $changes);
            $new = $changes;
        } else {
            $old = $event === 'deleted' ? $model->getAttributes() : null;
            $new = $event === 'created' ? $model->getAttributes() : null;
        }

        $this->log("{$module}.".['created' => 'created', 'updated' => 'updated', 'deleted' => 'deleted'][$event], $module, [
            'entity' => $model, 'old' => $old, 'new' => $new,
            'description' => class_basename($model).' '.['created' => 'criado', 'updated' => 'alterado', 'deleted' => 'excluído'][$event],
        ]);
    }

    /**
     * Recalcula toda a cadeia. Retorna o ID do primeiro registro inválido ou null se íntegra.
     */
    public function verify(): ?int
    {
        $prev = null;
        foreach (AuditLog::query()->orderBy('id')->lazy(500) as $log) {
            $row = [];
            foreach (self::HASHED_FIELDS as $f) {
                $row[$f] = $f === 'created_at' ? $log->getRawOriginal('created_at') : $log->getAttribute($f);
            }
            if ($log->prev_hash !== $prev || ! hash_equals($log->hash, $this->hash($prev, $row))) {
                return $log->id;
            }
            $prev = $log->hash;
        }

        return null;
    }

    private function viaConsole(): bool
    {
        return app()->runningInConsole() && ! app()->runningUnitTests();
    }

    /** Loja relacionada à entidade (direta ou via pedido/produto). */
    private function storeOf(?Model $entity): ?int
    {
        if ($entity === null) {
            return null;
        }
        $attrs = $entity->getAttributes();
        $id = $attrs['store_id'] ?? null;
        if ($id === null && ! empty($attrs['order_id'])) {
            $id = Order::query()->whereKey($attrs['order_id'])->value('store_id');
        }
        if ($id === null && ! empty($attrs['product_id'])) {
            $id = Product::query()->whereKey($attrs['product_id'])->value('store_id');
        }

        return $id !== null ? (int) $id : null;
    }

    private function hash(?string $prev, array $row): string
    {
        $payload = [];
        foreach (self::HASHED_FIELDS as $f) {
            $v = $row[$f] ?? null;
            if ($f === 'created_at') {
                $v = substr(str_pad((string) $v, 26, '0'), 0, 19); // precisão de segundos (portável entre bancos)
            } elseif (is_bool($v)) {
                $v = $v ? 1 : 0;
            } elseif (is_array($v)) {
                $v = $this->canonical($v);
            } elseif ($v !== null) {
                $v = (string) $v;
            }
            $payload[$f] = $v;
        }

        return hash_hmac('sha256', ($prev ?? '').'|'.json_encode($payload, JSON_UNESCAPED_UNICODE), $this->key());
    }

    private function canonical(array $v): string
    {
        ksort($v);

        return json_encode(array_map(fn ($x) => is_array($x) ? $this->canonical($x) : (is_scalar($x) || $x === null ? (string) $x : json_encode($x)), $v), JSON_UNESCAPED_UNICODE);
    }

    private function key(): string
    {
        return hash_hmac('sha256', 'audit-chain', (string) config('app.key'));
    }

    private function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }
        $clean = [];
        foreach ($values as $k => $v) {
            if (in_array($k, self::SECRET, true)) {
                continue;
            }
            if (in_array($k, self::MASKED, true)) {
                $clean[$k] = $v === null ? null : '[protegido]';

                continue;
            }
            if ($v instanceof \BackedEnum) {
                $v = $v->value;
            } elseif ($v instanceof \DateTimeInterface) {
                $v = $v->format('Y-m-d H:i:s');
            } elseif (is_array($v)) {
                $v = $this->sanitize($v);
            } elseif (is_string($v) && strlen($v) > 2000) {
                $v = Str::limit($v, 2000);
            }
            $clean[$k] = $v;
        }

        return $clean;
    }
}
