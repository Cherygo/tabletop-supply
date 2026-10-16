<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('number')->label('Order'), TextEntry::make('status')->badge(),
            TextEntry::make('contact_email')->label('Contact email'), TextEntry::make('created_at')->dateTime(),
            KeyValueEntry::make('address_snapshot')->label('Delivery snapshot')->columnSpanFull(),
            RepeatableEntry::make('items')->schema([
                TextEntry::make('product_name')->label('Product'), TextEntry::make('variant_name')->label('Option'),
                TextEntry::make('sku')->label('SKU'), TextEntry::make('quantity'),
                TextEntry::make('unit_price_minor')->label('Unit price')->money('EUR', divideBy: 100),
                TextEntry::make('total_minor')->label('Line total')->money('EUR', divideBy: 100),
                KeyValueEntry::make('options')->columnSpanFull(),
            ])->columns(3)->columnSpanFull(),
            Section::make('Saved totals')->schema([
                TextEntry::make('subtotal_minor')->label('Subtotal')->money('EUR', divideBy: 100),
                TextEntry::make('coupon_code')->label('Coupon')->placeholder('No coupon'),
                TextEntry::make('coupon_percentage')->label('Saved percentage')->suffix('%')->placeholder('—'),
                TextEntry::make('discount_minor')->label('Discount')->money('EUR', divideBy: 100),
                TextEntry::make('shipping_minor')->label('Shipping')->money('EUR', divideBy: 100),
                TextEntry::make('total_minor')->label('Total')->money('EUR', divideBy: 100),
            ])->columns(3)->columnSpanFull(),
        ]);
    }
}
