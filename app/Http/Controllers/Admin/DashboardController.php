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
 * Painel administrativo (página única com abas). Apenas os dados da aba ativa
 * são carregados; as demais abas usam partial reloads (Inertia::optional).
 */
class DashboardController extends Controller
{
    /** Aba => props necessárias. */
    private const TAB_PROPS = [
        'info' => ['settings'],
        'cats' => ['categories'],
        'products' => ['products', 'categories'],
        'zones' => ['zones'],
        'msgs' => ['messages'],
        'log' => ['activity'],
        'users' => ['users'],
    ];

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'info');
        if (! isset(self::TAB_PROPS[$tab]) || (in_array($tab, ['log', 'users'], true) && ! $user->isAdmin())) {
            $tab = 'info';
        }

        $loaders = [
            'settings' => fn () => SiteSetting::current()->toPublicArray(),
            'categories' => fn () => Category::query()->ordered()->get(['id', 'name', 'description']),
            'products' => fn () => Product::query()->latest()->get()->map(fn (Product $p) => [
                ...$p->only(['id', 'name', 'slug', 'short_description', 'description', 'category_id', 'published']),
                'legal_status' => $p->legal_status->value,
                'image' => $p->imageUrl(),
            ]),
            'zones' => fn () => DeliveryZone::query()->ordered()->get(),
            'messages' => fn () => ContactMessage::query()->latest()->limit(200)->get(),
            'activity' => fn () => $user->isAdmin()
                ? AdminActivity::query()->with('user:id,name,email')->latest('created_at')->limit(200)->get()
                : [],
            'users' => fn () => $user->isAdmin()
                ? User::query()->orderBy('name')->get(['id', 'name', 'email', 'role', 'last_login_at'])
                : [],
        ];

        $props = [];
        foreach ($loaders as $key => $loader) {
            $props[$key] = in_array($key, self::TAB_PROPS[$tab], true) ? $loader : Inertia::optional($loader);
        }

        $meta = ['title' => 'Painel administrativo | ECLIPSE', 'description' => 'Gestão de conteúdo da ECLIPSE Tabacaria e Acessórios.'];

        return Inertia::render('Admin/Dashboard', [
            ...$props,
            'meta' => $meta,
            'tab' => $tab,
            'unread' => fn () => ContactMessage::query()->where('read', false)->count(),
        ])->withViewData(['meta' => $meta, 'noindex' => true]);
    }
}
