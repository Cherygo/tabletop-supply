<?php

namespace App\Queries;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\PriceInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CatalogueQuery
{
    public function build(array $filters = []): Builder
    {
        $prices = ProductVariant::query()
            ->where('is_active', true)
            ->selectRaw('product_id, MIN(price_minor) AS price_minor, BOOL_OR(stock_quantity > 0) AS in_stock, COUNT(*) AS variant_count, MIN(id) AS cart_variant_id')
            ->groupBy('product_id');

        $slotPrices = DB::table('kit_slots')
            ->join('kit_slot_variants', 'kit_slots.id', '=', 'kit_slot_variants.kit_slot_id')
            ->join('product_variants', 'product_variants.id', '=', 'kit_slot_variants.product_variant_id')
            ->join('products', 'products.id', '=', 'kit_slots.component_product_id')
            ->where('product_variants.is_active', true)->where('products.is_published', true)
            ->selectRaw('kit_slots.id, kit_slots.product_id, MIN(price_minor) * kit_slots.quantity AS price_minor, BOOL_OR(stock_quantity >= kit_slots.quantity) AS in_stock')
            ->groupBy('kit_slots.id');
        $kitPrices = DB::query()->fromSub($slotPrices, 'slot_prices')
            ->selectRaw('product_id, SUM(price_minor) AS price_minor, BOOL_AND(in_stock) AS in_stock, 0 AS variant_count, NULL::bigint AS cart_variant_id')
            ->groupBy('product_id')
            ->havingRaw('COUNT(*) = (SELECT COUNT(*) FROM kit_slots WHERE kit_slots.product_id = slot_prices.product_id)');
        $prices->unionAll($kitPrices);

        $query = Product::query()
            ->joinSub($prices, 'variant_prices', 'products.id', '=', 'variant_prices.product_id')
            ->select('products.*', 'variant_prices.price_minor', 'variant_prices.in_stock', 'variant_prices.variant_count', 'variant_prices.cart_variant_id')
            ->where('products.is_published', true)
            ->with(['category', 'images', 'variants' => fn ($query) => $query->where('is_active', true), 'kitSlots.component.images', 'kitSlots.variants' => fn ($query) => $query->where('is_active', true)]);

        if (isset($filters['q']) && $filters['q'] !== '') {
            $search = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']).'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('products.name', 'ilike', $search)
                    ->orWhere('products.description', 'ilike', $search)
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'ilike', $search))
                    ->orWhereHas('variants', fn (Builder $variant) => $variant->where('is_active', true)->where('sku', 'ilike', $search));
            });
        }
        if (isset($filters['category']) && $filters['category'] !== '') {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category']));
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $filter => $operator) {
            if (isset($filters[$filter]) && $filters[$filter] !== '') {
                $query->where('variant_prices.price_minor', $operator, PriceInput::minorUnits((string) $filters[$filter]));
            }
        }

        match ($filters['sort'] ?? 'featured') {
            'price-asc' => $query->orderBy('variant_prices.price_minor'),
            'price-desc' => $query->orderByDesc('variant_prices.price_minor'),
            'name' => $query->orderBy('products.name'),
            'newest' => $query->orderByDesc('products.created_at'),
            default => $query->orderByDesc('products.is_featured')->orderBy('products.sort_order'),
        };

        return ($filters['sort'] ?? '') === 'newest' ? $query->orderByDesc('products.id') : $query->orderBy('products.id');
    }
}
