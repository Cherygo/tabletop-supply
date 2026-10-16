<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FulfilOrder
{
    public function execute(User $actor, Order $order): Order
    {
        Gate::forUser($actor)->authorize('fulfil', $order);

        return DB::transaction(function () use ($order): Order {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'fulfilled') {
                return $order;
            }
            if ($order->status !== 'placed') {
                throw ValidationException::withMessages(['order' => 'Only placed orders can be fulfilled.']);
            }
            $order->update(['status' => 'fulfilled']);

            return $order;
        }, 3);
    }
}
