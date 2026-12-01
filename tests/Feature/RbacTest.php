<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Perfis, permissões granulares, isolamento por loja e anti-escalada de privilégios. */
class RbacTest extends TestCase
{
    use RefreshDatabase;

    private function placeOrder(string $fulfillment = 'pickup', ?Store $store = null): Order
    {
        $customer = $this->customer();
        $p = $this->product([], $store);
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $data = ['fulfillment' => $fulfillment, 'payment_method' => 'pix'];
        if ($fulfillment === 'delivery') {
            $data['address_id'] = $customer->addresses()->create(['delivery_zone_id' => $this->zone([], $store)->id, 'street' => 'R', 'number' => '1'])->id;
        }
        $this->actingAs($customer)->post('/finalizar', $data);
        auth()->logout();

        return Order::query()->latest('id')->firstOrFail();
    }

    public function test_seven_profiles_exist_with_expected_hierarchy(): void
    {
        $this->assertSame(
            ['super_admin', 'owner', 'manager', 'attendant', 'kitchen', 'courier', 'customer'],
            Role::query()->orderByDesc('level')->pluck('slug')->all(),
        );
    }

    public function test_customer_and_guest_cannot_access_admin(): void
    {
        $this->get('/admin')->assertRedirect('/entrar');
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
        $this->actingAs($this->customer())->get('/admin/pedidos')->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.access_denied', 'result' => 'denied']);
    }

    public function test_attendant_kitchen_and_courier_permissions(): void
    {
        $attendant = $this->staff('attendant');
        $this->actingAs($attendant)->get('/admin/pedidos')->assertOk();
        $this->actingAs($attendant)->get('/admin/relatorios')->assertForbidden();     // financeiro/relatórios
        $this->actingAs($attendant)->get('/admin/auditoria')->assertForbidden();
        $this->actingAs($attendant)->get('/admin/usuarios?tipo=equipe')->assertForbidden();

        $kitchen = $this->staff('kitchen');
        $p = $this->product(['price' => 10]);
        $this->actingAs($kitchen)->get('/admin/cozinha')->assertOk();
        $this->actingAs($kitchen)->post("/admin/produtos/{$p->id}", ['name' => $p->name, 'price' => 0.01, 'legal_status' => 'approved'])->assertForbidden();
        $this->assertEquals(10, (float) $p->fresh()->price);
        $this->actingAs($kitchen)->get('/admin/pedidos')->assertForbidden();
    }

    public function test_kitchen_view_has_no_personal_or_financial_data(): void
    {
        $order = $this->placeOrder();
        app(OrderService::class)->transition($order, OrderStatus::Confirmed, $this->staff('manager'));
        $kitchen = $this->staff('kitchen');
        $res = $this->actingAs($kitchen)->get('/admin/cozinha')->assertOk();
        $props = json_encode($res->viewData('page')['props']['orders']);
        $this->assertStringNotContainsString($order->customer->email, $props);
        $this->assertStringNotContainsString('total', $props);
        $this->assertStringNotContainsString('address', $props);
    }

