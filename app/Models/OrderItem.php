<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_variant_id', 'product_name', 'variant_name', 'sku', 'options', 'image_path', 'image_disk', 'unit_price_minor', 'quantity', 'total_minor'])]
class OrderItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['options' => 'array', 'unit_price_minor' => 'integer', 'quantity' => 'integer', 'total_minor' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
