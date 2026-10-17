<?php

namespace App\Filament\Resources\ProductImages\Tables;

use App\Jobs\ProcessProductImage;
use App\Models\ProductImage;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('path')->disk(fn (ProductImage $record) => $record->disk)->visibility('public')->label('Image'),
            TextColumn::make('product.name')->searchable()->sortable(),
            TextColumn::make('alt')->label('Description')->searchable()->wrap(),
            TextColumn::make('position')->label('Gallery position')->sortable(),
            TextColumn::make('processing_status')->label('Optimization')->badge()->color(fn (string $state) => match ($state) {
                'ready' => 'success', 'failed' => 'danger', default => 'warning'
            }),
            TextColumn::make('processing_error')->label('Recovery note')->wrap(),
        ])->filters([SelectFilter::make('product')->relationship('product', 'name')->searchable()->preload()])->recordActions([EditAction::make(), Action::make('retryOptimization')->label('Retry optimization')->visible(fn (ProductImage $record) => $record->processing_status === 'failed')->action(function (ProductImage $record): void {
            Gate::authorize('update', $record);
            DB::transaction(function () use ($record): void {
                $record = ProductImage::whereKey($record->id)->lockForUpdate()->firstOrFail();
                abort_unless($record->processing_status === 'failed', 409);
                $record->update(['processing_status' => 'pending', 'processing_error' => null]);
                ProcessProductImage::dispatch($record->id, $record->processing_version)->afterCommit();
            });
        })])->defaultSort('position')->poll('5s');
    }
}
