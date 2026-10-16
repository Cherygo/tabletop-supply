<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function product(string $name, int $price, array $attributes = []): Product
    {
        $product = Product::factory()->create(['name' => $name, ...$attributes]);
        ProductVariant::factory()->for($product)->create(['price_minor' => $price]);

        return $product;
    }

    public function test_the_seeded_catalogue_is_paginated_and_filters_are_preserved(): void
    {
        $this->assertSame('/catalog', route('catalogue.index', absolute: false));
        $this->seed(CatalogueSeeder::class);
        $this->get(route('catalogue.index', ['sort' => 'price-asc']))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Catalogue')->has('products.data', 8)->where('products.total', 13)
            ->where('products.data.0.name', 'Clear Card Sleeves')
            ->where('products.data.0.price_minor', 950)
            ->where('filters.sort', 'price-asc')
            ->where('products.next_page_url', fn ($url) => str_contains($url, 'sort=price-asc') && str_contains($url, 'page=2'))
            ->has('categories', 6));

        $this->get(route('catalogue.index', ['page' => 2]))->assertInertia(fn (Assert $page) => $page->has('products.data', 5));
    }

    public function test_category_search_price_and_sort_work_together(): void
    {
        $category = Category::factory()->create(['slug' => 'trays']);
        $this->product('Walnut Compact', 1800, ['category_id' => $category->id]);
        $this->product('Walnut Wide', 2850, ['category_id' => $category->id]);
        $this->product('Walnut Oversized', 3900, ['category_id' => $category->id]);
        $this->product('Different Piece', 2400);

        $this->get(route('catalogue.index', ['q' => 'walnut', 'category' => 'trays', 'min_price' => '20.00', 'max_price' => '30.00', 'sort' => 'price-desc']))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)->where('products.data.0.name', 'Walnut Wide')
            ->where('products.data.0.price_minor', 2850)->where('filters.min_price', '20.00'));
    }

    public function test_public_catalogue_ignores_unpublished_products_and_inactive_variants(): void
    {
        $this->product('Draft', 100, ['is_published' => false]);
        Product::factory()->create(['name' => 'No SKU']);
        $inactive = Product::factory()->create(['name' => 'Archived SKU']);
        ProductVariant::factory()->for($inactive)->create(['is_active' => false]);

        $visible = $this->product('Published', 2400);
        ProductVariant::factory()->for($visible)->create(['name' => 'Archived', 'price_minor' => 1, 'is_active' => false]);
        $this->get(route('catalogue.index'))->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)->where('products.data.0.name', 'Published')
            ->where('products.data.0.price_minor', 2400)->where('products.data.0.variant_count', 1));
    }

    public function test_price_filter_uses_the_lowest_active_variant_price(): void
    {
        $product = $this->product('Two sizes', 1500);
        ProductVariant::factory()->for($product)->create(['name' => 'Large', 'price_minor' => 3000]);
        $this->get(route('catalogue.index', ['min_price' => 20]))->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
        $this->get(route('catalogue.index', ['min_price' => 0, 'max_price' => '15.00']))->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)->where('products.data.0.price_minor', 1500));
    }

    public function test_search_treats_sql_wildcards_literally_and_handles_zero(): void
    {
        $this->product('100% Collection', 1000)->variants()->update(['sku' => 'PERCENT-SET']);
        $this->product('Other Collection', 1200)->variants()->update(['sku' => 'OTHER-SET']);
        $this->get(route('catalogue.index', ['q' => '%']))->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', '100% Collection'));
        $this->get(route('catalogue.index', ['q' => '0']))->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', '100% Collection'));
    }

    public function test_search_can_find_a_case_insensitive_sku(): void
    {
        $product = $this->product('Set', 1000);
        $variant = $product->variants()->first();
        $variant->update(['sku' => 'TT-EXACT-123']);
        $this->get(route('catalogue.index', ['q' => 'tt-exact-123']))->assertInertia(fn (Assert $page) => $page->has('products.data', 1));
    }

    public function test_invalid_filters_are_rejected_with_field_errors(): void
    {
        $this->getJson(route('catalogue.index', ['min_price' => '30.00', 'max_price' => '20.00']))
            ->assertUnprocessable()->assertJsonValidationErrors('max_price');
        $this->getJson(route('catalogue.index', ['min_price' => '1.999', 'sort' => 'invalid', 'page' => 0, 'q' => ['bad']]))
            ->assertUnprocessable()->assertJsonValidationErrors(['min_price', 'sort', 'page', 'q']);
        $this->getJson(route('catalogue.index', ['category' => 'missing']))->assertUnprocessable()->assertJsonValidationErrors('category');
    }

    public function test_out_of_stock_products_remain_visible_and_unknown_search_is_empty(): void
    {
        $product = $this->product('Sold out', 1200);
        $product->variants()->update(['stock_quantity' => 0]);
        $this->get(route('catalogue.index'))->assertInertia(fn (Assert $page) => $page->where('products.data.0.in_stock', false));
        $this->get(route('catalogue.index', ['q' => 'nothing-matches']))->assertInertia(fn (Assert $page) => $page->has('products.data', 0)->where('products.total', 0));
    }

    public function test_sorting_is_stable_at_equal_prices_and_featured_is_first(): void
    {
        $first = $this->product('B', 1200);
        $second = $this->product('A', 1200, ['is_featured' => true]);
        $this->get(route('catalogue.index', ['sort' => 'price-asc']))->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.id', $first->id)->where('products.data.1.id', $second->id));
        $this->get(route('catalogue.index'))->assertInertia(fn (Assert $page) => $page->where('products.data.0.id', $second->id));
        $this->get(route('catalogue.index', ['sort' => 'name']))->assertInertia(fn (Assert $page) => $page->where('products.data.0.name', 'A'));
    }

    public function test_homepage_uses_featured_database_products_and_changes_with_catalogue_edits(): void
    {
        $this->seed(CatalogueSeeder::class);
        Product::where('slug', 'aether-dice-set')->update(['name' => 'Updated Aether Set']);
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')->has('products', 4)->where('kitUrl', '/products/game-night-kit')
            ->where('products.0.name', 'Updated Aether Set')
            ->where('products.0.url', '/products/aether-dice-set'));
    }

    public function test_cards_expose_only_active_variants_for_quick_add(): void
    {
        $product = $this->product('Single', 1200);
        $variant = $product->variants()->first();
        $this->get(route('catalogue.index'))->assertInertia(fn (Assert $page) => $page->where('products.data.0.cart_variant_id', $variant->id));
        ProductVariant::factory()->for($product)->create(['name' => 'Archived', 'is_active' => false]);
        $this->get(route('catalogue.index'))->assertInertia(fn (Assert $page) => $page->where('products.data.0.cart_variant_id', $variant->id));
        $large = ProductVariant::factory()->for($product)->create(['name' => 'Large', 'price_minor' => 2400]);
        $this->get(route('catalogue.index'))->assertInertia(fn (Assert $page) => $page->where('products.data.0.cart_variant_id', null)->has('products.data.0.variants', 2)->where('products.data.0.variants.1.id', $large->id)->where('products.data.0.variants.1.price_minor', 2400));
    }
}
