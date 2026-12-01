<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Imagens de produtos ficam em disco privado (storage/app/private), nunca em public/.
 * Só são entregues a: clientes aptos (produto visível) ou equipe com products.view na loja do produto.
 * Visitantes recebem 404 (não revela existência). Sem cache público/compartilhado.
 */
class ProductImageController extends Controller
{
    public function show(Request $request, Product $product, ProductImageService $images): BinaryFileResponse
    {
        $user = $request->user();
        $allowed = $user && $product->image_path && (
            ($user->isEligibleCustomer() && $product->isPubliclyVisible() && $product->store?->active)
            || $user->hasPermission('products.view', $product->store_id)
        );
        abort_unless($allowed, 404);

        $path = $images->absolutePath($product->image_path);
        abort_if($path === null, 404);

        $response = response()->file($path, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
            'Content-Disposition' => 'inline; filename="produto.webp"',
            'Vary' => 'Cookie',
        ]);
        // BinaryFileResponse é "public" por padrão: força cache somente no navegador do usuário
        // (CDN/proxy da hospedagem não pode armazenar nem servir a terceiros).
        $response->setPrivate();
        $response->setMaxAge(3600);

        return $response;
    }
}