    public function test_courier_only_sees_and_updates_own_deliveries(): void
    {
        $order = $this->placeOrder('delivery');
        $manager = $this->staff('manager');
        $service = app(OrderService::class);
        foreach ([OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::AwaitingCourier] as $s) {
            $service->transition($order->fresh(), $s, $manager);
        }
        $mine = $this->staff('courier');
        $other = $this->staff('courier');
        $service->assignCourier($order->fresh(), $mine, $manager);

        $this->actingAs($other)->post("/admin/entregas/{$order->public_id}", ['status' => 'collected'])->assertForbidden();
        $this->actingAs($other)->get('/admin/entregas')->assertOk()->assertDontSee($order->public_id);
        $this->actingAs($mine)->post("/admin/entregas/{$order->public_id}", ['status' => 'collected'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Collected, $order->fresh()->status);
        $this->actingAs($mine)->get("/admin/pedidos/{$order->public_id}")->assertForbidden(); // sem orders.view
    }

    public function test_state_machine_respects_fulfillment_mode(): void
    {
        $order = $this->placeOrder('pickup');
        $manager = $this->staff('manager');
        $this->actingAs($manager)->post("/admin/pedidos/{$order->public_id}/status", ['status' => 'delivered'])->assertSessionHasErrors('status');
        foreach (['confirmed', 'preparing'] as $s) {
            $this->actingAs($manager)->post("/admin/pedidos/{$order->public_id}/status", ['status' => $s])->assertSessionHasNoErrors();
        }
        $this->actingAs($manager)->post("/admin/pedidos/{$order->public_id}/status", ['status' => 'awaiting_courier'])->assertSessionHasErrors('status');
        $this->actingAs($manager)->post("/admin/pedidos/{$order->public_id}/status", ['status' => 'ready_for_pickup'])->assertSessionHasNoErrors();
        $this->actingAs($manager)->post("/admin/pedidos/{$order->public_id}/status", ['status' => 'picked_up'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::PickedUp, $order->fresh()->status);
        $this->assertSame(5, $order->history()->count());
    }

    public function test_owner_cannot_access_other_store_data(): void
    {
        $other = Store::query()->create(['name' => 'Outra', 'slug' => 'outra']);
        $foreignProduct = $this->product(['name' => 'Produto Alheio'], $other);
        $foreignOrder = $this->placeOrder('pickup', $other);
        $owner = $this->staff('owner'); // dono da loja principal

        $this->actingAs($owner)->get("/admin/pedidos/{$foreignOrder->public_id}")->assertNotFound();
        $this->actingAs($owner)->post("/admin/produtos/{$foreignProduct->id}", ['name' => 'X', 'price' => 1, 'legal_status' => 'approved'])->assertNotFound();
        $this->actingAs($owner)->delete("/admin/produtos/{$foreignProduct->id}")->assertNotFound();
        $this->actingAs($owner)->get('/admin/produtos')->assertOk()->assertDontSee('Produto Alheio');
        // Não consegue trocar para uma loja sem vínculo (store_id do navegador não é confiável).
        $this->actingAs($owner)->post('/admin/loja', ['store_id' => $other->id])->assertForbidden();
        $this->assertSame('Produto Alheio', Product::find($foreignProduct->id)->name);
        // Lojas e funções globais: somente Super Admin.
        $this->actingAs($owner)->get('/admin/lojas')->assertForbidden();
    }

    public function test_manager_cannot_escalate_privileges(): void
    {
        $manager = $this->staff('manager');
        $attendant = $this->staff('attendant');
        $owner = $this->staff('owner');
        $session = ['auth.password_confirmed_at' => time()];

        // Alterar o próprio perfil.
        $this->actingAs($manager)->withSession($session)->put("/admin/usuarios/{$manager->id}/perfis", ['roles' => ['owner']])->assertForbidden();
        // Promover alguém a nível igual/superior.
        $this->actingAs($manager)->withSession($session)->put("/admin/usuarios/{$attendant->id}/perfis", ['roles' => ['owner']])->assertSessionHasErrors('roles');
        $this->actingAs($manager)->withSession($session)->put("/admin/usuarios/{$attendant->id}/perfis", ['roles' => ['super_admin']])->assertSessionHasErrors('roles');
        // Gerenciar superior.
        $this->actingAs($manager)->withSession($session)->put("/admin/usuarios/{$owner->id}/status", ['status' => 'blocked', 'reason' => 'teste'])->assertForbidden();
        // Criar usuário com perfil superior.
        $this->actingAs($manager)->withSession($session)->post('/admin/usuarios', ['name' => 'X', 'email' => 'x@x.com', 'role' => 'owner', 'password' => 'SenhaForte123'])->assertSessionHasErrors('role');

        $this->assertSame(['manager'], $manager->fresh()->roles->pluck('slug')->all());
        $this->assertSame(['attendant'], $attendant->fresh()->roles->pluck('slug')->all());
        $this->assertSame(AccountStatus::Active, $owner->fresh()->status);

        // Permitido: promover atendente a cozinha (nível inferior ao gerente), com auditoria.
        $this->actingAs($manager)->withSession($session)->put("/admin/usuarios/{$attendant->id}/perfis", ['roles' => ['kitchen'], 'reason' => 'mudança de função'])->assertSessionHasNoErrors();
        $this->assertSame(['kitchen'], $attendant->fresh()->roles->pluck('slug')->all());
        $this->assertDatabaseHas('audit_logs', ['action' => 'users.roles_changed', 'entity_id' => (string) $attendant->id, 'user_id' => $manager->id, 'critical' => true]);
    }

    public function test_permissions_cannot_be_delegated_beyond_own(): void
    {
        $owner = $this->staff('owner');
        $attendant = $this->staff('attendant');
        $session = ['auth.password_confirmed_at' => time()];
        // Owner não possui stores.manage: não pode concedê-la.
        $this->actingAs($owner)->withSession($session)->put("/admin/usuarios/{$attendant->id}/permissoes", ['grants' => ['stores.manage'], 'revokes' => [], 'reason' => 'x'])
            ->assertSessionHasErrors('permissions');
        // Pode conceder reports.view (que possui), com auditoria de antes/depois.
        $this->actingAs($owner)->withSession($session)->put("/admin/usuarios/{$attendant->id}/permissoes", ['grants' => ['reports.view'], 'revokes' => ['orders.create'], 'reason' => 'cobertura'])
            ->assertSessionHasNoErrors();
        $fresh = User::find($attendant->id);
        $this->assertTrue($fresh->hasPermission('reports.view', $this->store()->id));
        $this->assertFalse($fresh->hasPermission('orders.create', $this->store()->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'users.permissions_changed', 'user_id' => $owner->id]);
    }

    public function test_critical_operations_require_recent_password(): void
    {
        $owner = $this->staff('owner');
        $attendant = $this->staff('attendant');
        $this->actingAs($owner)->put("/admin/usuarios/{$attendant->id}/status", ['status' => 'suspended', 'reason' => 'teste'])
            ->assertSessionHasErrors('confirm_password');
        $this->actingAs($owner)->put("/admin/usuarios/{$attendant->id}/status", ['status' => 'suspended', 'reason' => 'teste', 'confirm_password' => 'errada'])
            ->assertSessionHasErrors(['confirm_password' => 'Senha incorreta.']);
        $this->actingAs($owner)->put("/admin/usuarios/{$attendant->id}/status", ['status' => 'suspended', 'reason' => 'teste', 'confirm_password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertSame(AccountStatus::Suspended, $attendant->fresh()->status);
    }

    public function test_super_admin_has_global_access_and_is_audited(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $this->get('/admin/lojas')->assertOk();
        $this->get('/admin/auditoria')->assertOk();
        $this->post('/admin/lojas', ['name' => 'Filial', 'slug' => 'filial', 'active' => true])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['action' => 'stores.created', 'user_id' => $admin->id]);
    }

    public function test_every_admin_page_renders_for_owner(): void
    {
        $owner = $this->staff('owner');
        foreach (['/admin', '/admin/pedidos', '/admin/pedidos/novo', '/admin/produtos', '/admin/cupons', '/admin/regioes', '/admin/relatorios',
            '/admin/mensagens', '/admin/usuarios', '/admin/funcoes', '/admin/auditoria', '/admin/configuracoes', '/admin/cozinha', '/admin/entregas'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }
}
