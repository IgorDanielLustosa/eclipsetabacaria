<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\DeliveryZoneRequest;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/** Regiões de entrega (bairros, taxas e prazos) da loja ativa. */
class DeliveryZoneController extends AdminController
{
    public function index(): Response
    {
        $this->requirePermission('deliveries.manage', 'settings.view');

        return $this->page('Admin/Zones', [
            'zones' => $this->scoped(DeliveryZone::query())->ordered()->get(),
            'canEdit' => $this->can('deliveries.manage'),
        ], 'Regiões de entrega');
    }

    public function store(DeliveryZoneRequest $request): RedirectResponse
    {
        $this->requirePermission('deliveries.manage');
        DeliveryZone::create([...$request->validated(), 'store_id' => $this->currentStore()->id,
            'sort_order' => $this->scoped(DeliveryZone::query())->count()]);

        return back()->with('success', 'Região adicionada.');
    }

    public function update(DeliveryZoneRequest $request, DeliveryZone $zone): RedirectResponse
    {
        $this->requirePermission('deliveries.manage');
        $this->ensureInStore($zone);
        $zone->update($request->validated());

        return back()->with('success', 'Região atualizada.');
    }

    public function destroy(DeliveryZone $zone): RedirectResponse
    {
        $this->requirePermission('deliveries.manage');
        $this->ensureInStore($zone);
        $zone->delete();

        return back()->with('success', 'Região excluída.');
    }
}
