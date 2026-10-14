<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_product_page_exposes_active_variants_ordered_images_and_specifications(): void
    {
        $product = Product::factory()->create(['slug' => 'walnut-tray', 'specifications' => ['Material' => 'Walnut']]);
        $small = ProductVariant::factory()->for($product)->create(['name' => 'Small', 'stock_quantity' => 0, 'position' => 0]);
        $large = ProductVariant::factory()->for($product)->create(['name' => 'Large', 'price_minor' => 3800, 'stock_quantity' => 4, 'position' => 1]);
        ProductVariant::factory()->for($product)->create(['name' => 'Hidden', 'is_active' => false]);
        ProductImage::factory()->for($product)->create(['position' => 1, 'alt' => 'Detail']);
        ProductImage::factory()->for($product)->create(['position' => 0, 'alt' => 'Whole tray']);

        $this->get(route('products.show', $product))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Product')->where('product.slug', 'walnut-tray')->has('product.variants', 2)
            ->where('product.variants.0.id', $small->id)->where('product.variants.1.price_minor', 3800)
            ->where('product.specifications.Material', 'Walnut')->where('product.images.0.alt', 'Whole tray')
            ->where('product.images.0.src', '/images/storefront/aether-dice-960.webp')
            ->where('selectedVariantId', $large->id));
    }

    public function test_variant_selection_is_addressable_even_when_out_of_stock(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($product)->create(['stock_quantity' => 0]);
        $this->get(route('products.show', ['product' => $product, 'variant' => $variant->id]))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('selectedVariantId', $variant->id)->where('product.variants.0.stock_quantity', 0));
    }

    public function test_unpublished_products_and_products_without_active_variants_are_not_public(): void
    {
        $draft = Product::factory()->create(['is_published' => false]);
        ProductVariant::factory()->for($draft)->create();
        $empty = Product::factory()->create();
        $this->get(route('products.show', $draft))->assertNotFound();
        $this->get(route('products.show', $empty))->assertNotFound();
        $this->get('/products/not-a-product')->assertNotFound();
    }

    public function test_foreign_inactive_and_malformed_variant_ids_are_rejected(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();
        $foreign = ProductVariant::factory()->create();
        $hidden = ProductVariant::factory()->for($product)->create(['name' => 'Hidden', 'is_active' => false]);
        foreach ([$foreign->id, $hidden->id, '1bad', ['bad']] as $id) {
            $this->get(route('products.show', ['product' => $product, 'variant' => $id]))->assertNotFound();
        }
    }

    public function test_related_products_are_public_and_in_the_same_category(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();
        $related = Product::factory()->create(['category_id' => $product->category_id]);
        ProductVariant::factory()->for($related)->create();
        $other = Product::factory()->create();
        ProductVariant::factory()->for($other)->create();
        $draft = Product::factory()->create(['category_id' => $product->category_id, 'is_published' => false]);
        ProductVariant::factory()->for($draft)->create();
        $this->get(route('products.show', $product))->assertInertia(fn (Assert $page) => $page
            ->has('relatedProducts', 1)->where('relatedProducts.0.id', $related->id));
    }

    public function test_product_with_no_images_has_an_empty_gallery(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();
        $this->get(route('products.show', $product))->assertInertia(fn (Assert $page) => $page->has('product.images', 0));
    }
}
