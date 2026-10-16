<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWishlistItemRequest;
use App\Models\ProductVariant;
use App\Models\WishlistItem;
use App\Support\ProductData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class WishlistController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', WishlistItem::class);
        $items = WishlistItem::where('user_id', $request->user()->id)->with('variant.product.images')->latest('id')->paginate(12)->through(function (WishlistItem $item): array {
            $variant = $item->variant;
            $product = $variant->product;
            $published = $product->is_published && $variant->is_active;

            return ['id' => $item->id, 'variant_id' => $variant->id, 'name' => $product->name, 'variant_name' => $variant->name, 'price_minor' => $variant->price_minor, 'in_stock' => $published && $variant->stock_quantity > 0, 'availability' => ! $published ? 'No longer available' : ($variant->stock_quantity > 0 ? 'In stock' : 'Out of stock'), 'product_url' => $published ? route('products.show', ['product' => $product, 'variant' => $variant->id], absolute: false) : null, 'image' => $product->images->isNotEmpty() ? ProductData::image($product->images->first()) : null];
        });

        if ($items->currentPage() > $items->lastPage()) {
            return to_route('wishlist.index', ['page' => $items->lastPage()]);
        }

        return Inertia::render('Wishlist', ['items' => $items]);
    }

    public function store(StoreWishlistItemRequest $request): RedirectResponse
    {
        Gate::authorize('create', WishlistItem::class);
        $variant = ProductVariant::with('product')->findOrFail($request->integer('variant_id'));
        if (! $variant->is_active || ! $variant->product->is_published) {
            throw ValidationException::withMessages(['variant_id' => 'This option is no longer available to save.']);
        }
        WishlistItem::firstOrCreate(['user_id' => $request->user()->id, 'product_variant_id' => $variant->id]);

        return back()->with('status', 'Saved for your next session.');
    }

    public function destroy(Request $request, ProductVariant $variant): RedirectResponse
    {
        $item = WishlistItem::where('user_id', $request->user()->id)->where('product_variant_id', $variant->id)->first();
        if ($item) {
            Gate::authorize('delete', $item);
            $item->delete();
        }

        return back()->with('status', 'Removed from Next session.');
    }
}
