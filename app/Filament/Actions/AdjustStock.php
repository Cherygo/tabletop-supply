<?php

namespace App\Filament\Actions;

use App\Actions\AdjustInventory;
use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdjustStock
{
    public static function make(): Action
    {
        return Action::make('adjustStock')->label('Adjust stock')->authorize('adjustStock')->modalHeading('Adjust inventory')->modalSubmitActionLabel('Apply adjustment')
            ->modalDescription(fn (ProductVariant $record) => $record->sku.' · Current stock: '.$record->stock_quantity.'. Use a positive number to add units or a negative number to remove units.')
            ->schema([
                TextInput::make('delta')->label('Quantity change')->required()->integer()->minValue(-1000000)->maxValue(1000000)->rules(['not_in:0']),
                Textarea::make('note')->label('Reason')->required()->maxLength(1000),
                Hidden::make('key')->default(fn () => (string) Str::uuid())->required()->uuid(),
            ])->action(function (array $data, ProductVariant $record, Schema $schema): void {
                try {
                    app(AdjustInventory::class)->execute(auth()->user(), $record, (int) $data['delta'], $data['note'], $data['key']);
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(collect($error->errors())->mapWithKeys(fn ($messages, $field) => [$schema->getStatePath().'.'.$field => $messages])->all());
                }
                Notification::make()->title('Stock updated')->success()->send();
            });
    }
}
