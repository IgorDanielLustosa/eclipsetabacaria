<?php

namespace App\Services;

use App\Enums\Fulfillment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Criação de pedidos e máquina de estados. Toda regra de preço, estoque, cupom,
 * taxa, propriedade e transição é aplicada aqui, no servidor.
 */
class OrderService
{
    /**
     * Transições permitidas: de => [para => permissão exigida].
     * 'courier' = entregador atribuído ao pedido (deliveries.update) ou deliveries.manage.
     */
    private const TRANSITIONS = [
        'pending' => ['confirmed' => 'orders.update', 'cancelled' => 'orders.cancel'],
        'confirmed' => ['preparing' => 'kitchen', 'cancelled' => 'orders.cancel'],
        'preparing' => ['ready_for_pickup' => 'kitchen', 'awaiting_courier' => 'kitchen', 'cancelled' => 'orders.cancel'],
        'ready_for_pickup' => ['picked_up' => 'orders.update'],
        'awaiting_courier' => ['courier_assigned' => 'deliveries.assign'],
        'courier_assigned' => ['collected' => 'courier', 'awaiting_courier' => 'deliveries.assign'],
        'collected' => ['in_transit' => 'courier'],
        'in_transit' => ['delivered' => 'courier'],
    ];

    public function __construct(private CartService $cart, private AuditLogger $audit) {}

