<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show(Request $request): Response
    {
        $meta = ['title' => 'Carrinho | ECLIPSE', 'description' => ''];

        return Inertia::render('Shop/Cart', ['cart' => $this->cart->summary($request->user()), 'meta' => $meta])
            ->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Somente identificadores e quantidade são aceitos; preço nunca vem do navegador.
        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'variation_id' => ['nullable', 'integer'],
            'addon_ids' => ['nullable', 'array', 'max:20'],
            'addon_ids.*' => ['integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);
        $this->cart->add($request->user(), $data);

        return back()->with('success', 'Produto adicionado ao carrinho.');
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.CartService::MAX_QUANTITY]]);
        $this->cart->updateQuantity($request->user(), $item->id, $data['quantity']);

        return back();
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $this->cart->remove($request->user(), $item->id);

        return back();
    }

    public function coupon(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]*$/']]);
        $this->cart->applyCoupon($request->user(), $data['code'] ?? null);

        return back()->with('success', ($data['code'] ?? null) ? 'Cupom aplicado.' : 'Cupom removido.');
    }
}
