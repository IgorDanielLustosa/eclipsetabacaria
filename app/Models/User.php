<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Models\Concerns\Auditable;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use App\Support\Age;
use App\Support\PermissionCatalog;
use Database\Factories\UserFactory;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

/**
 * Atenção: `status`, `email_verified_at` e papéis NÃO são preenchíveis em massa.
 * Só são alterados por código de servidor explícito (proteção contra escalada/mass assignment).
 */
#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'birthdate', 'cpf'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Auditable, CanResetPassword, HasFactory, Notifiable;

    public const AUDIT_MODULE = 'users';

    protected $attributes = ['status' => 'active'];

    /** Cache por requisição: storeId|'global' => list<string> */
    private array $permissionCache = [];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'birthdate' => 'immutable_date',
            'terms_accepted_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'age_confirmed_at' => 'datetime',
            'mfa_enabled_at' => 'datetime',
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted:array',
            'password' => 'hashed',
            'status' => AccountStatus::class,
        ];
    }

    // ------------------------------------------------------------------ Relações

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('store_id', 'id')->withTimestamps();
    }

    public function directPermissions(): HasMany
    {
        return $this->hasMany(UserPermission::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    // ------------------------------------------------------------------ Estado

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function isSuperAdmin(): bool
    {
        return $this->roleAssignments()->contains(fn ($r) => $r->slug === 'super_admin');
    }

    public function isCustomer(): bool
    {
        return $this->roleAssignments()->contains(fn ($r) => $r->slug === 'customer');
    }

    /** Equipe = qualquer papel administrativo (não cliente). */
    public function isStaff(): bool
    {
        return $this->roleAssignments()->contains(fn ($r) => $r->slug !== 'customer');
    }

    /**
     * Cliente apto a ver o catálogo e comprar: conta ativa, e-mail verificado,
     * maioridade recalculada a partir da data de nascimento armazenada e permissão.
     */
    public function isEligibleCustomer(): bool
    {
        return $this->isActive()
            && $this->hasVerifiedEmail()
            && Age::isAdult($this->birthdate)
            && $this->hasPermission('catalog.view');
    }

    public function hasMfa(): bool
    {
        return $this->mfa_enabled_at !== null && $this->mfa_secret !== null;
    }

    // ------------------------------------------------------------------ RBAC

    /** @return Collection<int, Role> */
    public function roleAssignments(): Collection
    {
        return $this->relationLoaded('roles') ? $this->roles : $this->load('roles')->roles;
    }

    /** Maior nível hierárquico do usuário em uma loja (ou global). */
    public function levelIn(?int $storeId): int
    {
        return (int) $this->roleAssignments()
            ->filter(fn ($r) => $r->pivot->store_id === null || $r->pivot->store_id === $storeId)
            ->max('level');
    }

    /** @return list<string> */
    public function permissionsIn(?int $storeId): array
    {
        $key = $storeId ?? 'global';
        if (isset($this->permissionCache[$key])) {
            return $this->permissionCache[$key];
        }
        if ($this->isSuperAdmin()) {
            return $this->permissionCache[$key] = array_keys(PermissionCatalog::PERMISSIONS);
        }

        $roles = $this->roleAssignments()->filter(fn ($r) => $r->pivot->store_id === null || $r->pivot->store_id === $storeId);
        $keys = Permission::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $roles->pluck('id')))
            ->pluck('key')->all();

        $direct = $this->directPermissions()->with('permission:id,key')
            ->where(fn ($q) => $q->whereNull('store_id')->orWhere('store_id', $storeId))->get();
        foreach ($direct as $d) {
            $d->effect === 'grant'
                ? $keys[] = $d->permission->key
                : $keys = array_diff($keys, [$d->permission->key]);
        }

        return $this->permissionCache[$key] = array_values(array_unique($keys));
    }

    public function hasPermission(string $permission, ?int $storeId = null): bool
    {
        return in_array($permission, $this->permissionsIn($storeId), true);
    }

    /** IDs das lojas em que o usuário possui a permissão. */
    public function storeIdsWith(string $permission): array
    {
        if ($this->isSuperAdmin()) {
            return Store::query()->pluck('id')->all();
        }

        return $this->storeIds()->filter(fn ($id) => $this->hasPermission($permission, $id))->values()->all();
    }

    /** @return Collection<int, int> */
    public function storeIds(): Collection
    {
        return $this->roleAssignments()->pluck('pivot.store_id')->filter()->unique()->values();
    }

    public function flushPermissionCache(): void
    {
        $this->permissionCache = [];
        $this->unsetRelation('roles');
    }

    public function roleLabel(): ?string
    {
        $labels = $this->roleAssignments()->map(fn ($r) => $r->name.($r->pivot->store_id ? " (loja {$r->pivot->store_id})" : ''));

        return $labels->isEmpty() ? null : $labels->implode(', ');
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }
}