    /**
     * Fecha o pedido do carrinho do cliente.
     *
     * @param  array{fulfillment: string, address_id?: int|null, payment_method: string, change_for?: float|null, notes?: string|null}  $data
     */
    public function placeFromCart(User $customer, array $data, ?User $actor = null): Order
    {
        // Revalida tudo no servidor: conta ativa, e-mail verificado, 18+ (recalculado) e permissão.
        if (! $customer->isEligibleCustomer() || ! $customer->hasPermission('shop.purchase')) {
            throw new AuthorizationException('Conta não habilitada para compras.');
        }

        $summary = $this->cart->summary($customer);
        if ($summary['items'] === []) {
            throw ValidationException::withMessages(['cart' => 'Seu carrinho está vazio.']);
        }
        if ($summary['has_errors']) {
            throw ValidationException::withMessages(['cart' => 'Revise os itens indisponíveis do carrinho.']);
        }
        if ($summary['coupon_error']) {
            throw ValidationException::withMessages(['coupon' => $summary['coupon_error']]);
        }

        $store = Store::query()->whereKey($summary['store_id'])->where('active', true)->first();
        if (! $store || ! $store->is_open) {
            throw ValidationException::withMessages(['cart' => 'A loja não está recebendo pedidos no momento.']);
        }

        $fulfillment = Fulfillment::from($data['fulfillment']);
        if (($fulfillment === Fulfillment::Delivery && ! $store->accepts_delivery) || ($fulfillment === Fulfillment::Pickup && ! $store->accepts_pickup)) {
            throw ValidationException::withMessages(['fulfillment' => 'Modalidade indisponível nesta loja.']);
        }
        if ($summary['subtotal'] < (float) $store->min_order_value) {
            throw ValidationException::withMessages(['cart' => 'Pedido mínimo: R$ '.number_format((float) $store->min_order_value, 2, ',', '.')]);
        }

        $address = null;
        $fee = 0.0;
        if ($fulfillment === Fulfillment::Delivery) {
            // Endereço precisa pertencer ao cliente autenticado (anti-IDOR) e estar em região ativa da loja.
            $address = CustomerAddress::query()->where('user_id', $customer->id)->with('zone')->find($data['address_id'] ?? 0);
            if (! $address) {
                throw ValidationException::withMessages(['address_id' => 'Selecione um endereço de entrega.']);
            }
            if (! $address->zone || ! $address->zone->active || (int) $address->zone->store_id !== $store->id) {
                throw ValidationException::withMessages(['address_id' => 'Endereço fora da região atendida.']);
            }
            $fee = (float) ($address->zone->fee ?? 0);
        }

        $payment = PaymentMethod::from($data['payment_method']);

        return DB::transaction(function () use ($customer, $actor, $data, $summary, $store, $fulfillment, $address, $fee, $payment) {
            // Bloqueia linhas de estoque e revalida dentro da transação (evita venda acima do estoque).
            $productIds = array_column($summary['items'], 'product_id');
            $products = Product::query()->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
            $variations = ProductVariation::query()->whereIn('id', array_filter(array_column($summary['items'], 'variation_id')))
                ->lockForUpdate()->get()->keyBy('id');

            $needed = [];
            foreach ($summary['items'] as $line) {
                $key = $line['variation_id'] ? "v{$line['variation_id']}" : "p{$line['product_id']}";
                $needed[$key] = ($needed[$key] ?? 0) + $line['quantity'];
            }
            foreach ($needed as $key => $qty) {
                $row = $key[0] === 'v' ? $variations[(int) substr($key, 1)] : $products[substr($key, 1)];
                $stock = $key[0] === 'v' && $row->stock === null ? $products[$row->product_id]->stock : $row->stock;
                if ($stock !== null && $stock < $qty) {
                    throw ValidationException::withMessages(['cart' => 'Estoque insuficiente para um dos itens. Atualize o carrinho.']);
                }
            }

            $discount = 0.0;
            $coupon = null;
            if ($summary['coupon']) {
                $coupon = Coupon::query()->where('code', $summary['coupon'])->lockForUpdate()->first();
                $reason = $coupon?->unavailableReason($store->id, $summary['subtotal']) ?? 'Cupom inválido.';
                if ($coupon === null || $coupon->unavailableReason($store->id, $summary['subtotal'])) {
                    throw ValidationException::withMessages(['coupon' => $reason]);
                }
                $discount = $coupon->discountFor($summary['subtotal']);
                $coupon->increment('used_count');
            }

            $order = new Order;
            $order->forceFill([
                'public_id' => (string) Str::uuid(),
                'store_id' => $store->id,
                'user_id' => $customer->id, // sempre o cliente autenticado/validado no servidor
                'created_by' => $actor?->id,
                'status' => OrderStatus::Pending,
                'fulfillment' => $fulfillment,
                'address' => $address?->snapshot(),
                'delivery_zone_id' => $address?->delivery_zone_id,
                'subtotal' => $summary['subtotal'],
                'discount' => $discount,
                'delivery_fee' => $fee,
                'total' => round(max(0, $summary['subtotal'] - $discount) + $fee, 2),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'payment_method' => $payment,
                'notes' => $data['notes'] ?? null,
            ])->save();

            foreach ($summary['items'] as $line) {
                $order->items()->forceCreate([
                    'product_id' => $line['product_id'], 'variation_id' => $line['variation_id'],
                    'product_name' => $line['name'], 'variation_name' => $line['variation'], 'addons' => $line['addons'],
                    'unit_price' => $line['unit_price'], 'quantity' => $line['quantity'], 'line_total' => $line['line_total'],
                    'notes' => $line['notes'],
                ]);
            }
            foreach ($needed as $key => $qty) {
                if ($key[0] === 'v' && $variations[(int) substr($key, 1)]->stock !== null) {
                    $variations[(int) substr($key, 1)]->decrement('stock', $qty);
                } elseif ($key[0] === 'v' && $products[$variations[(int) substr($key, 1)]->product_id]->stock !== null) {
                    $products[$variations[(int) substr($key, 1)]->product_id]->decrement('stock', $qty);
                } elseif ($key[0] === 'p' && $products[substr($key, 1)]->stock !== null) {
                    $products[substr($key, 1)]->decrement('stock', $qty);
                }
            }

            $p = new Payment;
            $p->forceFill([
                'order_id' => $order->id, 'method' => $payment->value, 'status' => 'pending', 'amount' => $order->total,
                'change_for' => $payment === PaymentMethod::Cash ? ($data['change_for'] ?? null) : null,
            ])->save();
            if ($fulfillment === Fulfillment::Delivery) {
                (new Delivery)->forceFill(['order_id' => $order->id])->save();
            }
            $order->history()->forceCreate(['to_status' => OrderStatus::Pending->value, 'user_id' => ($actor ?? $customer)->id, 'note' => 'Pedido criado']);

            if ($actor && $actor->id !== $customer->id) {
                $this->audit->log('orders.created_for_customer', 'orders', [
                    'entity' => $order, 'on_behalf_of' => $customer, 'description' => "Pedido #{$order->id} registrado pela equipe",
                    'new' => ['total' => $order->total, 'fulfillment' => $fulfillment->value],
                ]);
            }

            $this->cart->clear($customer);

            return $order;
        });
    }

