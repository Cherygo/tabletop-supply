<?php

namespace App\Support;

class PriceInput
{
    public static function minorUnits(string $validatedAmount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $validatedAmount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
