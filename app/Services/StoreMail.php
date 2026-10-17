<?php

namespace App\Services;

use App\Jobs\SendStoreEmail;
use App\Models\MailDelivery;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\RestockSubscription;
use Illuminate\Support\Facades\DB;

class StoreMail
{
    public function orderPlaced(Order $order): MailDelivery
    {
        $delivery = MailDelivery::firstOrCreate(['key' => 'order:'.$order->id], ['kind' => 'order', 'order_id' => $order->id]);
        SendStoreEmail::dispatch($delivery->id)->afterCommit();

        return $delivery;
    }

    public function restocked(ProductVariant $variant): void
    {
        if (! $variant->is_active || $variant->stock_quantity < 1 || ! $variant->product->is_published) {
            return;
        }
        RestockSubscription::where('product_variant_id', $variant->id)->whereNull('cancelled_at')->whereNull('notified_at')->orderBy('id')->chunkById(100, function ($subscriptions): void {
            foreach ($subscriptions as $subscription) {
                $delivery = MailDelivery::firstOrCreate(['key' => 'restock:'.$subscription->cycle], ['kind' => 'restock', 'restock_subscription_id' => $subscription->id, 'subscription_cycle' => $subscription->cycle]);
                // An earlier stock window may have closed before the worker ran.
                if ($delivery->status === 'cancelled') {
                    $delivery->update(['status' => 'pending', 'last_error' => null]);
                }
                if ($delivery->status === 'pending') {
                    SendStoreEmail::dispatch($delivery->id)->afterCommit();
                }
            }
        });
    }

    public function retry(MailDelivery $delivery): void
    {
        DB::transaction(function () use ($delivery): void {
            $delivery = MailDelivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($delivery->status, ['pending', 'failed', 'uncertain']), 409);
            $delivery->update(['status' => 'pending', 'last_error' => null]);
            SendStoreEmail::dispatch($delivery->id)->afterCommit();
        });
    }
}
