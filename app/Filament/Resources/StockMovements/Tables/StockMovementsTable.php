<?php

namespace App\Filament\Resources\StockMovements\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('variant.sku')->label('SKU')->searchable(),
            TextColumn::make('reason')->badge(),
            TextColumn::make('quantity_delta')->label('Change')->formatStateUsing(fn (int $state) => ($state > 0 ? '+' : '').$state),
            TextColumn::make('stock_before')->label('Before'), TextColumn::make('stock_after')->label('After'),
            TextColumn::make('actor.name')->label('Administrator')->placeholder('Checkout / customer'),
            TextColumn::make('order.number')->placeholder('Manual adjustment')->searchable(),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([SelectFilter::make('reason')->options(['adjustment' => 'Adjustment', 'checkout' => 'Checkout', 'cancellation' => 'Cancellation'])])->recordActions([ViewAction::make()])->defaultSort('id', 'desc');
    }
}
