<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\Notifier;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class OrderController extends AdminController
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): Response
    {
        $f = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'q' => ['nullable', 'string', 'max:60'],
        ]);
        $orders = $this->scoped(Order::query())->with('customer:id,name')
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['q'] ?? null, fn ($q, $term) => ctype_digit($term)
                ? $q->whereKey((int) $term)
                : $q->whereHas('customer', fn ($c) => $c->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->latest()->paginate(25)->withQueryString()
            ->through(fn (Order $o) => [
                'public_id' => $o->public_id, 'number' => $o->id, 'customer' => $o->customer?->name, 'status' => $o->status->value,
                'status_label' => $o->status->label(), 'fulfillment' => $o->fulfillment->label(), 'total' => (float) $o->total,
                'created_at' => $o->created_at->toIso8601String(),
            ]);

        return $this->page('Admin/Orders/Index', [
            'orders' => $orders, 'filters' => ['status' => $f['status'] ?? null, 'q' => $f['q'] ?? ''],
            'statuses' => OrderStatus::options(),
        ], 'Pedidos');
    }

    public function show(Order $order): Response
    {
        $this->ensureInStore($order);
        $order->load(['items', 'history', 'payment', 'delivery.courier', 'store', 'customer', 'review']);
        $couriers = $this->can('deliveries.assign')
            ? User::query()->whereHas('roles', fn ($q) => $q->where('slug', 'courier')->where('role_user.store_id', $order->store_id))
                ->where('status', 'active')->orderBy('name')->get(['id', 'name'])
            : [];

        return $this->page('Admin/Orders/Show', [
            'order' => (new OrderResource($order))->resolve(),
            'statuses' => OrderStatus::options(),
            'couriers' => $couriers,
            'abilities' => [
                'update' => $this->can('orders.update') || $this->can('kitchen.update'),
                'cancel' => $this->can('orders.cancel'),
                'assign' => $this->can('deliveries.assign'),
                'pay' => $this->can('finance.manage') || $this->can('orders.manage'),
                'refund' => $this->can('orders.refund') || $this->can('finance.refund'),
            ],
        ], "Pedido #{$order->id}");
    }

    public function transition(Request $request, Order $order): RedirectResponse
    {
        $this->ensureInStore($order);
        $data = $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)], 'note' => ['nullable', 'string', 'max:255']]);
        $this->orders->transition($order, OrderStatus::from($data['status']), $this->user(), $data['note'] ?? null);

        return back()->with('success', 'Status atualizado.');
    }

    public function assign(Request $request, Order $order): RedirectResponse
    {
        $this->ensureInStore($order);
        $data = $request->validate(['courier_id' => ['required', 'integer']]);
        $this->orders->assignCourier($order, User::query()->findOrFail($data['courier_id']), $this->user());

        return back()->with('success', 'Entregador atribuído.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->ensureInStore($order);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->orders->cancel($order, $this->user(), $data['reason'], byCustomer: false);

        return back()->with('success', 'Pedido cancelado.');
    }

    public function pay(Order $order): RedirectResponse
    {
        $this->ensureInStore($order);
        $this->orders->markPaid($order, $this->user());

        return back()->with('success', 'Pagamento registrado.');
    }

    public function refund(Request $request, Order $order): RedirectResponse
    {
        $this->ensureInStore($order);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->orders->refund($order, $this->user(), $data['reason']);

        return back()->with('success', 'Reembolso registrado.');
    }

    /** Pedido manual (atendimento): sempre para um cliente cadastrado, verificado e maior de idade. */
    public function create(): Response
    {
        $this->requirePermission('orders.create');

        return $this->page('Admin/Orders/Create', [
            'products' => Product::query()->visible()->where('store_id', $this->currentStore()->id)
                ->with(['variations' => fn ($q) => $q->where('active', true), 'addons' => fn ($q) => $q->where('active', true)])
                ->orderBy('name')->get()->map(fn ($p) => [
                    'id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price,
                    'variations' => $p->variations->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'price' => (float) $v->price]),
                ]),
            'paymentMethods' => PaymentMethod::options(),
        ], 'Novo pedido');
    }

    public function store(Request $request, CartService $cart): RedirectResponse
    {
        $this->requirePermission('orders.create');
        $data = $request->validate([
            'customer_email' => ['required', 'email'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.variation_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $customer = User::query()->where('email', mb_strtolower($data['customer_email']))->first();
        if (! $customer || ! $customer->isEligibleCustomer()) {
            throw ValidationException::withMessages(['customer_email' => 'Cliente não encontrado ou não habilitado (cadastro verificado e 18+ obrigatórios).']);
        }
        foreach ($data['items'] as $item) {
            $product = Product::query()->visible()->where('store_id', $this->currentStore()->id)->find($item['product_id']);
            if (! $product) {
                throw ValidationException::withMessages(['items' => 'Produto inválido para esta loja.']);
            }
        }

        // Usa um carrinho temporário do cliente (restaurado ao final) para reaproveitar toda a precificação do servidor.
        $order = DB::transaction(function () use ($customer, $cart, $data) {
            $c = $cart->cartFor($customer);
            $backup = $c->items()->get()->map->replicate();
            $backupStore = $c->store_id;
            $cart->clear($customer);
            foreach ($data['items'] as $item) {
                $cart->add($customer, ['product_id' => $item['product_id'], 'variation_id' => $item['variation_id'] ?? null, 'quantity' => $item['quantity']]);
            }
            $order = $this->orders->placeFromCart($customer, ['fulfillment' => 'pickup', 'payment_method' => $data['payment_method'], 'notes' => $data['notes'] ?? null], $this->user());
            $c->refresh();
            foreach ($backup as $b) {
                $c->items()->save($b);
            }
            $c->update(['store_id' => $backup->isEmpty() ? null : $backupStore]);

            return $order;
        });

        app(Notifier::class)->orderPlaced($order);

        return redirect()->route('admin.orders.show', $order)->with('success', "Pedido #{$order->id} registrado.");
    }
}
