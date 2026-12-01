<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryZone extends Model
{
    use Auditable, HasFactory, HasUuids;

    public const AUDIT_MODULE = 'deliveries';

    protected $fillable = ['store_id', 'name', 'fee', 'eta', 'notes', 'active', 'sort_order'];

    protected function casts(): array
    {
        return ['fee' => 'float', 'active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
