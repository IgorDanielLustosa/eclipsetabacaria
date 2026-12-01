<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Base do painel: toda leitura/escrita é restrita à loja ativa validada no servidor.
 * Registros de outra loja respondem 404 (não revelam existência — anti-IDOR).
 */
abstract class AdminController extends Controller
{
    protected function user(): User
    {
        return request()->user();
    }

    protected function currentStore(): Store
    {
        $store = app(StoreContext::class)->current($this->user());
        abort_if($store === null, 403, 'Você não está vinculado a nenhuma loja.');

        return $store;
    }

    protected function can(string $permission): bool
    {
        return $this->user()->hasPermission($permission, $this->currentStore()->id);
    }

    protected function requirePermission(string ...$permissions): void
    {
        foreach ($permissions as $p) {
            if ($this->can($p)) {
                return;
            }
        }
        abort(403, 'Você não tem permissão para esta ação.');
    }

    /** Garante que o registro pertence à loja ativa. */
    protected function ensureInStore(Model $model, string $column = 'store_id'): void
    {
        abort_unless((int) $model->getAttribute($column) === $this->currentStore()->id, 404);
    }

    protected function scoped(Builder $query, string $column = 'store_id'): Builder
    {
        return $query->where($column, $this->currentStore()->id);
    }

    protected function page(string $component, array $props, string $title): Response
    {
        $meta = ['title' => "{$title} | Painel ECLIPSE", 'description' => ''];

        return Inertia::render($component, [...$props, 'meta' => $meta])->withViewData(['meta' => $meta, 'noindex' => true]);
    }
}
