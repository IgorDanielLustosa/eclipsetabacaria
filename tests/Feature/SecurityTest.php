<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Product;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Testes de intrusão controlados (OWASP) executados em ambiente local. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_xss_payloads_are_escaped_in_server_rendered_html(): void
    {
        $customer = $this->customer();
        $this->product(['name' => '<script>alert(1)</script>Seda', 'short_description' => '<img src=x onerror=alert(2)>']);
        $html = $this->actingAs($customer)->get('/catalogo')->assertOk()->getContent();
        // O JSON da página é emitido com JSON_HEX_TAG: nenhuma tag executável no HTML.
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);
        $this->assertStringContainsString('\\u003Cscript\\u003E', $html);
    }

    public function test_malicious_uploads_are_rejected_or_neutralized(): void
    {
        Storage::fake('local');
        $manager = $this->staff('manager');
        $base = ['name' => 'Produto', 'price' => '10', 'legal_status' => 'pending'];

        // PHP disfarçado (extensão e MIME falsos).
        $fake = UploadedFile::fake()->createWithContent('shell.jpg', "<?php system(\$_GET['c']); ?>");
        $this->actingAs($manager)->post('/admin/produtos', [...$base, 'image' => $fake])->assertSessionHasErrors('image');
        $this->actingAs($manager)->post('/admin/produtos', [...$base, 'slug' => 'p2', 'image' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('image');

        // Imagem válida com payload anexado: re-codificada (payload descartado), nome gerado pelo servidor.
        $img = UploadedFile::fake()->image('../../../../public/evil.php.png', 20, 20);
        file_put_contents($img->getRealPath(), file_get_contents($img->getRealPath())."<?php echo 'pwned'; ?>");
        $this->actingAs($manager)->post('/admin/produtos', [...$base, 'slug' => 'p3', 'image' => $img])->assertSessionHasNoErrors();
        $path = Product::query()->where('slug', 'p3')->value('image_path');
        $this->assertMatchesRegularExpression('#^products/[0-9a-f-]{36}\.webp$#', $path);
        $this->assertStringNotContainsString('<?php', Storage::disk('local')->get($path));
    }

    public function test_image_path_cannot_be_set_from_the_request(): void
    {
        $manager = $this->staff('manager');
        $this->actingAs($manager)->post('/admin/produtos', ['name' => 'X', 'price' => '1', 'legal_status' => 'pending', 'image_path' => '../../.env'])->assertSessionHasNoErrors();
        $this->assertNull(Product::query()->where('name', 'X')->value('image_path'));
    }

    public function test_repeated_access_denials_trigger_temporary_block_and_alert(): void
    {
        $customer = $this->customer();
        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($customer)->get('/admin/usuarios');
        }
        $this->actingAs($customer)->get('/')->assertStatus(429); // bloqueio temporário por IP
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.suspicious_activity', 'critical' => true]);
        $this->assertGreaterThanOrEqual(20, AuditLog::query()->where('action', 'security.access_denied')->count());
    }

    public function test_csrf_protection_is_active_on_web_routes(): void
    {
        $middleware = app(Kernel::class)->getMiddlewareGroups()['web'];
        $this->assertContains(PreventRequestForgery::class, $middleware);
        foreach (Route::getRoutes() as $route) {
            if (array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                $this->assertContains('web', $route->gatherMiddleware(), $route->uri());
            }
        }
    }

    public function test_contact_form_stores_html_as_inert_text(): void
    {
        $this->post('/contato', ['name' => 'Ana', 'email' => 'a@b.com', 'message' => '<script>alert(1)</script> mensagem longa'])->assertSessionHasNoErrors();
        $this->assertSame('<script>alert(1)</script> mensagem longa', ContactMessage::sole()->message);
    }

    public function test_orders_use_unguessable_public_ids(): void
    {
        $customer = $this->customer();
        $p = $this->product();
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix']);
        $manager = $this->staff('manager');
        $this->actingAs($manager)->get('/admin/pedidos/1')->assertNotFound();
    }
}
