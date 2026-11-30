<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serve imagens privadas de produtos. Visitantes só acessam imagens de produtos
 * publicados e aprovados; a equipe acessa todas (equivalente à política do bucket privado).
 */
class ProductImageController extends Controller
{
    public function show(Request $request, Product $product, ProductImageService $images): BinaryFileResponse
    {
        $staff = (bool) $request->user()?->isStaff();
        abort_unless($product->image_path && ($product->isPubliclyVisible() || $staff), 404);

        $path = $images->absolutePath($product->image_path);
        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => $staff && ! $product->isPubliclyVisible()
                ? 'private, no-store'
                : 'public, max-age=604800, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
