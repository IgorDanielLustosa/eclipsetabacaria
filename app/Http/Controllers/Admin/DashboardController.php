<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Painel administrativo (página única com abas). Cada aba é carregada sob demanda
 * (Inertia::optional + partial reload), evitando consultas desnecessárias.
 */
class DashboardController extends Controller
{
    public const TABS = ['info', 'cats', 'products', 'zones', 'msgs', 'log', 'users'];

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'info';
        if (in_array($tab, ['log', 'users'], true) && ! $user->isAdmin()) {
            $tab = 'info';
        }
        $meta = ['title' => 'Painel administrativo | ECLIPSE', 'description' => 'Gestão de conteúdo da ECLIPSE Tabacaria e Acessórios.'];

        $props = [
            'meta' => $meta,
            'tab' => $tab,
            'unread' => fn () => ContactMessage::query()->where('read', false)->count(),
            'settings' => Inertia::optional(fn () => SiteSetting::current()->toPublicArray()),
            'categories' => Inertia::optional(fn () => Category::query()->ordered()->get(['id', 'name', 'description'])),
            'products' => Inertia::optional(fn () => Product::query()->latest()->get()->map(fn (Product $p) => [
                ...$p->only(['id', 'name', 'slug', 'short_description', 'description', 'category_id', 'published']),
                'legal_status' => $p->legal_status->value,
                'image' => $p->imageUrl(),
            ])),
            'zones' => Inertia::optional(fn () => DeliveryZone::query()->ordered()->get()),
            'messages' => Inertia::optional(fn () => ContactMessage::query()->latest()->limit(200)->get()),
            'activity' => Inertia::optional(fn () => $user->isAdmin()
                ? AdminActivity::query()->with('user:id,name,email')->latest('created_at')->limit(200)->get()
                : []),
            'users' => Inertia::optional(fn () => $user->isAdmin()
                ? User::query()->orderBy('name')->get(['id', 'name', 'email', 'role', 'last_login_at'])
                : []),
        ];

        // Carrega na primeira visita apenas os dados da aba ativa.
        $initial = match ($tab) {
            'info' => 'settings', 'cats' => 'categories', 'products' => 'products',
            'zones' => 'zones', 'msgs' => 'messages', 'log' => 'activity', 'users' => 'users',
        };
        $props[$initial] = $props[$initial]->callback ?? $props[$initial];
        if ($tab === 'products') {
            $props['categories'] = fn () => Category::query()->ordered()->get(['id', 'name', 'description']);
        }

        return Inertia::render('Admin/Dashboard', $props)->withViewData(['meta' => $meta, 'noindex' => true]);
    }
}
