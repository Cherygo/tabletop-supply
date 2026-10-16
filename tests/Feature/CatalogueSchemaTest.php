<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogueSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_seeding_is_repeatable_with_unique_skus_and_integer_prices(): void
    {
        $this->seed(CatalogueSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseCount('products', 13);
        $this->assertDatabaseCount('product_variants', 23);
        $this->assertDatabaseCount('product_images', 14);
        $this->assertDatabaseCount('kit_slots', 3);
        $this->assertDatabaseCount('kit_slot_variants', 6);
        $this->assertSame(23, ProductVariant::query()->distinct()->count('sku'));
        $this->assertSame(950, ProductVariant::whereHas('product', fn ($query) => $query->where('slug', 'clear-card-sleeves'))->first()->price_minor);
    }

    public function test_postgresql_enforces_sku_uniqueness(): void
    {
        ProductVariant::factory()->create(['sku' => 'TT-UNIQUE']);
        $this->expectException(QueryException::class);
        ProductVariant::factory()->create(['sku' => 'TT-UNIQUE']);
    }

    public function test_postgresql_rejects_negative_inventory(): void
    {
        $this->expectException(QueryException::class);
        ProductVariant::factory()->create(['stock_quantity' => -1]);
    }

    public function test_postgresql_rejects_negative_prices(): void
    {
        $this->expectException(QueryException::class);
        ProductVariant::factory()->create(['price_minor' => -1]);
    }

    public function test_jsonb_specifications_and_options_round_trip(): void
    {
        $variant = ProductVariant::factory()->create(['options' => ['Size' => '24 × 24 cm']]);
        $this->assertSame('24 × 24 cm', $variant->fresh()->options['Size']);
        $columns = DB::select("SELECT table_name, column_name, data_type FROM information_schema.columns WHERE table_name IN ('products','product_variants') AND column_name IN ('specifications','options')");
        $this->assertCount(2, $columns);
        foreach ($columns as $column) {
            $this->assertSame('jsonb', $column->data_type);
        }
    }

    public function test_relational_ownership_preserves_categories_and_cascades_product_children(): void
    {
        $variant = ProductVariant::factory()->create();
        $product = $variant->product;
        $image = ProductImage::factory()->for($product)->create();
        $product->delete();
        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        $this->assertDatabaseHas('categories', ['id' => $product->category_id]);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();
        $this->expectException(QueryException::class);
        $category->delete();
    }
}
