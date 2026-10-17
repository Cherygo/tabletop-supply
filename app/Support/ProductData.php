<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Storage;

class ProductData
{
    public static function image(ProductImage $image): array
    {
        return [
            'src' => Storage::disk($image->disk)->url($image->path),
            'srcset' => $image->small_path !== $image->path && $image->small_width < $image->width ? Storage::disk($image->disk)->url($image->small_path).' '.$image->small_width.'w, '.Storage::disk($image->disk)->url($image->path).' '.$image->width.'w' : null,
            'alt' => $image->alt,
            'width' => $image->width,
            'height' => $image->height,
        ];
    }

    public static function card(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'url' => route('products.show', $product, absolute: false),
            'category' => $product->category->name,
            'category_slug' => $product->category->slug,
            'price_minor' => $product->price_minor,
            'in_stock' => $product->in_stock,
            'variant_count' => $product->variant_count,
            'cart_variant_id' => $product->variant_count === 1 ? (int) $product->cart_variant_id : null,
            'variants' => $product->variants->map(fn (ProductVariant $variant) => self::variant($variant))->values(),
            'kit_slots' => self::kitSlots($product),
            'kit_cart_url' => route('kits.store', $product, absolute: false),
            'image' => $product->images->isNotEmpty() ? self::image($product->images->first()) : null,
        ];
    }

    public static function kitSlots(Product $product): array
    {
        return $product->kitSlots->map(fn ($slot) => [
            'id' => $slot->id, 'name' => $slot->name, 'quantity' => $slot->quantity,
            'product_name' => $slot->component->name,
            'product_url' => route('products.show', $slot->component, absolute: false),
            'image' => $slot->component->images->isNotEmpty() ? self::image($slot->component->images->first()) : null,
            'variants' => $slot->component->is_published ? $slot->variants->map(fn ($variant) => self::variant($variant))->values()->all() : [],
        ])->all();
    }

    public static function variant(ProductVariant $variant): array
    {
        return [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'restock_url' => route('restock.show', $variant, absolute: false),
            'name' => $variant->name,
            'options' => $variant->options,
            'price_minor' => $variant->price_minor,
            'stock_quantity' => $variant->stock_quantity,
        ];
    }

    public static function detail(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'url' => route('products.show', $product, absolute: false),
            'category' => $product->category->name,
            'category_slug' => $product->category->slug,
            'description' => $product->description,
            'specifications' => $product->specifications,
            'variants' => $product->variants->map(fn (ProductVariant $variant) => self::variant($variant))->values(),
            'images' => $product->images->map(fn (ProductImage $image) => self::image($image))->values(),
        ];
    }
}
