<?php

namespace App\Http\Controllers\Shop;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Pedidos do próprio cliente. Toda consulta é filtrada pelo usuário autenticado (anti-IDOR). */
class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = $request->user()->orders()->latest()->paginate(15)
            ->through(fn (Order $o) => [
                'public_id' => $o->public_id, 'number' => $o->id, 'status' => $o->status->value, 'status_label' => $o->status->label(),
                'total' => (float) $o->total, 'fulfillment' => $o->fulfillment->label(), 'created_at' => $o->created_at->toIso8601String(),
            ]);
        $meta = ['title' => 'Meus pedidos | ECLIPSE', 'description' => ''];

        return Inertia::render('Shop/Orders', ['orders' => $orders, 'meta' => $meta])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404); // não revela pedidos de terceiros
        $order->load(['items', 'history', 'payment', 'delivery', 'store', 'review']);
        $meta = ['title' => "Pedido #{$order->id} | ECLIPSE", 'description' => ''];

        return Inertia::render('Shop/OrderShow', [
            'order' => (new OrderResource($order))->forCustomer()->resolve(),
            'meta' => $meta,
        ])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $orders->cancel($order, $request->user(), 'Cancelado pelo cliente', byCustomer: true);

        return back()->with('success', 'Pedido cancelado.');
    }

    public function review(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        if (! in_array($order->status, [OrderStatus::Delivered, OrderStatus::PickedUp], true) || $order->review()->exists()) {
            throw ValidationException::withMessages(['rating' => 'Este pedido não pode ser avaliado.']);
        }
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:500']]);
        $review = $order->review()->make($data);
        $review->forceFill(['user_id' => $request->user()->id])->save();

        return back()->with('success', 'Obrigado pela avaliação!');
    }
}
