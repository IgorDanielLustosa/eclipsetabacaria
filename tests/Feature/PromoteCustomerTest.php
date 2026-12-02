<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class PromoteCustomerTest extends TestCase
{
    use RefreshDatabase;

    private array $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->session = ['auth.password_confirmed_at' => time()];
    }

    private function promote(User $actor, User $target, array $data)
    {
        return $this->actingAs($actor)->withSession($this->session)->put("/admin/usuarios/{$target->id}/promover", $data);
    }

    public function test_super_admin_promotes_customer_with_exact_role_permissions_and_preserved_data(): void
    {
        $customer = $this->customer(['name' => 'Ana Souza', 'phone' => '(61) 99999-0000']);
        $customer->forceFill(['cpf' => '52998224725'])->save();
        $hash = $customer->password;
        $p = $this->product();
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix']);
        $order = Order::query()->sole();
        $super = $this->actingAsSuperAdmin();

        $this->promote($super, $customer, ['role' => 'manager'])->assertSessionHasNoErrors()->assertRedirect('/admin/usuarios?tipo=equipe');

        $u = User::query()->find($customer->id);
        $this->assertFalse($u->isCustomer());
        $this->assertTrue($u->isStaff());
        $this->assertSame(['manager'], $u->roleAssignments()->pluck('slug')->all());
        $this->assertSame($this->store()->id, $u->roleAssignments()->first()->pivot->store_id);
        $expected = PermissionCatalog::expand(PermissionCatalog::ROLES['manager'][3]);
        sort($expected);
        $actual = $u->permissionsIn($this->store()->id);
        sort($actual);
        $this->assertSame($expected, $actual);
        $this->assertSame(['Ana Souza', '52998224725', '(61) 99999-0000', $hash], [$u->name, $u->cpf, $u->phone, $u->password]);
        $this->assertSame($u->id, $order->fresh()->user_id);

        $log = AuditLog::query()->where('action', 'users.promoted_to_staff')->sole();
        $this->assertSame($super->id, $log->user_id);
        $this->assertSame((string) $u->id, $log->entity_id);
        $this->assertSame('cliente', $log->old_values['account_type']);
        $this->assertSame('equipe', $log->new_values['account_type']);
        $this->assertSame('manager', $log->new_values['role']);
        $this->assertNotEmpty($log->new_values['permissions']);
        $this->assertNotNull($log->ip);

        $this->get('/admin/usuarios?tipo=equipe')->assertInertia(fn ($p) => $p->where('users.data', fn ($rows) => collect($rows)->contains('id', $u->id)));
    }

    public function test_owner_promotes_only_below_own_level(): void
    {
        $owner = $this->staff('owner');
        $c1 = $this->customer();
        $c2 = $this->customer();
        $this->promote($owner, $c1, ['role' => 'owner'])->assertSessionHasErrors('role');
        $this->promote($owner, $c1, ['role' => 'super_admin'])->assertSessionHasErrors('role');
        $this->assertTrue($c1->fresh()->isCustomer());
        $this->promote($owner, $c2, ['role' => 'attendant'])->assertSessionHasNoErrors();
        $this->assertSame(['attendant'], $c2->fresh()->roleAssignments()->pluck('slug')->all());
    }

    public function test_role_is_required_and_must_exist(): void
    {
        $super = $this->actingAsSuperAdmin();
        $c = $this->customer();
        $this->promote($super, $c, [])->assertSessionHasErrors('role');
        $this->promote($super, $c, ['role' => 'deus'])->assertSessionHasErrors('role');
        $this->promote($super, $c, ['role' => 'customer'])->assertSessionHasErrors('role');
        $this->assertTrue($c->fresh()->isCustomer());
        $this->assertSame(0, AuditLog::query()->where('action', 'users.promoted_to_staff')->count());
    }

    public function test_manager_attendant_and_customers_are_blocked(): void
    {
        $target = $this->customer();
        foreach (['manager', 'attendant', 'kitchen', 'courier'] as $role) {
            $this->promote($this->staff($role), $target, ['role' => 'courier'])->assertForbidden();
        }
        $self = $this->customer();
        $this->promote($self, $self, ['role' => 'owner'])->assertForbidden();
        $this->promote($self, $target, ['role' => 'courier'])->assertForbidden();
        auth()->logout();
        $this->put("/admin/usuarios/{$target->id}/promover", ['role' => 'courier'])->assertRedirect();
        $this->assertTrue($target->fresh()->isCustomer());
        $this->assertFalse($target->fresh()->isStaff());
    }

    public function test_owner_with_manage_revoked_cannot_promote_and_staff_cannot_be_repromoted(): void
    {
        $super = $this->actingAsSuperAdmin();
        $staff = $this->staff('attendant');
        $this->promote($super, $staff, ['role' => 'manager'])->assertSessionHasErrors('role');
        $this->assertSame(['attendant'], $staff->fresh()->roleAssignments()->pluck('slug')->all());
    }

    public function test_requires_password_confirmation(): void
    {
        $owner = $this->staff('owner');
        $c = $this->customer();
        $this->actingAs($owner)->put("/admin/usuarios/{$c->id}/promover", ['role' => 'courier'])->assertSessionHasErrors('confirm_password');
        $this->assertTrue($c->fresh()->isCustomer());
    }
}
