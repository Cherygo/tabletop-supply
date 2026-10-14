<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'sku', 'name', 'options', 'price_minor', 'stock_quantity', 'is_active', 'position'])]
class ProductVariant extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['options' => 'array', 'price_minor' => 'integer', 'stock_quantity' => 'integer', 'is_active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
