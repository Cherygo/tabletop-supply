<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductImages\Pages\CreateProductImage;
use App\Filament\Resources\ProductImages\Pages\EditProductImage;
use App\Filament\Resources\ProductImages\Pages\ListProductImages;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\KitSlotsRelationManager;
use App\Filament\Resources\ProductVariants\Pages\CreateProductVariant;
use App\Filament\Resources\ProductVariants\Pages\EditProductVariant;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\ProductData;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_creates_a_product_and_variant_and_controls_homepage_publication(): void
    {
        $category = Category::factory()->create();
        Livewire::test(CreateProduct::class)->fillForm(['name' => 'Demo Dice', 'slug' => 'demo-dice', 'category_id' => $category->id, 'description' => 'Fictional dice set.', 'sort_order' => 1, 'is_published' => true, 'is_featured' => true, 'specifications' => ['Material' => 'Resin']])->call('create')->assertHasNoFormErrors();
        $product = Product::where('slug', 'demo-dice')->firstOrFail();
        Livewire::test(CreateProductVariant::class)->fillForm(['product_id' => $product->id, 'sku' => 'DEMO-DICE-1', 'name' => 'Standard', 'price_minor' => '24.95', 'position' => 0, 'is_active' => true, 'options' => ['Set' => '7 dice']])->set('data.stock_quantity', 99)->call('create')->assertHasNoFormErrors();
        $variant = $product->variants()->firstOrFail();
        $this->assertSame(2495, $variant->price_minor);
        $this->assertSame(0, $variant->stock_quantity);
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('products', 1)->where('products.0.name', 'Demo Dice'));
        Livewire::test(EditProduct::class, ['record' => $product->slug])->fillForm(['is_published' => false])->call('save')->assertHasNoFormErrors();
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('products', 0));
    }

    public function test_variant_edits_cannot_overwrite_stock_or_move_a_sku_to_another_product(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 8]);
        $originalProduct = $variant->product_id;
        $other = Product::factory()->create();
        Livewire::test(EditProductVariant::class, ['record' => $variant->id])->fillForm(['price_minor' => '35.90', 'name' => 'Updated option'])->set('data.stock_quantity', 999)->set('data.product_id', $other->id)->call('save')->assertHasNoFormErrors();
        $this->assertSame(8, $variant->fresh()->stock_quantity);
        $this->assertSame($originalProduct, $variant->fresh()->product_id);
        $this->assertSame(3590, $variant->fresh()->price_minor);
    }

    public function test_duplicate_skus_and_invalid_prices_are_rejected(): void
    {
        $variant = ProductVariant::factory()->create();
        $other = Product::factory()->create();
        Livewire::test(CreateProductVariant::class)->fillForm(['product_id' => $other->id, 'sku' => $variant->sku, 'name' => 'Other option', 'price_minor' => '1.999', 'position' => 0, 'is_active' => true])->call('create')->assertHasFormErrors(['sku', 'price_minor']);
        $this->assertDatabaseCount('product_variants', 1);
    }

    public function test_image_upload_uses_storage_keys_and_alt_text_and_can_be_replaced(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        Livewire::test(CreateProductImage::class)->assertFormFieldDoesNotExist('position')->fillForm(['product_id' => $product->id, 'alt' => 'Fictional ivory dice', 'upload' => UploadedFile::fake()->image('dice.png', 960, 960)])->call('create')->assertHasNoFormErrors();
        $image = ProductImage::firstOrFail();
        $this->assertSame('public', $image->disk);
        $this->assertSame(0, $image->position);
        $this->assertStringStartsWith('products/', $image->path);
        Storage::disk('public')->assertExists($image->path);
        Livewire::test(ListProductImages::class)->assertSee(Storage::disk('public')->url($image->path));
        $this->assertStringContainsString('/storage/products/', ProductData::image($image)['src']);
        $oldPath = $image->path;
        Livewire::test(EditProductImage::class, ['record' => $image->id])->assertFormFieldDoesNotExist('position')->fillForm(['alt' => 'Replacement demo dice', 'upload' => UploadedFile::fake()->image('replacement.png')])->set('data.position', 99)->call('save')->assertHasNoFormErrors();
        $this->assertNotSame($oldPath, $image->fresh()->path);
        $this->assertSame(0, $image->fresh()->position);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_new_uploads_append_to_each_products_gallery_without_changing_its_main_image(): void
    {
        Storage::fake('public');
        $main = ProductImage::factory()->create(['position' => 0]);
        ProductImage::factory()->for($main->product)->create(['position' => 3]);
        ProductImage::factory()->create(['position' => 50]);
        foreach ([4, 5] as $expectedPosition) {
            Livewire::test(CreateProductImage::class)->fillForm(['product_id' => $main->product_id, 'alt' => 'Additional demo image '.$expectedPosition, 'upload' => UploadedFile::fake()->image('extra-'.$expectedPosition.'.png')])->set('data.position', 0)->call('create')->assertHasNoFormErrors();
            $this->assertDatabaseHas('product_images', ['product_id' => $main->product_id, 'position' => $expectedPosition, 'alt' => 'Additional demo image '.$expectedPosition]);
        }
        $this->assertSame($main->id, $main->product->images()->first()->id);
        $this->assertSame([0, 3, 4, 5], $main->product->images()->pluck('position')->all());
    }

    public function test_invalid_image_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $image = ProductImage::factory()->create(['position' => 0]);
        Livewire::test(CreateProductImage::class)->fillForm(['product_id' => $image->product_id, 'alt' => 'Demo', 'upload' => UploadedFile::fake()->create('not-image.txt', 1, 'text/plain')])->call('create')->assertHasFormErrors(['upload']);
        $this->assertDatabaseCount('product_images', 1);
    }

    public function test_kit_editor_accepts_only_variants_of_the_selected_component(): void
    {
        $kit = Product::factory()->create();
        $component = Product::factory()->create();
        $variant = ProductVariant::factory()->for($component)->create();
        $foreign = ProductVariant::factory()->create();
        Livewire::test(KitSlotsRelationManager::class, ['ownerRecord' => $kit, 'pageClass' => EditProduct::class])->callTableAction('create', data: ['name' => 'Dice', 'component_product_id' => $component->id, 'quantity' => 1, 'position' => 0, 'variants' => [$foreign->id]])->assertHasFormErrors(['variants']);
        $this->assertSame(0, $kit->kitSlots()->count());
        Livewire::test(KitSlotsRelationManager::class, ['ownerRecord' => $kit, 'pageClass' => EditProduct::class])->callTableAction('create', data: ['name' => 'Dice', 'component_product_id' => $component->id, 'quantity' => 1, 'position' => 0, 'variants' => [$variant->id]])->assertHasNoFormErrors();
        $this->assertSame($variant->id, $kit->kitSlots()->firstOrFail()->variants->first()->id);
    }

    public function test_customer_cannot_mount_catalogue_editors_or_kit_manager(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create());
        Livewire::test(CreateProduct::class)->assertForbidden();
        Livewire::test(EditProduct::class, ['record' => $product->slug])->assertForbidden();
        Livewire::test(KitSlotsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])->assertForbidden();
    }

    public function test_revoked_admin_cannot_save_an_already_open_product_editor(): void
    {
        $product = Product::factory()->create();
        $editor = Livewire::test(EditProduct::class, ['record' => $product->slug])->fillForm(['name' => 'Forbidden rename']);
        auth()->user()->forceFill(['is_admin' => false])->save();
        $editor->call('save')->assertForbidden();
        $this->assertNotSame('Forbidden rename', $product->fresh()->name);
    }
}
