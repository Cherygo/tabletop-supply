<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->required()->maxLength(255)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
            Select::make('category_id')->relationship('category', 'name')->required()->searchable()->preload(),
            TextInput::make('sort_order')->label('Display order')->integer()->required()->default(0)->minValue(0)->maxValue(1000000),
            Textarea::make('description')->required()->maxLength(10000)->rows(4)->columnSpanFull(),
            KeyValue::make('specifications')->columnSpanFull(),
            Toggle::make('is_published')->label('Published')->default(false),
            Toggle::make('is_featured')->label('Featured on homepage')->default(false)->helperText('The homepage shows the first four published featured products in display order.'),
        ]);
    }
}
