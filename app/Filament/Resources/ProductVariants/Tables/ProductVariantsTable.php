<?php

namespace App\Filament\Resources\ProductVariants\Tables;

use App\Filament\Actions\AdjustStock;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductVariantsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('sku')->label('SKU')->searchable()->sortable(),
            TextColumn::make('product.name')->searchable()->sortable(),
            TextColumn::make('name')->label('Option')->searchable(),
            TextColumn::make('price_minor')->label('Price')->money('EUR', divideBy: 100)->sortable(),
            TextColumn::make('stock_quantity')->label('Stock')->sortable(),
            IconColumn::make('is_active')->boolean()->label('Active'),
        ])->filters([SelectFilter::make('product')->relationship('product', 'name')->searchable()->preload(), TernaryFilter::make('is_active')])->recordActions([AdjustStock::make(), EditAction::make()]);
    }
}
