<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            ['/', 'Home'], ['/sobre', 'About'], ['/produtos', 'Products/Index'], ['/atendimento', 'Service'],
            ['/contato', 'Contact'], ['/privacidade', 'Privacy'], ['/termos', 'Terms'], ['/auth', 'Auth/Login'],
        ];
    }

    #[DataProvider('pages')]
    public function test_public_pages_render(string $url, string $component): void
    {
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component)->has('settings')->has('meta.title'));
    }

    public function test_server_renders_seo_meta_and_security_headers(): void
    {
        $response = $this->get('/sobre')->assertOk();
        $response->assertSee('<title inertia>Sobre a ECLIPSE', false);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_only_published_and_approved_products_are_listed(): void
    {
        $visible = Product::factory()->published()->create();
        $draft = Product::factory()->create();

        $this->get('/produtos')->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.slug', $visible->slug));

        $this->get("/produtos/{$visible->slug}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Products/Show')->where('product.name', $visible->name));
        $this->get("/produtos/{$draft->slug}")->assertNotFound();
    }

    public function test_catalog_cache_is_invalidated_when_products_change(): void
    {
        $this->get('/produtos')->assertInertia(fn (Assert $page) => $page->has('products', 0));
        Product::factory()->published()->create();
        $this->get('/produtos')->assertInertia(fn (Assert $page) => $page->has('products', 1));
    }

    public function test_home_shows_up_to_three_featured_products_with_categories(): void
    {
        $cat = Category::factory()->create();
        Product::factory()->published()->count(4)->create(['category_id' => $cat->id]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('featured', 3)->has('categories', 1));
    }

    public function test_service_page_lists_only_active_zones(): void
    {
        DeliveryZone::create(['name' => 'Centro', 'fee' => 5, 'active' => true]);
        DeliveryZone::create(['name' => 'Inativa', 'active' => false]);

        $this->get('/atendimento')->assertInertia(fn (Assert $page) => $page->has('zones', 1)->where('zones.0.name', 'Centro'));
    }

    public function test_settings_are_shared_and_cache_refreshes_on_update(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('settings.phone', null));
        SiteSetting::query()->find(1)->update(['phone' => '(61) 99999-0000']);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('settings.phone', '(61) 99999-0000'));
    }

    public function test_unknown_page_returns_404(): void
    {
        $this->get('/nao-existe')->assertNotFound();
    }
}
