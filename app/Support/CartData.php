<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\CartManager;
use Illuminate\Support\Collection;

class CartData
{
    public static function from(?Cart $cart): array
    {
        return self::fromItems($cart?->items()->with(['variant.product.images'])->get() ?? collect());
    }

    /** @param  Collection<int, CartItem>  $items  with variant.product.images loaded */
    public static function fromItems(Collection $items): array
    {
        $lines = $items->map(function (CartItem $item): array {
            $variant = $item->variant;
            $product = $variant->product;
            $published = $product->is_published && $variant->is_active;
            $issue = ! $published ? 'This item is no longer available.' : ($variant->stock_quantity === 0 ? 'Out of stock.' : ($item->quantity > $variant->stock_quantity ? 'Only '.$variant->stock_quantity.($variant->stock_quantity === 1 ? ' is' : ' are').' available. Reduce the quantity.' : null));

            return [
                'id' => $item->id, 'variant_id' => $variant->id, 'name' => $product->name, 'variant_name' => $variant->name,
                'product_url' => $published ? route('products.show', ['product' => $product, 'variant' => $variant->id], absolute: false) : null,
                'image' => $product->images->isNotEmpty() ? ProductData::image($product->images->first()) : null,
                'quantity' => $item->quantity, 'price_minor' => $variant->price_minor,
                'total_minor' => $variant->price_minor * $item->quantity,
                'max_quantity' => $published ? min(CartManager::MAX_QUANTITY, $variant->stock_quantity) : 0,
                'issue' => $issue,
                'update_url' => route('cart.update', $item, absolute: false),
                'remove_url' => route('cart.destroy', $item, absolute: false),
            ];
        });

        return ['items' => $lines, 'quantity' => $items->sum('quantity'), 'subtotal_minor' => $lines->sum('total_minor'), 'has_issues' => $lines->contains(fn (array $line) => $line['issue'] !== null)];
    }
}
