<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

class CouponQuote
{
    public function forCode(?string $code, int $subtotal, bool $lock = false): ?array
    {
        if ($code === null) {
            return null;
        }
        $query = Coupon::where('code', strtoupper(trim($code)));
        $coupon = ($lock ? $query->sharedLock() : $query)->first();
        if (! $coupon || ! $coupon->is_active || ($coupon->expires_at && $coupon->expires_at->lessThanOrEqualTo(now()))) {
            throw ValidationException::withMessages(['coupon' => 'This coupon is unavailable or has expired. Remove it or enter another code.']);
        }
        if ($subtotal < $coupon->minimum_subtotal_minor) {
            throw ValidationException::withMessages(['coupon' => 'This coupon needs a product subtotal of €'.number_format($coupon->minimum_subtotal_minor / 100, 2, '.', '').'. Update your cart or remove the coupon.']);
        }

        return ['id' => $coupon->id, 'code' => $coupon->code, 'percentage' => $coupon->percentage, 'discount_minor' => intdiv($subtotal * $coupon->percentage + 50, 100), 'minimum_subtotal_minor' => $coupon->minimum_subtotal_minor, 'expires_at' => $coupon->expires_at?->toIso8601String()];
    }
}
