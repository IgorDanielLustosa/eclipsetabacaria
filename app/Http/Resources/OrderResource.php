<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representação padronizada de pedidos com níveis de detalhe por perfil
 * (menor privilégio: a cozinha não recebe dados pessoais; o cliente não recebe dados internos).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    private string $view = 'staff';

    public function forCustomer(): static
    {
        $this->view = 'customer';

        return $this;
    }

    public function forKitchen(): static
    {
        $this->view = 'kitchen';

        return $this;
    }

    public function forCourier(): static
    {
        $this->view = 'courier';

        return $this;
    }

    public function toArray(Request $request): array
    {
        $base = [
            'public_id' => $this->public_id,
            'number' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'fulfillment' => $this->fulfillment->value,
            'fulfillment_label' => $this->fulfillment->label(),
            'notes' => $this->notes,
            'created_at' => $this->created_at->toIso8601String(),
            'items' => $this->items->map(fn ($i) => [
                'name' => $i->product_name, 'variation' => $i->variation_name, 'addons' => collect($i->addons)->pluck('name')->all(),
                'quantity' => $i->quantity, 'notes' => $i->notes,
                ...($this->view === 'kitchen' ? [] : ['unit_price' => (float) $i->unit_price, 'line_total' => (float) $i->line_total]),
            ]),
        ];
        if ($this->view === 'kitchen') {
            return $base;
        }

        $base['address'] = $this->address;
        $base['store'] = $this->store ? ['name' => $this->store->name, 'address' => $this->store->address, 'phone' => $this->store->phone,
            'opening_hours' => $this->store->opening_hours, 'prep_time_minutes' => $this->store->prep_time_minutes] : null;
        $base['total'] = (float) $this->total;
        $base['payment_method'] = $this->payment_method->label();
        $base['change_for'] = $this->payment?->change_for !== null ? (float) $this->payment->change_for : null;

        if ($this->view === 'courier') {
            $base['customer'] = ['name' => $this->customer?->name, 'phone' => $this->customer?->phone];

            return $base;
        }

        $base += [
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'delivery_fee' => (float) $this->delivery_fee,
            'coupon_code' => $this->coupon_code,
            'payment_status' => $this->payment?->status,
            'cancel_reason' => $this->cancel_reason,
            'history' => $this->history->map(fn ($h) => [
                'to' => OrderStatus::tryFrom($h->to_status)?->label() ?? $h->to_status,
                'note' => $this->view === 'customer' && $h->to_status !== 'cancelled' ? null : $h->note,
                'at' => $h->created_at->toIso8601String(),
            ]),
            'cancellable' => $this->view === 'customer' ? $this->status === OrderStatus::Pending : $this->status->isCancellable(),
            'review' => $this->review ? ['rating' => $this->review->rating, 'comment' => $this->review->comment] : null,
        ];

        if ($this->view === 'staff') {
            $base['customer'] = ['id' => $this->customer?->id, 'name' => $this->customer?->name, 'email' => $this->customer?->email, 'phone' => $this->customer?->phone];
            $base['courier'] = $this->delivery?->courier ? ['id' => $this->delivery->courier->id, 'name' => $this->delivery->courier->name] : null;
            $base['store_id'] = $this->store_id;
        }

        return $base;
    }
}
