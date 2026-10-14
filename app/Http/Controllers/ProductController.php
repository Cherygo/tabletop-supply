<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Queries\CatalogueQuery;
use App\Support\ProductData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __invoke(Request $request, Product $product, CatalogueQuery $catalogue): Response
    {
        abort_unless($product->is_published, 404);
        $product->load(['category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)]);
        abort_if($product->variants->isEmpty(), 404);

        $requestedVariant = $request->query('variant');
        if ($requestedVariant !== null) {
            abort_unless(is_string($requestedVariant) && ctype_digit($requestedVariant), 404);
            $selected = $product->variants->firstWhere('id', (int) $requestedVariant);
            abort_unless($selected, 404);
        } else {
            $selected = $product->variants->first(fn ($variant) => $variant->stock_quantity > 0) ?? $product->variants->first();
        }

        return Inertia::render('Product', [
            'product' => ProductData::detail($product),
            'selectedVariantId' => $selected->id,
            'relatedProducts' => $catalogue->build(['category' => $product->category->slug])
                ->where('products.id', '!=', $product->id)->limit(4)->get()
                ->map(fn ($related) => ProductData::card($related)),
        ]);
    }
}
