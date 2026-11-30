<?php

namespace App\Models;

use App\Enums\LegalStatus;
use App\Models\Concerns\LogsAdminActivity;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory, HasUuids, LogsAdminActivity;

    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description',
        'image_path', 'legal_status', 'published',
    ];

    protected function casts(): array
    {
        return [
            'legal_status' => LegalStatus::class,
            'published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Regra central: só produtos aprovados juridicamente podem ser publicados.
        // Também reforçada por CHECK constraint no MySQL.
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

    /** Produtos visíveis ao público. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('published', true)->where('legal_status', LegalStatus::Approved->value);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->published && $this->legal_status === LegalStatus::Approved;
    }

    /** URL da imagem, servida pela aplicação com controle de acesso. */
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
        ];
    }
}
