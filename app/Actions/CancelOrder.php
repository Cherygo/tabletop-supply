<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CancelOrder
{
    public function execute(Order $order, ?User $actor = null): Order
    {
        if ($actor) {
            Gate::forUser($actor)->authorize('cancel', $order);
        }

        return DB::transaction(function () use ($order, $actor): Order {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'cancelled') {
                return $order;
            }
            if ($order->status !== 'placed') {
                throw ValidationException::withMessages(['order' => 'This order can no longer be cancelled.']);
            }
            $items = $order->items()->get();
            $variants = ProductVariant::whereIn('id', $items->pluck('product_variant_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $variant = $variants[$item->product_variant_id];
                $before = $variant->stock_quantity;
                $variant->update(['stock_quantity' => $before + $item->quantity]);
                StockMovement::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'reason' => 'cancellation', 'quantity_delta' => $item->quantity, 'stock_before' => $before, 'stock_after' => $variant->stock_quantity, 'actor_id' => $actor?->id]);
            }
            $order->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            return $order;
        }, 3);
    }
}
