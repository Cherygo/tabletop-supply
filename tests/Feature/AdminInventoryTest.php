<?php

namespace Tests\Feature;

use App\Actions\AdjustInventory;
use App\Filament\Resources\ProductVariants\Pages\ListProductVariants;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AdminInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_adjustments_use_current_stock_record_the_actor_and_retry_once(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 10]);
        $key = (string) Str::uuid();
        $action = app(AdjustInventory::class);
        $first = $action->execute(auth()->user(), $variant, -3, 'Damaged demo items', $key);
        $retry = $action->execute(auth()->user(), $variant, -3, 'Damaged demo items', $key);
        $this->assertSame($first->id, $retry->id);
        $this->assertSame(7, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', ['actor_id' => auth()->id(), 'order_id' => null, 'stock_before' => 10, 'stock_after' => 7, 'quantity_delta' => -3, 'note' => 'Damaged demo items']);
        $action->execute(auth()->user(), $variant, 5, 'Demo delivery', (string) Str::uuid());
        $this->assertSame(12, $variant->fresh()->stock_quantity);
    }

    public function test_stock_adjustment_table_action_writes_a_movement(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 0]);
        Livewire::test(ListProductVariants::class)->callTableAction('adjustStock', $variant, data: ['delta' => 4, 'note' => 'Demo replenishment', 'key' => (string) Str::uuid()])->assertHasNoFormErrors();
        $this->assertSame(4, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_rejected_stock_adjustment_has_visible_field_feedback(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 2]);
        $component = Livewire::test(ListProductVariants::class)->callTableAction('adjustStock', $variant, data: ['delta' => -3, 'note' => 'Damaged demo units', 'key' => (string) Str::uuid()])->assertHasFormErrors(['delta']);
        $this->assertStringContainsString('Current stock is 2.', $component->instance()->getErrorBag()->first('mountedActions.0.data.delta'));
        $this->assertSame(2, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_invalid_adjustments_leave_stock_and_history_unchanged(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 2]);
        foreach ([[0, 'Zero'], [-3, 'Too many'], [1, '   '], [1000001, 'Too large']] as [$delta, $note]) {
            try {
                app(AdjustInventory::class)->execute(auth()->user(), $variant, $delta, $note, (string) Str::uuid());
                $this->fail('Invalid adjustment was accepted.');
            } catch (ValidationException) {
                $this->assertSame(2, $variant->fresh()->stock_quantity);
            }
        }
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_reusing_a_key_for_a_different_adjustment_is_rejected(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 5]);
        $key = (string) Str::uuid();
        app(AdjustInventory::class)->execute(auth()->user(), $variant, 1, 'Demo delivery', $key);
        try {
            app(AdjustInventory::class)->execute(auth()->user(), $variant, 2, 'Changed request', $key);
            $this->fail('A conflicting retry was accepted.');
        } catch (ValidationException) {
            $this->assertSame(6, $variant->fresh()->stock_quantity);
            $this->assertDatabaseCount('stock_movements', 1);
        }
    }

    public function test_customer_cannot_call_inventory_action_directly(): void
    {
        $variant = ProductVariant::factory()->create();
        $this->expectException(AuthorizationException::class);
        app(AdjustInventory::class)->execute(User::factory()->create(), $variant, 1, 'Forbidden', (string) Str::uuid());
    }

    public function test_manual_movements_are_immutable(): void
    {
        $variant = ProductVariant::factory()->create();
        $movement = app(AdjustInventory::class)->execute(auth()->user(), $variant, 1, 'Demo delivery', (string) Str::uuid());
        $this->expectException(QueryException::class);
        DB::transaction(fn () => $movement->update(['note' => 'Rewritten history']));
    }

    public function test_database_requires_an_actor_and_reason_for_manual_movements(): void
    {
        $variant = ProductVariant::factory()->create();
        $this->expectException(QueryException::class);
        StockMovement::create(['product_variant_id' => $variant->id, 'reason' => 'adjustment', 'quantity_delta' => 1, 'stock_before' => 10, 'stock_after' => 11, 'adjustment_key' => (string) Str::uuid()]);
    }
}