    /** Altera o status respeitando a máquina de estados, a modalidade e a permissão do ator. */
    public function transition(Order $order, OrderStatus $to, User $actor, ?string $note = null): void
    {
        $from = $order->status;
        $rule = self::TRANSITIONS[$from->value][$to->value] ?? null;
        $invalidForMode = ($to === OrderStatus::ReadyForPickup || $to === OrderStatus::PickedUp)
            ? $order->fulfillment !== Fulfillment::Pickup
            : (in_array($to, [OrderStatus::AwaitingCourier, OrderStatus::CourierAssigned, OrderStatus::Collected, OrderStatus::InTransit, OrderStatus::Delivered], true)
                && $order->fulfillment !== Fulfillment::Delivery);

        if ($rule === null || $invalidForMode) {
            $this->audit->log('orders.transition_rejected', 'orders', ['entity' => $order, 'result' => 'failure',
                'old' => ['status' => $from->value], 'new' => ['status' => $to->value]]);
            throw ValidationException::withMessages(['status' => "Transição inválida: {$from->label()} → {$to->label()}."]);
        }
        if ($to === OrderStatus::Cancelled) {
            $this->cancel($order, $actor, $note ?? '', false);

            return;
        }
        $this->authorizeRule($rule, $order, $actor);

        DB::transaction(function () use ($order, $from, $to, $actor, $note) {
            $order->forceFill(['status' => $to])->save();
            $order->history()->forceCreate(['from_status' => $from->value, 'to_status' => $to->value, 'user_id' => $actor->id, 'note' => $note]);
            $delivery = $order->delivery;
            if ($delivery && $to === OrderStatus::Collected) {
                $delivery->forceFill(['collected_at' => now()])->save();
            }
            if ($delivery && $to === OrderStatus::Delivered) {
                $delivery->forceFill(['delivered_at' => now()])->save();
            }
            if ($delivery && $to === OrderStatus::AwaitingCourier && $from === OrderStatus::CourierAssigned) {
                $delivery->forceFill(['courier_id' => null, 'assigned_at' => null])->save();
            }
        });
    }

    public function assignCourier(Order $order, User $courier, User $actor): void
    {
        $this->authorizeRule('deliveries.assign', $order, $actor);
        if ($order->status !== OrderStatus::AwaitingCourier && $order->status !== OrderStatus::CourierAssigned) {
            throw ValidationException::withMessages(['courier_id' => 'O pedido não está aguardando entregador.']);
        }
        // O entregador precisa estar vinculado à mesma loja e com conta ativa.
        if (! $courier->isActive() || ! $courier->roleAssignments()->contains(fn ($r) => $r->slug === 'courier' && $r->pivot->store_id === $order->store_id)) {
            throw ValidationException::withMessages(['courier_id' => 'Entregador inválido para esta loja.']);
        }
        DB::transaction(function () use ($order, $courier, $actor) {
            $from = $order->status;
            $order->delivery->forceFill(['courier_id' => $courier->id, 'assigned_at' => now()])->save();
            $order->forceFill(['status' => OrderStatus::CourierAssigned])->save();
            $order->history()->forceCreate(['from_status' => $from->value, 'to_status' => OrderStatus::CourierAssigned->value,
                'user_id' => $actor->id, 'note' => "Entregador: {$courier->name}"]);
        });
    }

