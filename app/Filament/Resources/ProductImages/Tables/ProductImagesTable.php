<?php

namespace App\Filament\Resources\ProductImages\Tables;

use App\Models\ProductImage;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('path')->disk(fn (ProductImage $record) => $record->disk)->visibility('public')->label('Image'),
            TextColumn::make('product.name')->searchable()->sortable(),
            TextColumn::make('alt')->label('Description')->searchable()->wrap(),
            TextColumn::make('position')->label('Gallery position')->sortable(),
        ])->filters([SelectFilter::make('product')->relationship('product', 'name')->searchable()->preload()])->recordActions([EditAction::make()])->defaultSort('position');
    }
}
