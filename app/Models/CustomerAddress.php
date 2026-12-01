<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model
{
    use Auditable;

    public const AUDIT_MODULE = 'customers';

    protected $fillable = ['delivery_zone_id', 'label', 'street', 'number', 'complement', 'reference', 'zip', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        return [
            'street' => $this->street, 'number' => $this->number, 'complement' => $this->complement,
            'reference' => $this->reference, 'zip' => $this->zip, 'neighborhood' => $this->zone?->name,
        ];
    }
}
