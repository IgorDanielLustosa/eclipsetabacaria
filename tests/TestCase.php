<?php

namespace Tests;

use App\Enums\AccountStatus;
use App\Enums\LegalStatus;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Os testes HTTP não dependem do build do front-end.
        $this->withoutVite();
    }

    protected function store(): Store
    {
        return Store::primary();
    }

    protected function customer(array $attrs = [], string $birthdate = '1990-05-10'): User
    {
        $user = User::factory()->create($attrs);
        $user->forceFill(['birthdate' => $birthdate, 'status' => $attrs['status'] ?? AccountStatus::Active, 'email_verified_at' => $attrs['email_verified_at'] ?? now()])->save();
        $user->roles()->attach(Role::query()->where('slug', 'customer')->value('id'), ['store_id' => null]);

        return $user->fresh();
    }

    /** Usuário da equipe com o perfil informado na loja (ou global para super_admin). */
    protected function staff(string $role, ?Store $store = null, array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        $r = Role::query()->where('slug', $role)->firstOrFail();
        $user->roles()->attach($r->id, ['store_id' => $r->store_scoped ? ($store ?? $this->store())->id : null]);

        return $user->fresh();
    }

    /** Super Admin já com 2FA validado na sessão. */
    protected function actingAsSuperAdmin(): User
    {
        $user = $this->staff('super_admin');
        $user->forceFill(['mfa_secret' => 'JBSWY3DPEHPK3PXP', 'mfa_enabled_at' => now()])->save();
        $this->actingAs($user)->withSession(['mfa_passed' => $user->id, 'auth.password_confirmed_at' => time()]);

        return $user;
    }

    protected function product(array $attrs = [], ?Store $store = null): Product
    {
        return Product::factory()->create([
            'store_id' => ($store ?? $this->store())->id, 'legal_status' => LegalStatus::Approved, 'published' => true,
            'price' => 50, 'stock' => null, ...$attrs,
        ]);
    }

    protected function zone(array $attrs = [], ?Store $store = null): DeliveryZone
    {
        return DeliveryZone::create(['store_id' => ($store ?? $this->store())->id, 'name' => 'Centro', 'fee' => 7.5, 'active' => true, ...$attrs]);
    }
}
