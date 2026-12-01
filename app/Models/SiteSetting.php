<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Informações institucionais (linha única id = 1), editadas no painel.
 */
class SiteSetting extends Model
{
    use LogsAdminActivity;

    public const CACHE_KEY = 'site_settings';

    /** Campos de texto e seus limites de tamanho. */
    public const TEXT_FIELDS = [
        'address' => 200, 'neighborhood' => 100, 'zip' => 12, 'phone' => 20, 'whatsapp' => 20,
        'email' => 255, 'instagram' => 60, 'maps_query' => 300, 'about_title' => 120,
        'about_text' => 4000, 'mission_text' => 500, 'service_area_text' => 1000, 'delivery_notes' => 1500,
    ];

    public $incrementing = false;

    protected $fillable = [
        'address', 'neighborhood', 'zip', 'phone', 'whatsapp', 'email', 'instagram', 'maps_query',
        'about_title', 'about_text', 'mission_text', 'service_area_text', 'delivery_notes', 'hours',
    ];

    protected static function auditedEvents(): array
    {
        return ['updated'];
    }

    protected function casts(): array
    {
        return ['hours' => 'array'];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            Cache::forget(self::CACHE_KEY);
        });
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], ['hours' => []]);
    }

    /**
     * Dados públicos em cache. Guarda-se um array (não o model): o Laravel 13 não
     * desserializa objetos do cache por segurança.
     *
     * @return array<string, mixed>
     */
    public static function publicData(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => static::current()->toPublicArray());
    }

    /** Dados públicos para o front-end. */
    public function toPublicArray(): array
    {
        return [
            ...$this->only(array_keys(self::TEXT_FIELDS)),
            'hours' => array_values($this->hours ?? []),
        ];
    }
}
