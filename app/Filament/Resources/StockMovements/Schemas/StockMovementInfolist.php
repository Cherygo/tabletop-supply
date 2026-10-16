<?php

namespace App\Filament\Resources\StockMovements\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class StockMovementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('variant.sku')->label('SKU'), TextEntry::make('reason')->badge(),
            TextEntry::make('quantity_delta')->label('Change'), TextEntry::make('stock_before')->label('Before'), TextEntry::make('stock_after')->label('After'),
            TextEntry::make('order.number')->placeholder('Manual adjustment'), TextEntry::make('actor.name')->label('Administrator')->placeholder('Checkout / customer'),
            TextEntry::make('created_at')->dateTime(), TextEntry::make('note')->placeholder('—')->columnSpanFull(),
        ]);
    }
}
