<?php

namespace App\Models;

use App\Enums\Fulfillment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Status, totais e cliente são definidos apenas por serviços do servidor (sem mass assignment). */
class Order extends Model
{
    use Auditable;

    public const AUDIT_MODULE = 'orders';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class, 'fulfillment' => Fulfillment::class, 'payment_method' => PaymentMethod::class,
            'address' => 'array', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2', 'total' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(OrderReview::class);
    }
}
