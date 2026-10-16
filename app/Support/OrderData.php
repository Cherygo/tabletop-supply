<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Storage;

class OrderData
{
    public static function summary(Order $order): array
    {
        return ['number' => $order->number, 'status' => $order->status, 'created_at' => $order->created_at->toIso8601String(), 'subtotal_minor' => $order->subtotal_minor, 'shipping_minor' => $order->shipping_minor, 'discount_minor' => $order->discount_minor, 'coupon_code' => $order->coupon_code, 'coupon_percentage' => $order->coupon_percentage, 'total_minor' => $order->total_minor, 'url' => route('orders.show', $order, absolute: false)];
    }

    public static function detail(Order $order): array
    {
        return [...self::summary($order), 'contact_email' => $order->contact_email, 'address' => $order->address_snapshot, 'can_cancel' => $order->status === 'placed', 'cancel_url' => route('orders.cancel', $order, absolute: false), 'items' => $order->items->map(fn ($item): array => ['id' => $item->id, 'name' => $item->product_name, 'variant_name' => $item->variant_name, 'sku' => $item->sku, 'quantity' => $item->quantity, 'price_minor' => $item->unit_price_minor, 'total_minor' => $item->total_minor, 'image_url' => $item->image_path ? Storage::disk($item->image_disk)->url($item->image_path) : null])];
    }
}
