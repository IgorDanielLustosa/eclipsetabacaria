<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Store;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_change_records_old_and_new_values_and_actor(): void
    {
        $manager = $this->staff('manager');
        $p = $this->product(['price' => 29.90]);
        $this->actingAs($manager)->post("/admin/produtos/{$p->id}", [
            'name' => $p->name, 'slug' => $p->slug, 'price' => '34,90', 'legal_status' => 'approved', 'published' => '1',
        ])->assertSessionHasNoErrors();

        $log = AuditLog::query()->where('action', 'products.updated')->where('entity_id', $p->id)->latest('id')->firstOrFail();
        $this->assertSame($manager->id, $log->user_id);
        $this->assertStringContainsString('Gerente', $log->user_role);
        $this->assertSame($this->store()->id, $log->store_id);
        $this->assertEquals(29.90, (float) $log->old_values['price']);
        $this->assertEquals(34.90, (float) $log->new_values['price']);
        $this->assertNotNull($log->ip);
    }

    public function test_secrets_and_birthdate_are_never_stored_in_audit(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $customer = $this->customer();
        $this->put("/admin/usuarios/{$customer->id}/nascimento", ['birthdate' => '1991-01-01', 'reason' => 'correção documental verificada'])->assertSessionHasNoErrors();
        $all = json_encode(AuditLog::all()->toArray());
        $this->assertStringNotContainsString('1991-01-01', $all);
        $this->assertStringNotContainsString('$argon2id$', $all);
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $all);
        $this->assertDatabaseHas('audit_logs', ['action' => 'users.birthdate_changed', 'user_id' => $admin->id, 'critical' => true]);
    }

    public function test_audit_records_cannot_be_updated_or_deleted(): void
    {
        $log = app(AuditLogger::class)->log('test.event', 'test');
        $this->expectException(\LogicException::class);
        $log->update(['action' => 'adulterado']);
    }

    public function test_database_trigger_blocks_raw_tampering(): void
    {
        app(AuditLogger::class)->log('test.event', 'test');
        try {
            DB::table('audit_logs')->update(['action' => 'adulterado']);
            $this->fail('UPDATE deveria ser bloqueado pelo trigger.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }
        $this->expectException(QueryException::class);
        DB::table('audit_logs')->delete();
    }

    public function test_hash_chain_verifies_and_detects_tampering(): void
    {
        $logger = app(AuditLogger::class);
        $logger->log('a', 'test', ['new' => ['price' => '29.90', 'flag' => true, 'nested' => ['x' => 1]]]);
        $logger->log('b', 'test', ['old' => ['x' => null]]);
        $logger->log('c', 'test');
        $this->assertNull($logger->verify());
        $this->artisan('audit:verify')->assertSuccessful();

        // Simula adulteração por quem tem acesso direto ao banco (removendo o trigger).
        DB::unprepared('DROP TRIGGER audit_logs_no_update');
        DB::table('audit_logs')->where('action', 'b')->update(['action' => 'b-adulterado']);
        $this->assertSame(AuditLog::query()->where('action', 'b-adulterado')->value('id'), $logger->verify());
        $this->artisan('audit:verify')->assertFailed();
    }

    public function test_no_routes_allow_editing_or_deleting_audit_logs(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (str_contains($route->uri(), 'auditoria')) {
                $this->assertEmpty(array_intersect($route->methods(), ['PUT', 'PATCH', 'DELETE']), $route->uri());
            }
        }
    }

    public function test_export_is_permission_controlled_and_audited(): void
    {
        $this->actingAs($this->staff('manager'))->get('/admin/auditoria/exportar?format=csv')->assertForbidden();

        $admin = $this->actingAsSuperAdmin();
        app(AuditLogger::class)->log('test.event', 'test', ['description' => '=HYPERLINK("http://evil")']);
        $res = $this->get('/admin/auditoria/exportar?format=csv&module=test')->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv); // injeção de fórmula neutralizada
        $this->get('/admin/auditoria/exportar?format=xls')->assertOk();
        $this->get('/admin/auditoria/exportar?format=print')->assertOk()->assertSee('Relatório de auditoria');
        $this->assertSame(3, AuditLog::query()->where('action', 'audit.exported')->where('user_id', $admin->id)->count());
    }

    public function test_owner_sees_only_own_store_audit(): void
    {
        $other = Store::query()->create(['name' => 'Outra', 'slug' => 'outra']);
        app(AuditLogger::class)->log('x.mine', 'test', ['store_id' => $this->store()->id]);
        app(AuditLogger::class)->log('x.foreign', 'test', ['store_id' => $other->id]);
        $owner = $this->staff('owner');
        $this->actingAs($owner)->get('/admin/auditoria')->assertOk()->assertSee('x.mine')->assertDontSee('x.foreign');
        $foreign = AuditLog::query()->where('action', 'x.foreign')->value('id');
        $this->actingAs($owner)->get("/admin/auditoria/{$foreign}")->assertNotFound();
    }

    public function test_customer_actions_are_audited(): void
    {
        $customer = $this->customer();
        $zone = $this->zone();
        $this->actingAs($customer)->post('/conta/enderecos', ['delivery_zone_id' => $zone->id, 'street' => 'Rua B', 'number' => '5'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['action' => 'customers.created', 'user_id' => $customer->id]);
    }

    public function test_account_page_renders_for_customer_and_staff(): void
    {
        $customer = $this->customer();
        $this->zone();
        $this->actingAs($customer)->get('/conta')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Account/Edit')->has('zones', 1)->where('profile.is_customer', true));
        $this->actingAs($this->staff('manager'))->get('/conta')->assertOk();
    }
}
