<x-mail::message>
# Your selected option is available again

{{ $variant->product->name }} — {{ $variant->name }} is back in stock at the demo store.

Current price: €{{ number_format($variant->price_minor / 100, 2) }}. Availability can change; this notification does not reserve stock.

<x-mail::button :url="route('products.show', ['product' => $variant->product, 'variant' => $variant->id])">View this option</x-mail::button>

This is the one-time notification you requested. [Cancel notifications for this option]({{ $unsubscribeUrl }}).

Fictional products and purchases. No payment or shipment takes place.
</x-mail::message>
