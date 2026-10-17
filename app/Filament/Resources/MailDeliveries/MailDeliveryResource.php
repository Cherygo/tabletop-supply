<?php

namespace App\Filament\Resources\MailDeliveries;

use App\Filament\Resources\MailDeliveries\Pages\ManageMailDeliveries;
use App\Models\MailDelivery;
use App\Services\StoreMail;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class MailDeliveryResource extends Resource
{
    protected static ?string $model = MailDelivery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|\UnitEnum|null $navigationGroup = 'Background work';

    protected static ?string $navigationLabel = 'Email deliveries';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('kind')->badge(),
            TextColumn::make('key')->label('Order or SKU')->formatStateUsing(fn (MailDelivery $record) => $record->kind === 'order' ? $record->order->number : $record->subscription?->variant?->sku)->wrap()->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query->whereHas('order', fn (Builder $query) => $query->where('number', 'ilike', '%'.$search.'%'))->orWhereHas('subscription.variant', fn (Builder $query) => $query->where('sku', 'ilike', '%'.$search.'%')))),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'sent' => 'success', 'failed', 'uncertain' => 'danger', 'cancelled' => 'gray', default => 'warning'
            }),
            TextColumn::make('attempts')->sortable(),
            TextColumn::make('sent_at')->wrap()->dateTime()->timezone('Europe/Sofia')->placeholder('Not recorded')->sortable(),
            TextColumn::make('last_error')->label('Recovery note')->wrap()->limit(100)->tooltip(fn (MailDelivery $record) => $record->last_error)->placeholder('—'),
        ])->filters([
            SelectFilter::make('status')->options(array_combine(['pending', 'sending', 'sent', 'failed', 'uncertain', 'cancelled'], ['Pending', 'Sending', 'Sent', 'Failed', 'Uncertain', 'Cancelled'])),
        ])->recordActions([
            Action::make('retry')->label('Retry delivery')->requiresConfirmation()->modalDescription('Review the failed job and mail provider first. An uncertain delivery may already have arrived; retrying it can send a duplicate. Sent and cancelled deliveries cannot be resent here.')->visible(fn (MailDelivery $record) => in_array($record->status, ['pending', 'failed', 'uncertain']))->action(function (MailDelivery $record): void {
                Gate::authorize('update', $record);
                app(StoreMail::class)->retry($record);
            }),
        ])->defaultSort('id', 'desc')->poll('5s');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['order', 'subscription.variant']);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMailDeliveries::route('/')];
    }
}
