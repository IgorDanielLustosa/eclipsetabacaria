<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use Auditable, HasFactory;

    public const AUDIT_MODULE = 'coupons';

    protected $fillable = ['code', 'type', 'value', 'min_subtotal', 'max_uses', 'starts_at', 'ends_at', 'active'];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2', 'min_subtotal' => 'decimal:2', 'max_uses' => 'integer', 'used_count' => 'integer',
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'active' => 'boolean',
        ];
    }

    /** Motivo de indisponibilidade, ou null se o cupom pode ser usado. */
    public function unavailableReason(int $storeId, float $subtotal): ?string
    {
        if (! $this->active || ($this->store_id !== null && (int) $this->store_id !== $storeId)) {
            return 'Cupom inválido.';
        }
        if (($this->starts_at && $this->starts_at->isFuture()) || ($this->ends_at && $this->ends_at->isPast())) {
            return 'Cupom fora do período de validade.';
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 'Cupom esgotado.';
        }
        if ($subtotal < (float) $this->min_subtotal) {
            return 'Subtotal mínimo para este cupom: R$ '.number_format((float) $this->min_subtotal, 2, ',', '.');
        }

        return null;
    }

    public function discountFor(float $subtotal): float
    {
        $d = $this->type === 'percent' ? $subtotal * (float) $this->value / 100 : (float) $this->value;

        return round(min($d, $subtotal), 2);
    }
}
