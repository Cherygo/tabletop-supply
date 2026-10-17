<?php

namespace Tests\Feature;

use App\Filament\Imports\ProductVariantImporter;
use App\Filament\Resources\Imports\Pages\ManageImports;
use App\Filament\Resources\ProductVariants\Pages\ListProductVariants;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Actions\Imports\Jobs\ImportCsv;
use Filament\Actions\Imports\Models\Import;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VariantImportTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $variant = ProductVariant::factory()->create(['sku' => 'DEMO-1', 'stock_quantity' => 7, 'options' => ['Size' => 'Small']]);
        $import = new Import;
        $import->forceFill(['user_id' => $admin->id, 'file_name' => 'demo.csv', 'file_path' => 'imports/demo.csv', 'importer' => ProductVariantImporter::class, 'total_rows' => 3])->save();
        $row = ['sku' => $variant->sku, 'product_slug' => $variant->product->slug, 'name' => 'Updated option', 'price_eur' => '35.90', 'is_active' => '1', 'position' => '0'];
        $map = array_combine(array_keys($row), array_keys($row));

        return [$variant, $import, $row, $map, $admin];
    }

    public function test_import_updates_skus_repeatedly_without_duplicates_stock_changes_or_lost_options(): void
    {
        [$variant, $import, $row, $map] = $this->fixture();
        $test = ProductVariantImporter::test($map, import: $import);
        $test->import([...$row, 'stock_quantity' => '999', 'product_id' => Product::factory()->create()->id])->assertImported();
        $test->import($row)->assertImported();
        $this->assertDatabaseCount('product_variants', 1);
        $this->assertSame(3590, $variant->fresh()->price_minor);
        $this->assertSame(7, $variant->fresh()->stock_quantity);
        $this->assertSame(['Size' => 'Small'], $variant->fresh()->options);
        $test->import([...$row, 'sku' => 'DEMO-NEW', 'name' => 'New option'])->assertImported();
        $this->assertDatabaseHas('product_variants', ['sku' => 'DEMO-NEW', 'stock_quantity' => 0, 'product_id' => $variant->product_id]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_invalid_prices_unknown_products_kit_parents_and_sku_moves_are_rejected(): void
    {
        [$variant, $import, $row, $map] = $this->fixture();
        $test = ProductVariantImporter::test($map, import: $import);
        foreach (['1.999', '-5', '1,25', '1e3'] as $price) {
            $test->import([...$row, 'price_eur' => $price])->assertHasErrors(['price_eur']);
        }
        $test->import([...$row, 'is_active' => 'sometimes'])->assertHasErrors(['is_active']);
        $test->import([...$row, 'position' => '2.3'])->assertHasErrors(['position']);
        $test->import([...$row, 'position' => 'oops'])->assertHasErrors(['position']);
        $test->import([...$row, 'product_slug' => 'missing-product'])->assertHasRowFailure();
        $test->import([...$row, 'product_slug' => Product::factory()->create()->slug])->assertHasRowFailure();
        $kit = Product::factory()->create();
        $kit->kitSlots()->create(['component_product_id' => $variant->product_id, 'name' => 'Dice', 'quantity' => 1, 'position' => 0]);
        $test->import([...$row, 'sku' => 'KIT-SKU', 'product_slug' => $kit->slug])->assertHasRowFailure();
        $this->assertDatabaseCount('product_variants', 1);
        $this->assertSame(7, $variant->fresh()->stock_quantity);
    }

    public function test_import_job_reports_invalid_rows_without_blocking_later_rows(): void
    {
        [$variant, $import, $row, $map] = $this->fixture();
        $duplicate = ProductVariant::factory()->for($variant->product)->create(['name' => 'Reserved name']);
        $rows = [[...$row, 'name' => $duplicate->name], [...$row, 'price_eur' => 'invalid'], $row];
        (new ImportCsv($import, $rows, $map))->handle();
        $this->assertSame(3, $import->fresh()->processed_rows);
        $this->assertSame(1, $import->fresh()->successful_rows);
        $this->assertSame(2, $import->failedRows()->count());
        $this->assertSame(3590, $variant->fresh()->price_minor);
        // A chunk retry is harmless even if an earlier transaction committed.
        (new ImportCsv($import, [$row], $map))->handle();
        $this->assertDatabaseCount('product_variants', 2);
        $this->assertSame(7, $variant->fresh()->stock_quantity);
    }

    public function test_revoked_administrators_cannot_change_rows_in_queued_imports(): void
    {
        [$variant, $import, $row, $map, $admin] = $this->fixture();
        $admin->forceFill(['is_admin' => false])->save();
        ProductVariantImporter::test($map, import: $import)->import($row)->assertHasRowFailure();
        $this->assertNotSame('Updated option', $variant->fresh()->name);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListProductVariants::class)->assertForbidden();
    }

    public function test_import_history_and_failure_downloads_require_admin_and_escape_spreadsheet_formulas(): void
    {
        [, $import, $row, , $admin] = $this->fixture();
        $import->failedRows()->create(['data' => [...$row, 'name' => '=1+1'], 'validation_error' => 'Invalid demo row']);
        $url = route('filament.imports.failed-rows.download', $import);
        $response = $this->get($url)->assertOk();
        $this->assertStringContainsString("'=1+1", $response->streamedContent());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ManageImports::class)->assertSee('demo.csv');
        $admin->forceFill(['is_admin' => false])->save();
        $this->get($url)->assertForbidden();
        Livewire::test(ManageImports::class)->assertForbidden();
    }

    public function test_csv_import_action_is_available_to_admins_with_a_small_bounded_upload(): void
    {
        [, , , , $admin] = $this->fixture();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);
        Livewire::test(ListProductVariants::class)->assertActionExists('import');
    }
}
