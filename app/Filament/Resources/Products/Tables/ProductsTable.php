<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('category.name')->sortable(),
            IconColumn::make('is_published')->boolean()->label('Published'),
            IconColumn::make('is_featured')->boolean()->label('Homepage'),
            TextColumn::make('sort_order')->label('Display order')->sortable(),
        ])->filters([
            SelectFilter::make('category')->relationship('category', 'name'),
            TernaryFilter::make('is_published'), TernaryFilter::make('is_featured'),
        ])->recordActions([EditAction::make()])->defaultSort('sort_order');
    }
}
