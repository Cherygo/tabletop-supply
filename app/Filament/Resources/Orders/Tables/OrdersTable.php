<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Actions\OrderActions;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('number')->searchable()->sortable(),
            TextColumn::make('user.email')->label('Customer')->searchable(),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'fulfilled' => 'success', 'cancelled' => 'gray', default => 'warning'
            }),
            TextColumn::make('total_minor')->label('Total')->money('EUR', divideBy: 100)->sortable(),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([SelectFilter::make('status')->options(['placed' => 'Placed', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'])])->recordActions([ViewAction::make(), OrderActions::fulfil(), OrderActions::cancel()])->defaultSort('id', 'desc');
    }
}
