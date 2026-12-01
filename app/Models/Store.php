<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use Auditable, HasFactory;

    public const AUDIT_MODULE = 'stores';

    protected $fillable = [
        'name', 'slug', 'active', 'accepts_delivery', 'accepts_pickup', 'is_open', 'address', 'phone',
        'opening_hours', 'prep_time_minutes', 'delivery_time_text', 'min_order_value',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean', 'is_primary' => 'boolean', 'accepts_delivery' => 'boolean',
            'accepts_pickup' => 'boolean', 'is_open' => 'boolean', 'prep_time_minutes' => 'integer',
            'min_order_value' => 'decimal:2',
        ];
    }

    public static function primary(): self
    {
        return static::query()->where('is_primary', true)->firstOrFail();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function zones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class);
    }

    /** @return array<string, mixed> */
    public function publicInfo(): array
    {
        return $this->only(['id', 'name', 'address', 'phone', 'opening_hours', 'prep_time_minutes', 'delivery_time_text',
            'accepts_delivery', 'accepts_pickup', 'is_open', 'min_order_value']);
    }
}
