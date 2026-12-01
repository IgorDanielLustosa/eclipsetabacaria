<?php

namespace Tests\Feature;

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
            ['/', 'Home'], ['/sobre', 'About'], ['/atendimento', 'Service'], ['/contato', 'Contact'],
            ['/privacidade', 'Privacy'], ['/termos', 'Terms'], ['/entrar', 'Auth/Login'], ['/cadastro', 'Auth/Register'],
            ['/esqueci-senha', 'Auth/ForgotPassword'], ['/confirmar-email', 'Auth/VerifyEmail'],
        ];
    }

    #[DataProvider('pages')]
    public function test_public_pages_render(string $url, string $component): void
    {
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component)->has('settings')->has('meta.title'));
    }

    public function test_security_headers_and_server_rendered_seo(): void
    {
        $response = $this->get('/sobre')->assertOk();
        $response->assertSee('<title inertia>Sobre a ECLIPSE', false);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]{32}'/", $csp);
    }

    public function test_settings_cache_refreshes_on_update(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('settings.phone', null));
        SiteSetting::query()->find(1)->update(['phone' => '(61) 99999-0000']);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('settings.phone', '(61) 99999-0000'));
    }

    public function test_old_login_url_redirects_and_unknown_page_is_404(): void
    {
        $this->get('/auth')->assertRedirect('/entrar');
        $this->get('/nao-existe')->assertNotFound();
    }
}
