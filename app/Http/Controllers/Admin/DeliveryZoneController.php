<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeliveryZoneRequest;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;

class DeliveryZoneController extends Controller
{
    public function store(DeliveryZoneRequest $request): RedirectResponse
    {
        DeliveryZone::create([...$request->validated(), 'sort_order' => DeliveryZone::query()->count()]);

        return back()->with('success', 'Região adicionada.');
    }

    public function update(DeliveryZoneRequest $request, DeliveryZone $zone): RedirectResponse
    {
        $zone->update($request->validated());

        return back()->with('success', 'Região atualizada.');
    }

    public function destroy(DeliveryZone $zone): RedirectResponse
    {
        $zone->delete();

        return back()->with('success', 'Região excluída.');
    }
}
