<?php

namespace App\Filament\Resources\ProductImages\Schemas;

use App\Models\ProductImage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class ProductImageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')->relationship('product', 'name')->required()->searchable()->preload()->disabledOn('edit')->live(),
            TextInput::make('position')->label('Gallery position')->integer()->required()->minValue(0)->maxValue(1000000)->default(0)->rules([fn (Get $get, ?ProductImage $record) => Rule::unique('product_images', 'position')->where('product_id', $get('product_id') ?? $record?->product_id)->ignore($record)]),
            TextInput::make('alt')->label('Image description')->required()->maxLength(255)->columnSpanFull(),
            FileUpload::make('upload')->label('Image')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->disk('public')->directory('products')->visibility('public')->preventFilePathTampering()->required(fn (string $operation) => $operation === 'create')->helperText('JPEG, PNG, or WebP, up to 4 MB and 16 megapixels (8000 pixels per side). Optimized WebP versions are generated in the background. Leave empty when editing to keep the photograph.')->columnSpanFull(),
        ]);
    }
}
