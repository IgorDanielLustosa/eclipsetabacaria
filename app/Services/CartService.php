<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Carrinho e precificação. Todos os valores são recalculados no servidor a partir do banco;
 * preços, descontos e totais enviados pelo navegador são ignorados.
 */
class CartService
{
    public const MAX_QUANTITY = 50;

    public function cartFor(User $user): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $user->id]);
    }

    /**
     * @param  array{product_id: string, variation_id?: int|null, addon_ids?: array<int>, quantity: int, notes?: string|null}  $data
     */
    public function add(User $user, array $data): void
    {
        $product = Product::query()->visible()->with(['variations', 'addons'])->find($data['product_id']);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'Produto indisponível.']);
        }
        [$variationId, $addonIds] = $this->validateOptions($product, $data['variation_id'] ?? null, $data['addon_ids'] ?? []);

        $cart = $this->cartFor($user);
        if ($cart->store_id && $cart->store_id !== $product->store_id && $cart->items()->exists()) {
            throw ValidationException::withMessages(['product_id' => 'Seu carrinho tem produtos de outra loja. Finalize ou esvazie o carrinho antes.']);
        }
        $cart->store_id = $product->store_id;
        $cart->save();

        $item = $cart->items()->where('product_id', $product->id)->where('variation_id', $variationId)->get()
            ->first(fn (CartItem $i) => $this->sameAddons($i->addon_ids ?? [], $addonIds) && $i->notes === ($data['notes'] ?? null));
        $qty = min(self::MAX_QUANTITY, (int) $data['quantity'] + ($item?->quantity ?? 0));

        if ($item) {
            $item->update(['quantity' => $qty]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id, 'variation_id' => $variationId, 'addon_ids' => $addonIds,
                'quantity' => $qty, 'notes' => $data['notes'] ?? null,
            ]);
        }
    }

    public function updateQuantity(User $user, int $itemId, int $quantity): void
    {
        $item = $this->cartFor($user)->items()->findOrFail($itemId); // escopo do próprio carrinho (anti-IDOR)
        $quantity <= 0 ? $item->delete() : $item->update(['quantity' => min(self::MAX_QUANTITY, $quantity)]);
    }

    public function remove(User $user, int $itemId): void
    {
        $this->cartFor($user)->items()->findOrFail($itemId)->delete();
    }

    public function applyCoupon(User $user, ?string $code): void
    {
        $cart = $this->cartFor($user);
        $code = $code ? mb_strtoupper(trim($code)) : null;
        if ($code) {
            $summary = $this->summary($user);
            $coupon = Coupon::query()->where('code', $code)->first();
            $reason = $coupon ? $coupon->unavailableReason((int) $cart->store_id, $summary['subtotal']) : 'Cupom inválido.';
            if ($reason) {
                throw ValidationException::withMessages(['coupon' => $reason]);
            }
        }
        $cart->update(['coupon_code' => $code]);
    }

    public function clear(User $user): void
    {
        $cart = $this->cartFor($user);
        $cart->items()->delete();
        $cart->update(['coupon_code' => null, 'store_id' => null]);
    }

    /**
     * Resumo calculado no servidor.
     *
     * @return array{store_id: int|null, items: list<array<string, mixed>>, subtotal: float, discount: float,
     *     coupon: string|null, coupon_error: string|null, has_errors: bool, count: int}
     */
    public function summary(User $user): array
    {
        $cart = $this->cartFor($user)->load(['items.product' => fn ($q) => $q->with(['variations', 'addons'])]);
        $lines = [];
        $subtotal = 0.0;
        $hasErrors = false;

        foreach ($cart->items as $item) {
            $line = $this->priceLine($item);
            $hasErrors = $hasErrors || $line['error'] !== null;
            $subtotal += $line['error'] ? 0 : $line['line_total'];
            $lines[] = $line;
        }
        $subtotal = round($subtotal, 2);

        $discount = 0.0;
        $couponError = null;
        if ($cart->coupon_code) {
            $coupon = Coupon::query()->where('code', $cart->coupon_code)->first();
            $couponError = $coupon ? $coupon->unavailableReason((int) $cart->store_id, $subtotal) : 'Cupom inválido.';
            $discount = $couponError ? 0.0 : $coupon->discountFor($subtotal);
        }

        return [
            'store_id' => $cart->store_id, 'items' => $lines, 'subtotal' => $subtotal, 'discount' => $discount,
            'coupon' => $cart->coupon_code, 'coupon_error' => $couponError, 'has_errors' => $hasErrors,
            'count' => (int) $cart->items->sum('quantity'),
        ];
    }

    /** @return array<string, mixed> */
    public function priceLine(CartItem $item): array
    {
        $product = $item->product;
        $error = null;
        $variation = null;
        $addons = collect();

        if (! $product || ! $product->isPubliclyVisible()) {
            $error = 'Produto indisponível.';
        } else {
            $variation = $item->variation_id ? $product->variations->firstWhere('id', $item->variation_id) : null;
            if ($item->variation_id && (! $variation || ! $variation->active)) {
                $error = 'Variação indisponível.';
            } elseif (! $item->variation_id && $product->variations->where('active', true)->isNotEmpty()) {
                $error = 'Escolha uma variação.';
            }
            $addons = $product->addons->whereIn('id', $item->addon_ids ?? [])->where('active', true)->values();
            if ($addons->count() !== count($item->addon_ids ?? [])) {
                $error ??= 'Adicional indisponível.';
            }
            $stock = $variation?->stock ?? $product->stock;
            if ($stock !== null && $item->quantity > $stock) {
                $error ??= $stock > 0 ? "Apenas {$stock} em estoque." : 'Produto esgotado.';
            }
        }

        $unit = round((float) ($variation?->price ?? $product?->price ?? 0) + (float) $addons->sum('price'), 2);

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'name' => $product?->name ?? 'Produto removido',
            'slug' => $product?->slug,
            'image' => $product?->imageUrl(),
            'variation' => $variation?->name,
            'variation_id' => $variation?->id,
            'addons' => $addons->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'price' => (float) $a->price])->all(),
            'quantity' => $item->quantity,
            'notes' => $item->notes,
            'unit_price' => $unit,
            'line_total' => round($unit * $item->quantity, 2),
            'error' => $error,
        ];
    }

    /** @return array{0: int|null, 1: list<int>} */
    private function validateOptions(Product $product, mixed $variationId, array $addonIds): array
    {
        $activeVariations = $product->variations->where('active', true);
        if ($activeVariations->isNotEmpty()) {
            if (! $variationId || ! $activeVariations->contains('id', (int) $variationId)) {
                throw ValidationException::withMessages(['variation_id' => 'Escolha uma variação válida.']);
            }
        } else {
            $variationId = null;
        }
        $addonIds = array_values(array_unique(array_map('intval', $addonIds)));
        $valid = $product->addons->where('active', true)->pluck('id')->all();
        if (array_diff($addonIds, $valid)) {
            throw ValidationException::withMessages(['addon_ids' => 'Adicional inválido.']);
        }
        sort($addonIds);

        return [$variationId ? (int) $variationId : null, $addonIds];
    }

    private function sameAddons(array $a, array $b): bool
    {
        sort($a);
        sort($b);

        return $a === $b;
    }
}
