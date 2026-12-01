<?php

namespace App\Http\Controllers\Shop;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\Store;
use App\Services\CartService;
use App\Services\Notifier;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart, private OrderService $orders) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $summary = $this->cart->summary($user);
        if ($summary['items'] === []) {
            return redirect()->route('cart.show');
        }
        $store = Store::query()->find($summary['store_id']);
        $meta = ['title' => 'Finalizar pedido | ECLIPSE', 'description' => ''];

        return Inertia::render('Shop/Checkout', [
            'cart' => $summary,
            'store' => $store?->publicInfo(),
            'addresses' => $user->addresses()->with('zone:id,name,fee,eta,active,store_id')->get()
                ->map(fn ($a) => [
                    'id' => $a->id, 'label' => $a->label, 'line' => "{$a->street}, {$a->number}".($a->complement ? " - {$a->complement}" : ''),
                    'neighborhood' => $a->zone?->name, 'fee' => $a->zone?->fee, 'eta' => $a->zone?->eta,
                    'served' => (bool) ($a->zone?->active && (int) $a->zone?->store_id === (int) $summary['store_id']),
                ]),
            'zones' => DeliveryZone::query()->where('store_id', $summary['store_id'])->where('active', true)->ordered()->get(['id', 'name', 'fee', 'eta']),
            'paymentMethods' => PaymentMethod::options(),
            'meta' => $meta,
        ])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fulfillment' => ['required', Rule::in(['delivery', 'pickup'])],
            'address_id' => ['nullable', 'required_if:fulfillment,delivery', 'integer'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'change_for' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        // user_id, preços, taxas e totais NÃO são aceitos do navegador: o serviço usa o usuário autenticado.
        $order = $this->orders->placeFromCart($request->user(), $data);
        app(Notifier::class)->orderPlaced($order); // enviado após a resposta; falha só gera log

        return redirect()->route('orders.show', $order)->with('success', "Pedido #{$order->id} enviado! Acompanhe o status por aqui.");
    }
}
