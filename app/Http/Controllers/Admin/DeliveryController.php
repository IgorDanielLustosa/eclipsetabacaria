<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Resources\OrderResource;
use App\Models\Delivery;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Entregas. Entregador vê somente as entregas atribuídas a ele;
 * quem tem deliveries.manage vê todas as entregas da loja.
 */
class DeliveryController extends AdminController
{
    public function index(): Response
    {
        $manage = $this->can('deliveries.manage');
        $query = Order::query()->where('store_id', $this->currentStore()->id)->where('fulfillment', 'delivery')
            ->with(['items', 'customer:id,name,phone', 'payment', 'store', 'delivery.courier:id,name']);
        if (! $manage) {
            $query->whereHas('delivery', fn ($q) => $q->where('courier_id', $this->user()->id));
        }

        $active = (clone $query)->whereIn('status', ['awaiting_courier', 'courier_assigned', 'collected', 'in_transit'])->oldest()->limit(100)->get();
        $history = (clone $query)->where('status', 'delivered')->latest()->limit(30)->get();
        $map = fn (Order $o) => [...(new OrderResource($o))->forCourier()->resolve(), 'courier' => $o->delivery?->courier?->name];

        return $this->page('Admin/Deliveries', [
            'active' => $active->map($map), 'history' => $history->map($map), 'manage' => $manage,
        ], 'Entregas');
    }

    public function update(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        $this->ensureInStore($order);
        $data = $request->validate(['status' => ['required', Rule::in(['collected', 'in_transit', 'delivered'])]]);
        $service->transition($order, OrderStatus::from($data['status']), $this->user());

        return back()->with('success', 'Entrega atualizada.');
    }

    public function occurrence(Request $request, Order $order): RedirectResponse
    {
        $this->ensureInStore($order);
        $delivery = Delivery::query()->where('order_id', $order->id)->firstOrFail();
        abort_unless($delivery->courier_id === $this->user()->id || $this->can('deliveries.manage'), 403);
        $data = $request->validate(['occurrence' => ['required', 'string', 'max:255']]);
        $delivery->forceFill(['occurrence' => $data['occurrence']])->save();

        return back()->with('success', 'Ocorrência registrada.');
    }
}
