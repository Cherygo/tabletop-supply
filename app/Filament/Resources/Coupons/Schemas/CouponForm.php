<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Support\PriceInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->maxLength(32)->mutateStateForValidationUsing(fn ($state) => strtoupper(trim((string) $state)))->dehydrateStateUsing(fn ($state) => strtoupper(trim((string) $state)))->regex('/^[A-Z0-9][A-Z0-9_-]{2,31}$/')->unique(ignoreRecord: true)->helperText('3–32 letters, numbers, hyphens or underscores. Codes ignore letter case.'),
            TextInput::make('percentage')->required()->integer()->minValue(1)->maxValue(100)->suffix('%'),
            TextInput::make('minimum_subtotal_minor')->label('Minimum product subtotal')->prefix('€')->required()->inputMode('decimal')->default('0.00')->formatStateUsing(fn ($state) => number_format(($state ?? 0) / 100, 2, '.', ''))->rules(['regex:/^[0-9]{1,7}(\.[0-9]{1,2})?$/'])->dehydrateStateUsing(fn ($state) => PriceInput::minorUnits((string) $state)),
            DateTimePicker::make('expires_at')->label('Expiry (optional)')->timezone('Europe/Sofia')->helperText('Bulgaria time. Leave blank for no expiry.'),
            Toggle::make('is_active')->label('Active')->default(true)->helperText('One coupon per order. Discounts apply to products, excluding shipping. Deactivate to stop future use; past orders retain their saved discount.'),
        ]);
    }
}
