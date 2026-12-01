<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Carrinho persistido no servidor: sobrevive à expiração da sessão e só é usado após novo login. */
class Cart extends Model
{
    protected $fillable = ['user_id', 'store_id', 'coupon_code'];

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
