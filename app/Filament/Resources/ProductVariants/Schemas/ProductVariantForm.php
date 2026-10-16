<?php

namespace App\Filament\Resources\ProductVariants\Schemas;

use App\Models\ProductVariant;
use App\Support\PriceInput;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class ProductVariantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')->relationship('product', 'name', modifyQueryUsing: fn (Builder $query) => $query->whereDoesntHave('kitSlots'))->required()->searchable()->preload()->disabledOn('edit')->live(),
            TextInput::make('sku')->label('SKU')->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Option name')->required()->maxLength(255)->rules([fn (Get $get, ?ProductVariant $record) => Rule::unique('product_variants', 'name')->where('product_id', $get('product_id') ?? $record?->product_id)->ignore($record)]),
            TextInput::make('price_minor')->label('Price')->prefix('€')->required()->inputMode('decimal')->default('0.00')->formatStateUsing(fn ($state) => number_format(($state ?? 0) / 100, 2, '.', ''))->rules(['regex:/^[0-9]{1,7}(\.[0-9]{1,2})?$/'])->dehydrateStateUsing(fn ($state) => PriceInput::minorUnits((string) $state)),
            KeyValue::make('options')->columnSpanFull(),
            TextInput::make('position')->label('Display order')->integer()->required()->default(0)->minValue(0)->maxValue(1000000),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }
}
