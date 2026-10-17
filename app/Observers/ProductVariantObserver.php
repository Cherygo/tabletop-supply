<?php

namespace App\Observers;

use App\Models\ProductVariant;
use App\Services\StoreMail;

class ProductVariantObserver
{
    public function updated(ProductVariant $variant): void
    {
        if ($variant->stock_quantity > 0 && ($variant->wasChanged('is_active') || ($variant->wasChanged('stock_quantity') && $variant->getOriginal('stock_quantity') === 0))) {
            app(StoreMail::class)->restocked($variant);
        }
    }
}
