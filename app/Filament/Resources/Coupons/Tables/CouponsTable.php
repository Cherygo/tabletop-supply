<?php

namespace App\Filament\Resources\Coupons\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('percentage')->suffix('%')->sortable(),
            TextColumn::make('minimum_subtotal_minor')->label('Minimum subtotal')->money('EUR', divideBy: 100),
            TextColumn::make('expires_at')->dateTime()->timezone('Europe/Sofia')->placeholder('No expiry'),
            IconColumn::make('is_active')->boolean()->label('Active'),
            TextColumn::make('redemptions_count')->counts('redemptions')->label('Redemptions'),
        ])->filters([TernaryFilter::make('is_active')])->recordActions([EditAction::make()])->defaultSort('id', 'desc');
    }
}
