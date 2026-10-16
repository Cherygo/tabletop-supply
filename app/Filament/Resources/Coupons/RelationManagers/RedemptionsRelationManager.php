<?php

namespace App\Filament\Resources\Coupons\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class RedemptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'redemptions';

    public function mount(): void
    {
        Gate::authorize('view', $this->getOwnerRecord());
        parent::mount();
    }

    public function hydrate(): void
    {
        Gate::authorize('view', $this->getOwnerRecord());
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('order.number')->label('Order')->searchable(),
            TextColumn::make('user.email')->label('Customer'),
            TextColumn::make('discount_minor')->label('Saved discount')->money('EUR', divideBy: 100),
            TextColumn::make('created_at')->dateTime(),
        ])->defaultSort('id', 'desc');
    }
}
