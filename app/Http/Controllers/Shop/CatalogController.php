<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Catálogo privado: rota protegida por auth + customer (ver routes/web.php). */
class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'categoria' => ['nullable', 'uuid'],
        ]);

        $products = Product::query()->visible()
            ->when($data['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('short_description', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->when($data['categoria'] ?? null, fn ($q, $c) => $q->where('category_id', $c))
            ->orderBy('name')
            ->paginate(24)->withQueryString()
            ->through(fn (Product $p) => $p->toCard());

        $meta = ['title' => 'Catálogo | ECLIPSE', 'description' => 'Catálogo exclusivo para clientes.'];

        return Inertia::render('Shop/Catalog', [
            'products' => $products,
            'categories' => Category::query()->whereHas('products', fn ($q) => $q->visible())->ordered()->get(['id', 'name']),
            'filters' => ['q' => $data['q'] ?? '', 'categoria' => $data['categoria'] ?? null],
            'meta' => $meta,
        ])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function show(string $slug): Response
    {
        $product = Product::query()->visible()->with(['category:id,name',
            'variations' => fn ($q) => $q->where('active', true),
            'addons' => fn ($q) => $q->where('active', true)])
            ->where('slug', $slug)->firstOrFail();

        $meta = ['title' => "{$product->name} | ECLIPSE", 'description' => 'Catálogo exclusivo para clientes.'];

        return Inertia::render('Shop/Product', [
            'product' => [
                ...$product->toCard(),
                'description' => $product->description,
                'category' => $product->category?->name,
                'stock' => $product->stock,
                'variations' => $product->variations->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'price' => (float) $v->price,
                    'available' => $v->stock === null || $v->stock > 0]),
                'addons' => $product->addons->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'price' => (float) $a->price]),
            ],
            'meta' => $meta,
        ])->withViewData(['meta' => $meta, 'noindex' => true]);
    }
}
