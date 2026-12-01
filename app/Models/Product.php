<?php

namespace App\Models;

use App\Enums\LegalStatus;
use App\Models\Concerns\Auditable;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use Auditable, HasFactory, HasUuids;

    public const AUDIT_MODULE = 'products';

    protected $fillable = [
        'store_id', 'category_id', 'name', 'slug', 'short_description', 'description',
        'image_path', 'legal_status', 'published', 'price', 'stock',
    ];

    protected function casts(): array
    {
        return [
            'legal_status' => LegalStatus::class,
            'published' => 'boolean',
            'price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Regra central: só produtos aprovados juridicamente podem ser publicados.
        // Também reforçada por CHECK constraint no MySQL e pela validação.
        static::saving(function (Product $product): void {
            if ($product->published && $product->legal_status !== LegalStatus::Approved) {
                throw new DomainException('Produtos com classificação jurídica pendente ou reprovada não podem ser publicados.');
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)->orderBy('sort_order')->orderBy('id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ProductAddon::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Produtos visíveis no catálogo privado: publicados, aprovados e de loja ativa. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('published', true)
            ->where('legal_status', LegalStatus::Approved->value)
            ->whereHas('store', fn ($q) => $q->where('active', true));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->published && $this->legal_status === LegalStatus::Approved;
    }

    public function isAvailable(): bool
    {
        return $this->stock === null || $this->stock > 0;
    }

    /**
     * URL da imagem. Servida somente por rota autenticada e com checagem de permissão;
     * o arquivo fica em disco privado (nunca em public/).
     */
    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return route('products.image', ['product' => $this->id, 'v' => substr(md5($this->image_path), 0, 8)], false);
    }

    /** @return array<string, mixed> */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'short_description' => $this->short_description,
            'category_id' => $this->category_id,
            'image' => $this->imageUrl(),
            'price' => (float) $this->price,
            'available' => $this->isAvailable(),
        ];
    }
}
