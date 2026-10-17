<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
use App\Actions\FulfilOrder;
use App\Actions\PlaceOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Jobs\ProcessProductImage;
use App\Models\ProductImage;
use App\Models\User;
use App\Support\OrderData;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use CheckoutFixture, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_can_view_and_fulfil_an_order_without_changing_stock_or_snapshots(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $before = $order->items()->first()->toArray();
        Livewire::test(ViewOrder::class, ['record' => $order->number])->assertSee($variant->sku)->callAction('fulfil')->assertHasNoFormErrors()->assertSee('fulfilled')->assertActionHidden('fulfil')->assertActionHidden('cancelOrder');
        $this->assertSame('fulfilled', $order->fresh()->status);
        $this->assertSame(8, $variant->fresh()->stock_quantity);
        $this->assertSame($before, $order->items()->first()->toArray());
        $this->assertDatabaseCount('stock_movements', 1);
        app(FulfilOrder::class)->execute(auth()->user(), $order);
        $this->assertDatabaseCount('stock_movements', 1);
        Livewire::test(ListOrders::class)->assertCanSeeTableRecords([$order]);
    }

    public function test_admin_cancellation_restocks_once_and_records_the_admin(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        Livewire::test(ListOrders::class)->callTableAction('cancelOrder', $order)->assertHasNoFormErrors();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'reason' => 'cancellation', 'actor_id' => auth()->id()]);
        app(CancelOrder::class)->execute($order->fresh(), auth()->user());
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_cancelled_orders_cannot_be_fulfilled_and_fulfilled_orders_cannot_be_cancelled(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        app(CancelOrder::class)->execute($order, auth()->user());
        try {
            app(FulfilOrder::class)->execute(auth()->user(), $order->fresh());
            $this->fail('Cancelled order was fulfilled.');
        } catch (ValidationException) {
            $this->assertSame('cancelled', $order->fresh()->status);
        }
        [$user2, $cart2, $variant2, $input2, $context2] = $this->checkoutFixture();
        $second = app(PlaceOrder::class)->execute($user2, $input2, $context2);
        app(FulfilOrder::class)->execute(auth()->user(), $second);
        Livewire::test(ViewOrder::class, ['record' => $second->number])->assertActionHidden('cancelOrder');
        $this->assertSame(8, $variant2->fresh()->stock_quantity);
    }

    public function test_customer_cannot_access_admin_order_pages_or_fulfil_their_own_order(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $this->actingAs($user)->get('/admin/orders/'.$order->number)->assertForbidden();
        Livewire::test(ListOrders::class)->assertForbidden();
        $this->expectException(AuthorizationException::class);
        app(FulfilOrder::class)->execute($user, $order);
    }

    public function test_orders_keep_the_uploaded_image_disk_and_path_when_catalogue_images_change(): void
    {
        Storage::fake('public');
        Queue::fake([ProcessProductImage::class]);
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $image = ProductImage::factory()->for($variant->product)->create(['disk' => 'public', 'path' => 'products/original.png', 'small_path' => 'products/original.png']);
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $image->update(['path' => 'products/replacement.png', 'small_path' => 'products/replacement.png']);
        $item = $order->items()->first();
        $this->assertSame('public', $item->image_disk);
        $this->assertSame('products/original.png', $item->image_path);
        $this->assertStringContainsString('/storage/products/original.png', OrderData::detail($order->load('items'))['items'][0]['image_url']);
    }
}
