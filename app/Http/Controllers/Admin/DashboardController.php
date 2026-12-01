<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Product;
use App\Services\StoreContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** Visão geral: cada indicador só é calculado se o usuário tem a permissão correspondente. */
class DashboardController extends AdminController
{
    public function __invoke(): Response
    {
        $store = $this->currentStore();
        $today = now()->startOfDay();
        $cards = [];

        if ($this->can('orders.view')) {
            $orders = Order::query()->where('store_id', $store->id);
            $cards['orders_open'] = (clone $orders)->whereNotIn('status', ['delivered', 'picked_up', 'cancelled'])->count();
            $cards['orders_today'] = (clone $orders)->where('created_at', '>=', $today)->count();
            $cards['orders_pending'] = (clone $orders)->where('status', OrderStatus::Pending->value)->count();
        }
        if ($this->can('finance.view')) {
            $cards['revenue_today'] = (float) Order::query()->where('store_id', $store->id)->where('created_at', '>=', $today)
                ->where('status', '!=', 'cancelled')->sum('total');
        }
        if ($this->can('kitchen.view')) {
            $cards['kitchen_queue'] = Order::query()->where('store_id', $store->id)->whereIn('status', ['confirmed', 'preparing'])->count();
        }
        if ($this->can('deliveries.view')) {
            $cards['my_deliveries'] = Delivery::query()->where('courier_id', $this->user()->id)->whereNull('delivered_at')->count();
        }
        if ($this->can('products.view')) {
            $cards['products'] = Product::query()->where('store_id', $store->id)->count();
            $cards['low_stock'] = Product::query()->where('store_id', $store->id)->whereNotNull('stock')->where('stock', '<=', 3)->count();
        }
        if ($this->can('messages.view')) {
            $cards['unread_messages'] = ContactMessage::query()->where('read', false)->count();
        }
        if ($this->can('audit.view')) {
            $cards['security_events'] = AuditLog::query()->visibleTo($this->user())->where('created_at', '>=', $today)
                ->whereIn('result', ['failure', 'denied'])->count();
        }

        return $this->page('Admin/Dashboard', ['cards' => $cards], 'Visão geral');
    }

    public function switchStore(Request $request, StoreContext $context): RedirectResponse
    {
        $data = $request->validate(['store_id' => ['required', 'integer']]);
        abort_unless($context->switch($request->user(), (int) $data['store_id']), 403);

        return redirect()->route('admin.index')->with('success', 'Loja alterada.');
    }
}
