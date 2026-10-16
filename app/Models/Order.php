<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'number', 'checkout_key', 'status', 'currency', 'subtotal_minor', 'shipping_minor', 'discount_minor', 'coupon_code', 'coupon_percentage', 'total_minor', 'contact_email', 'address_snapshot', 'cancelled_at'])]
class Order extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['address_snapshot' => 'array', 'cancelled_at' => 'datetime', 'subtotal_minor' => 'integer', 'shipping_minor' => 'integer', 'discount_minor' => 'integer', 'coupon_percentage' => 'integer', 'total_minor' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
