<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/** Fila de produção: itens e observações, sem dados pessoais nem valores. */
class KitchenController extends AdminController
{
    public function index(): Response
    {
        $orders = $this->scoped(Order::query())->whereIn('status', ['confirmed', 'preparing'])
            ->with('items')->oldest()->limit(100)->get()
            ->map(fn (Order $o) => (new OrderResource($o))->forKitchen()->resolve());

        return $this->page('Admin/Kitchen', ['orders' => $orders], 'Fila de pedidos');
    }

    public function update(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        $this->ensureInStore($order);
        $data = $request->validate(['status' => ['required', Rule::in(['preparing', 'ready_for_pickup', 'awaiting_courier'])]]);
        $service->transition($order, OrderStatus::from($data['status']), $this->user());

        return back()->with('success', 'Status de preparo atualizado.');
    }
}
