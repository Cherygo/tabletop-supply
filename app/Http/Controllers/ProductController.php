<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RestockSubscription;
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
        $product->load(['category', 'images', 'kitSlots.component.images', 'kitSlots.variants' => fn ($query) => $query->where('is_active', true), 'variants' => fn ($query) => $query->where('is_active', true)]);
        if ($product->kitSlots->isNotEmpty()) {
            $slots = ProductData::kitSlots($product);
            $selection = $request->query('slots', []);
            abort_unless(is_array($selection), 404);
            foreach ($selection as $slotId => $variantId) {
                $slot = collect($slots)->firstWhere('id', (int) $slotId);
                abort_unless($slot && is_string($variantId) && ctype_digit($variantId) && collect($slot['variants'])->contains('id', (int) $variantId), 404);
            }

            return Inertia::render('Kit', ['product' => ProductData::detail($product), 'slots' => $slots, 'selectedSlots' => (object) $selection, 'addUrl' => route('kits.store', $product, absolute: false)]);
        }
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
            'restock' => [
                'url' => route('restock.show', $selected, absolute: false),
                'active' => $request->user() ? RestockSubscription::where('user_id', $request->user()->id)->where('product_variant_id', $selected->id)->whereNull('cancelled_at')->whereNull('notified_at')->exists() : false,
            ],
            'relatedProducts' => $catalogue->build(['category' => $product->category->slug])
                ->where('products.id', '!=', $product->id)->limit(4)->get()
                ->map(fn ($related) => ProductData::card($related)),
        ]);
    }
}
