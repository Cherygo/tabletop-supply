<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use CheckoutFixture, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_history_and_receipt_use_snapshots_and_only_show_the_customers_orders(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $name = $variant->product->name;
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        Order::factory()->create();
        $variant->update(['price_minor' => 9000, 'name' => 'Changed variant']);
        $variant->product->update(['name' => 'Changed product']);
        $this->actingAs($user)->get(route('orders.index'))->assertInertia(fn (Assert $page) => $page->component('orders/Index')->has('orders.data', 1)->where('orders.data.0.number', $order->number));
        $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->component('orders/Show')->where('order.items.0.name', $name)->where('order.items.0.price_minor', 2450)->where('order.total_minor', 5400)->where('order.address.city', 'Sofia'));
    }

    public function test_foreign_orders_cannot_be_read_or_cancelled_and_guests_need_login(): void
    {
        $order = Order::factory()->create();
        $this->get(route('orders.show', $order))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertForbidden();
        $this->post(route('orders.cancel', $order))->assertForbidden();
        $this->assertSame('placed', $order->fresh()->status);
    }

    public function test_cancellation_restores_stock_once_and_keeps_the_order_record(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $this->actingAs($user)->post(route('orders.cancel', $order))->assertSessionHasNoErrors()->assertRedirect(route('orders.show', $order));
        $this->post(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'reason' => 'cancellation', 'quantity_delta' => 2, 'stock_before' => 8, 'stock_after' => 10]);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertSame(5400, $order->fresh()->total_minor);
    }

    public function test_fulfilled_orders_cannot_be_cancelled(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $order->update(['status' => 'fulfilled']);
        $this->actingAs($user)->post(route('orders.cancel', $order))->assertForbidden();
        $this->assertSame(8, $variant->fresh()->stock_quantity);
    }

    public function test_order_history_is_paginated_without_leaking_foreign_records(): void
    {
        $user = User::factory()->create();
        Order::factory()->count(12)->for($user)->create();
        Order::factory()->count(3)->create();
        $this->actingAs($user)->get(route('orders.index'))->assertInertia(fn (Assert $page) => $page->has('orders.data', 10)->where('orders.total', 12)->where('orders.last_page', 2));
        $this->get(route('orders.index', ['page' => 2]))->assertInertia(fn (Assert $page) => $page->has('orders.data', 2));
    }
}
