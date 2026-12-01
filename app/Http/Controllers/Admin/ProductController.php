<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function __construct(private readonly ProductImageService $images) {}

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->productData();
        $path = $request->hasFile('image') ? $this->images->store($request->file('image')) : null;

        try {
            Product::create([...$data, 'image_path' => $path]);
        } catch (\Throwable $e) {
            $this->images->delete($path);
            throw $e;
        }

        return back()->with('success', 'Produto salvo.');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->productData();
        $old = $product->image_path;
        $new = $request->hasFile('image') ? $this->images->store($request->file('image')) : null;

        if ($new) {
            $data['image_path'] = $new;
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        try {
            DB::transaction(fn () => $product->update($data));
        } catch (\Throwable $e) {
            $this->images->delete($new);
            throw $e;
        }

        // Remove o arquivo antigo somente após o banco confirmar a troca.
        if (array_key_exists('image_path', $data) && $old !== $data['image_path']) {
            $this->images->delete($old);
        }

        return back()->with('success', 'Produto salvo.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $path = $product->image_path;
        $product->delete();
        $this->images->delete($path);

        return back()->with('success', 'Produto excluído.');
    }
}
