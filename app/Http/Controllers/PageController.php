<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Store;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas institucionais públicas. Não expõem produtos, preços, categorias, imagens
 * ou promoções: o catálogo é privado (somente clientes 18+ verificados e logados).
 */
class PageController extends Controller
{
    public function home(): Response
    {
        return $this->page('Home', [], 'ECLIPSE Tabacaria e Acessórios | Cidade Ocidental – GO',
            'Conheça a ECLIPSE em Cidade Ocidental, Goiás: atendimento local e ambiente exclusivo para maiores de 18 anos.');
    }

    public function about(): Response
    {
        return $this->page('About', [], 'Sobre a ECLIPSE | Tabacaria e Acessórios em Cidade Ocidental – GO',
            'Conheça a história, a identidade e o compromisso da ECLIPSE Tabacaria e Acessórios em Cidade Ocidental, Goiás.');
    }

    public function service(): Response
    {
        $store = Store::primary();
        $zones = DeliveryZone::query()->where('store_id', $store->id)->where('active', true)->ordered()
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
            'Regras de uso do site e da loja virtual da ECLIPSE, restrição de idade e condições aplicáveis.');
    }

    private function page(string $component, array $props, string $title, string $description): Response
    {
        $meta = ['title' => $title, 'description' => $description];

        return Inertia::render($component, [...$props, 'meta' => $meta])->withViewData(['meta' => $meta]);
    }
}
