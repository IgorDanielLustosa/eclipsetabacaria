<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SettingsRequest;
use App\Models\SiteSetting;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Configurações da loja ativa (operação de pedidos) e, para a loja principal,
 * as informações institucionais exibidas no site público.
 */
class SettingsController extends AdminController
{
    public function edit(): Response
    {
        $this->requirePermission('settings.view');
        $store = $this->currentStore();

        return $this->page('Admin/Settings', [
            'store' => $store->only(['id', 'name', 'is_primary', 'accepts_delivery', 'accepts_pickup', 'is_open', 'address', 'phone',
                'opening_hours', 'prep_time_minutes', 'delivery_time_text', 'min_order_value']),
            'site' => $store->is_primary ? SiteSetting::current()->toPublicArray() : null,
            'canEdit' => $this->can('settings.update'),
        ], 'Configurações');
    }

    public function updateStore(Request $request): RedirectResponse
    {
        $this->requirePermission('settings.update');
        $data = $request->validate([
            'accepts_delivery' => ['boolean'], 'accepts_pickup' => ['boolean'], 'is_open' => ['boolean'],
            'address' => ['nullable', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:20'],
            'opening_hours' => ['nullable', 'string', 'max:255'], 'prep_time_minutes' => ['required', 'integer', 'min:0', 'max:600'],
            'delivery_time_text' => ['nullable', 'string', 'max:80'], 'min_order_value' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);
        $this->currentStore()->update($data);

        return back()->with('success', 'Configurações da loja atualizadas.');
    }

    /** Informações públicas do site: somente quem pode editar a loja principal. */
    public function updateSite(SettingsRequest $request): RedirectResponse
    {
        abort_unless($this->user()->hasPermission('settings.update', Store::primary()->id), 403);
        SiteSetting::query()->findOrFail(1)->update($request->settings());

        return back()->with('success', 'Informações do site atualizadas.');
    }
}
