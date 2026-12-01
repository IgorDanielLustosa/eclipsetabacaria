<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariation extends Model
{
    use Auditable;

    public const AUDIT_MODULE = 'products';

    protected $fillable = ['name', 'price', 'stock', 'active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'stock' => 'integer', 'active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
