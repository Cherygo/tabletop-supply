<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'percentage', 'minimum_subtotal_minor', 'expires_at', 'is_active'])]
class Coupon extends Model
{
    use HasFactory;

    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $value) => strtoupper(trim($value)));
    }

    protected function casts(): array
    {
        return ['percentage' => 'integer', 'minimum_subtotal_minor' => 'integer', 'expires_at' => 'immutable_datetime', 'is_active' => 'boolean'];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
