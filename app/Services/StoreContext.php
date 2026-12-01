<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Loja ativa no painel. O ID vem da sessão, mas é sempre revalidado contra os vínculos
 * do usuário no servidor (nunca se confia em store_id enviado pelo navegador).
 */
class StoreContext
{
    private const SESSION_KEY = 'admin_store_id';

    /** @return Collection<int, Store> */
    public function available(User $user): Collection
    {
        $query = Store::query()->orderByDesc('is_primary')->orderBy('name');
        if (! $user->isSuperAdmin()) {
            $query->whereIn('id', $user->storeIds());
        }

        return $query->get(['id', 'name', 'slug', 'active', 'is_primary']);
    }

    public function current(User $user): ?Store
    {
        $stores = $this->available($user);
        $chosen = $stores->firstWhere('id', session(self::SESSION_KEY)) ?? $stores->first();

        // Modelo completo (a listagem carrega só colunas resumidas).
        return $chosen ? Store::query()->find($chosen->id) : null;
    }

    public function id(User $user): ?int
    {
        return $this->current($user)?->id;
    }

    /** Troca a loja ativa; retorna false se o usuário não tem vínculo com ela. */
    public function switch(User $user, int $storeId): bool
    {
        if (! $this->available($user)->contains('id', $storeId)) {
            return false;
        }
        session([self::SESSION_KEY => $storeId]);

        return true;
    }
}
