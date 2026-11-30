<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas públicas do site institucional.
 * Os dados institucionais (site_settings) são compartilhados por HandleInertiaRequests.
 */
class PageController extends Controller
{
    public const CATALOG_CACHE_KEY = 'catalog.public';

    public function home(): Response
    {
        $catalog = $this->catalog();

        return $this->page('Home', [
            'featured' => array_slice($catalog['products'], 0, 3),
            'categories' => $catalog['categories'],
        ], 'ECLIPSE Tabacaria e Acessórios | Cidade Ocidental – GO',
            'Conheça a ECLIPSE em Cidade Ocidental, Goiás: acessórios selecionados, atendimento local e ambiente exclusivo para maiores de 18 anos.');
    }

    public function about(): Response
    {
        return $this->page('About', [], 'Sobre a ECLIPSE | Tabacaria e Acessórios em Cidade Ocidental – GO',
            'Conheça a história, a identidade e o compromisso da ECLIPSE Tabacaria e Acessórios em Cidade Ocidental, Goiás.');
    }

    public function products(): Response
    {
        return $this->page('Products/Index', $this->catalog(), 'Acessórios | ECLIPSE — Cidade Ocidental – GO',
            'Catálogo de acessórios da ECLIPSE em Cidade Ocidental, Goiás, organizado por categorias.');
    }

    public function product(string $slug): Response
    {
        $product = Product::query()->visible()->with('category:id,name')->where('slug', $slug)->first();
        abort_if($product === null, 404);

        return $this->page('Products/Show', [
            'product' => [
                ...$product->toCard(),
                'description' => $product->description,
                'category' => $product->category?->name,
            ],
        ], "{$product->name} | ECLIPSE — Cidade Ocidental – GO",
            $product->short_description ?: 'Detalhes de acessório do catálogo ECLIPSE em Cidade Ocidental, Goiás.');
    }

    public function service(): Response
    {
        $zones = DeliveryZone::query()->where('active', true)->ordered()
            ->get(['id', 'name', 'fee', 'eta', 'notes']);

        return $this->page('Service', ['zones' => $zones], 'Atendimento e localização | ECLIPSE — Cidade Ocidental – GO',
            'Endereço, horários, contato e região de atendimento da ECLIPSE em Cidade Ocidental, Goiás, Brasil.');
    }

    public function contact(): Response
    {
        return $this->page('Contact', [], 'Contato | ECLIPSE — Cidade Ocidental – GO',
            'Fale com a ECLIPSE Tabacaria e Acessórios em Cidade Ocidental, Goiás, pelo WhatsApp ou formulário.');
    }

    public function privacy(): Response
    {
        return $this->page('Privacy', [], 'Política de Privacidade | ECLIPSE — Cidade Ocidental – GO',
            'Como a ECLIPSE Tabacaria e Acessórios trata dados pessoais, cookies e formulários, conforme a LGPD.');
    }

    public function terms(): Response
    {
        return $this->page('Terms', [], 'Termos de Uso | ECLIPSE — Cidade Ocidental – GO',
            'Regras de uso do site da ECLIPSE Tabacaria e Acessórios, restrição de idade e condições aplicáveis.');
    }

    /**
     * Catálogo público em cache (invalidado quando produtos/categorias mudam).
     *
     * @return array{products: list<array<string,mixed>>, categories: list<array<string,mixed>>}
     */
    private function catalog(): array
    {
        return Cache::remember(self::CATALOG_CACHE_KEY, now()->addMinutes(10), fn () => [
            'products' => Product::query()->visible()->latest()
                ->get(['id', 'slug', 'name', 'short_description', 'category_id', 'image_path'])
                ->map->toCard()->all(),
            'categories' => Category::query()->ordered()->get(['id', 'name', 'slug'])->toArray(),
        ]);
    }

    private function page(string $component, array $props, string $title, string $description): Response
    {
        $meta = ['title' => $title, 'description' => $description];

        return Inertia::render($component, [...$props, 'meta' => $meta])->withViewData(['meta' => $meta]);
    }
}
