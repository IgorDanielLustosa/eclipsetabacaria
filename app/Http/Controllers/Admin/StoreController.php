<?php

namespace App\Http\Controllers\Admin;

use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/** Lojas da plataforma (Super Administrador / stores.manage global). */
class StoreController extends AdminController
{
    public function index(): Response
    {
        $this->authorizeGlobal('stores.view');

        return $this->page('Admin/Stores', [
            'stores' => Store::query()->withCount(['products', 'zones'])->orderByDesc('is_primary')->orderBy('name')->get(),
            'canManage' => $this->user()->hasPermission('stores.manage', null),
        ], 'Lojas');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeGlobal('stores.manage');
        Store::query()->create($this->validated($request));

        return back()->with('success', 'Loja criada. Vincule um proprietário em Usuários.');
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        $this->authorizeGlobal('stores.manage');
        $data = $this->validated($request, $store);
        if ($store->is_primary && ! $data['active']) {
            return back()->withErrors(['active' => 'A loja principal não pode ser desativada.']);
        }
        $store->update($data);

        return back()->with('success', 'Loja atualizada.');
    }

    private function authorizeGlobal(string $permission): void
    {
        abort_unless($this->user()->isSuperAdmin() && $this->user()->hasPermission($permission, null), 403);
    }

    private function validated(Request $request, ?Store $store = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'regex:/^[a-z0-9-]{2,80}$/', Rule::unique('stores', 'slug')->ignore($store?->id)],
            'active' => ['required', 'boolean'],
        ]);
    }
}
