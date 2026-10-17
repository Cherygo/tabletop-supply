<x-mail::message>
# Your demo order {{ $order->number }}

Thank you, {{ $order->address_snapshot['full_name'] }}. Your simulated order was placed. **No payment was taken.**

<x-mail::table>
| Item | Quantity | Total |
| :--- | :---: | ---: |
@foreach ($order->items as $item)
| {{ $item->product_name }} — {{ $item->variant_name }} | {{ $item->quantity }} | €{{ number_format($item->total_minor / 100, 2) }} |
@endforeach
</x-mail::table>

Subtotal: €{{ number_format($order->subtotal_minor / 100, 2) }}
@if ($order->coupon_code)

Discount ({{ $order->coupon_code }}, {{ $order->coupon_percentage }}%): −€{{ number_format($order->discount_minor / 100, 2) }}
@endif

Shipping: €{{ number_format($order->shipping_minor / 100, 2) }}

**Total: €{{ number_format($order->total_minor / 100, 2) }}**

<x-mail::button :url="route('orders.show', $order)">View your demo order</x-mail::button>

This is a fictional store. Nothing will be charged or shipped.
</x-mail::message>