    /** Cancelamento: equipe (orders.cancel) ou o próprio cliente enquanto aguarda confirmação. */
    public function cancel(Order $order, User $actor, string $reason, bool $byCustomer): void
    {
        if ($byCustomer) {
            if ($order->user_id !== $actor->id || $order->status !== OrderStatus::Pending) {
                throw new AuthorizationException('Este pedido não pode mais ser cancelado pelo cliente.');
            }
        } else {
            $this->authorizeRule('orders.cancel', $order, $actor);
            if (trim($reason) === '') {
                throw ValidationException::withMessages(['reason' => 'Informe o motivo do cancelamento.']);
            }
        }
        if (! $order->status->isCancellable()) {
            throw ValidationException::withMessages(['status' => 'Este pedido não pode mais ser cancelado.']);
        }

        DB::transaction(function () use ($order, $actor, $reason) {
            $from = $order->status;
            foreach ($order->items as $item) { // devolve estoque
                $variation = $item->variation_id ? ProductVariation::query()->lockForUpdate()->find($item->variation_id) : null;
                if ($variation && $variation->stock !== null) {
                    $variation->increment('stock', $item->quantity);
                } elseif ($item->product_id && ($product = Product::query()->lockForUpdate()->find($item->product_id)) && $product->stock !== null) {
                    $product->increment('stock', $item->quantity);
                }
            }
            if ($order->coupon_id) {
                Coupon::query()->whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
            }
            $order->forceFill(['status' => OrderStatus::Cancelled, 'cancel_reason' => $reason ?: 'Cancelado pelo cliente'])->save();
            $order->history()->forceCreate(['from_status' => $from->value, 'to_status' => OrderStatus::Cancelled->value,
                'user_id' => $actor->id, 'note' => $reason ?: 'Cancelado pelo cliente']);
            $this->audit->log('orders.cancelled', 'orders', ['entity' => $order, 'reason' => $reason ?: 'Cancelado pelo cliente',
                'old' => ['status' => $from->value], 'new' => ['status' => 'cancelled'], 'critical' => true]);
        });
    }

    public function markPaid(Order $order, User $actor): void
    {
        if (! $actor->hasPermission('finance.manage', $order->store_id) && ! $actor->hasPermission('orders.manage', $order->store_id)) {
            $this->deny($order, $actor, 'finance.manage');
        }
        $payment = $order->payment;
        if ($payment->status !== 'pending') {
            throw ValidationException::withMessages(['payment' => 'Pagamento já registrado.']);
        }
        $payment->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
    }

    public function refund(Order $order, User $actor, string $reason): void
    {
        if (! $actor->hasPermission('orders.refund', $order->store_id) && ! $actor->hasPermission('finance.refund', $order->store_id)) {
            $this->deny($order, $actor, 'orders.refund');
        }
        $payment = $order->payment;
        if ($payment->status !== 'paid') {
            throw ValidationException::withMessages(['payment' => 'Só é possível estornar pagamentos registrados como pagos.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Informe o motivo do reembolso.']);
        }
        $payment->forceFill(['status' => 'refunded'])->save();
        $this->audit->log('finance.refunded', 'finance', ['entity' => $payment, 'store_id' => $order->store_id, 'reason' => $reason,
            'critical' => true, 'new' => ['amount' => $payment->amount, 'order' => $order->id]]);
    }

    private function authorizeRule(string $rule, Order $order, User $actor): void
    {
        $ok = match ($rule) {
            'kitchen' => $actor->hasPermission('kitchen.update', $order->store_id) || $actor->hasPermission('orders.update', $order->store_id),
            'courier' => $actor->hasPermission('deliveries.manage', $order->store_id)
                || ($actor->hasPermission('deliveries.update', $order->store_id) && $order->delivery?->courier_id === $actor->id),
            default => $actor->hasPermission($rule, $order->store_id),
        };
        if (! $ok) {
            $this->deny($order, $actor, $rule);
        }
    }

    private function deny(Order $order, User $actor, string $rule): never
    {
        throw new AuthorizationException("Sem permissão ({$rule}) para este pedido.");
    }
}
