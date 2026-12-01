<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\Store;
use App\Services\ProductImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Catálogo privado: nenhum dado de produto para quem não for cliente apto. */
class CatalogAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PRIVATE = ['/catalogo', '/carrinho', '/finalizar', '/meus-pedidos'];

    public function test_visitors_cannot_reach_catalog_cart_or_checkout(): void
    {
        $p = $this->product(['name' => 'Piteira Secreta Dourada']);
        foreach ([...self::PRIVATE, "/catalogo/{$p->slug}"] as $url) {
            $this->get($url)->assertRedirect('/entrar');
        }
        // JSON/API direto: 401 sem conteúdo do catálogo.
        $this->getJson('/catalogo')->assertUnauthorized()->assertDontSee('Piteira');
        $this->postJson('/carrinho', ['product_id' => $p->id, 'quantity' => 1])->assertUnauthorized();
        $this->postJson('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertUnauthorized();
        // Endereços antigos do catálogo público também exigem login.
        $this->followingRedirects()->get('/produtos')->assertDontSee('Piteira Secreta Dourada');
    }

    public function test_public_pages_never_expose_products_prices_or_images(): void
    {
        $p = $this->product(['name' => 'Piteira Secreta Dourada', 'price' => 123.45]);
        foreach (['/', '/sobre', '/atendimento', '/contato', '/termos', '/privacidade', '/entrar', '/cadastro'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Piteira Secreta Dourada')->assertDontSee('123,45')->assertDontSee($p->id);
        }
        $this->get('/robots.txt'); // arquivo estático
        $this->assertStringContainsString('Disallow: /catalogo', file_get_contents(public_path('robots.txt')));
    }

    public function test_product_images_are_private(): void
    {
        Storage::fake('local');
        $path = app(ProductImageService::class)->store(UploadedFile::fake()->image('a.jpg', 50, 50));
        $p = $this->product(['image_path' => $path]);
        $url = $p->imageUrl();

        $this->get($url)->assertRedirect('/entrar');                       // visitante
        $this->assertFileDoesNotExist(public_path('storage/'.$path));      // nada em diretório público
        $this->assertFalse(str_contains($path, 'public'));

        $pending = $this->customer(['status' => AccountStatus::PendingVerification, 'email_verified_at' => null]);
        $this->actingAs($pending)->get($url)->assertRedirect('/entrar');  // sessão encerrada: conta não ativa

        $customer = $this->customer();
        $response = $this->actingAs($customer)->get($url)->assertOk();
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $response->headers->get('Cache-Control'));

        // Produto despublicado: imagem deixa de ser entregue ao cliente.
        $p->update(['published' => false]);
        $this->actingAs($customer)->get($url)->assertNotFound();
    }

    public function test_ineligible_users_are_denied(): void
    {
        $p = $this->product();
        // E-mail não verificado (mesmo com status ativo forçado).
        $unverified = $this->customer(['email_verified_at' => null]);
        \DB::table('users')->where('id', $unverified->id)->update(['email_verified_at' => null]);
        $this->actingAs($unverified->fresh())->get('/catalogo')->assertForbidden();

        // Menor de idade (data alterada diretamente no banco): bloqueado pelo recálculo no servidor.
        $minor = $this->customer([], now()->subYears(17)->toDateString());
        $this->actingAs($minor)->get('/catalogo')->assertForbidden();
        $this->actingAs($minor)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1])->assertForbidden();

        // Completa 18 anos amanhã: ainda bloqueado hoje.
        $almost = $this->customer([], now()->subYears(18)->addDay()->toDateString());
        $this->actingAs($almost)->get('/catalogo')->assertForbidden();

        // Equipe sem perfil de cliente não acessa a loja de clientes.
        $this->actingAs($this->staff('manager'))->get('/catalogo')->assertForbidden();
    }

    public function test_eligible_customer_sees_catalog_with_private_headers(): void
    {
        $visible = $this->product(['name' => 'Isqueiro Premium', 'price' => 89.9]);
        $hidden = $this->product(['name' => 'Rascunho Oculto', 'published' => false, 'legal_status' => 'pending']);
        $otherStore = Store::query()->create(['name' => 'Inativa', 'slug' => 'inativa', 'active' => false]);
        $this->product(['name' => 'Loja Inativa Produto'], $otherStore);

        $customer = $this->customer([], now()->subYears(18)->toDateString()); // completa 18 hoje
        $response = $this->actingAs($customer)->get('/catalogo')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Shop/Catalog')->has('products.data', 1)
                ->where('products.data.0.name', 'Isqueiro Premium')->where('products.data.0.price', 89.9));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));

        $this->actingAs($customer)->get("/catalogo/{$hidden->slug}")->assertNotFound();
        $this->actingAs($customer)->get("/catalogo/{$visible->slug}")->assertOk();
    }

    public function test_search_is_safe_against_sql_injection(): void
    {
        $this->product(['name' => 'Seda']);
        $customer = $this->customer();
        foreach (["' OR 1=1 --", '%', '_', "'; DROP TABLE products; --", 'Seda\\'] as $q) {
            $this->actingAs($customer)->get('/catalogo?q='.urlencode($q))->assertOk()
                ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
        }
        $this->assertDatabaseCount('products', 1);
        $this->actingAs($customer)->get('/catalogo?categoria=not-a-uuid')->assertSessionHasErrors('categoria');
    }
}
