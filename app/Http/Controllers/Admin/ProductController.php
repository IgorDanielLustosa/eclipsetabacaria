<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class ProductController extends AdminController
{
    public function __construct(private readonly ProductImageService $images) {}

    public function index(): Response
    {
        $this->requirePermission('products.view');
        $products = $this->scoped(Product::query())->with(['variations', 'addons'])->latest()->get()->map(fn (Product $p) => [
            ...$p->only(['id', 'name', 'slug', 'short_description', 'description', 'category_id', 'published', 'stock']),
            'price' => (float) $p->price,
            'legal_status' => $p->legal_status->value,
            'image' => $p->imageUrl(),
            'variations' => $p->variations->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'price' => (float) $v->price, 'stock' => $v->stock, 'active' => $v->active]),
            'addons' => $p->addons->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'price' => (float) $a->price, 'active' => $a->active]),
        ]);

        return $this->page('Admin/Products', [
            'products' => $products,
            'categories' => $this->scoped(Category::query())->ordered()->get(['id', 'name', 'description']),
            'abilities' => ['create' => $this->can('products.create'), 'update' => $this->can('products.update'), 'delete' => $this->can('products.delete')],
        ], 'Produtos');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $path = $request->hasFile('image') ? $this->images->store($request->file('image')) : null;
        try {
            DB::transaction(function () use ($request, $path) {
                $product = Product::create([...$request->productData(), 'store_id' => $this->currentStore()->id, 'image_path' => $path]);
                $this->syncChildren($product->variations(), $request->input('variations', []), ['name', 'price', 'stock', 'active']);
                $this->syncChildren($product->addons(), $request->input('addons', []), ['name', 'price', 'active']);
            });
        } catch (\Throwable $e) {
            $this->images->delete($path);
            throw $e;
        }

        return back()->with('success', 'Produto salvo.');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->ensureInStore($product);
        $data = $request->productData();
        $old = $product->image_path;
        $new = $request->hasFile('image') ? $this->images->store($request->file('image')) : null;
        if ($new) {
            $data['image_path'] = $new;
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        try {
            DB::transaction(function () use ($product, $data, $request) {
                $product->update($data);
                $this->syncChildren($product->variations(), $request->input('variations', []), ['name', 'price', 'stock', 'active']);
                $this->syncChildren($product->addons(), $request->input('addons', []), ['name', 'price', 'active']);
            });
        } catch (\Throwable $e) {
            $this->images->delete($new);
            throw $e;
        }
        if (array_key_exists('image_path', $data) && $old !== $data['image_path']) {
            $this->images->delete($old);
        }

        return back()->with('success', 'Produto salvo.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->requirePermission('products.delete');
        $this->ensureInStore($product);
        $path = $product->image_path;
        $product->delete();
        $this->images->delete($path);

        return back()->with('success', 'Produto excluído.');
    }

    /** Cria/atualiza/remove variações ou adicionais; IDs de outros produtos são ignorados (anti-IDOR). */
    private function syncChildren(HasMany $relation, array $rows, array $fields): void
    {
        $keep = [];
        foreach ($rows as $i => $row) {
            $values = collect($row)->only($fields)->all();
            $values['active'] = filter_var($row['active'] ?? true, FILTER_VALIDATE_BOOLEAN);
            if (in_array('stock', $fields, true)) {
                $values['stock'] = ($row['stock'] ?? '') === '' ? null : (int) $row['stock'];
            }
            $values['sort_order'] = $i;
            $existing = ! empty($row['id']) ? (clone $relation)->whereKey((int) $row['id'])->first() : null;
            if ($existing) {
                $existing->update($values);
                $keep[] = $existing->id;
            } else {
                $keep[] = $relation->create($values)->id;
            }
        }
        (clone $relation)->whereNotIn('id', $keep ?: [0])->get()->each->delete();
    }
}
