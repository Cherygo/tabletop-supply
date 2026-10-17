<?php

namespace App\Filament\Resources\ProductImages\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProductImageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')->relationship('product', 'name')->required()->searchable()->preload()->disabledOn('edit')->helperText(fn (string $operation) => $operation === 'create' ? 'New images are added to the end of this product’s gallery automatically.' : 'Editing keeps this image’s current gallery position.'),
            TextInput::make('alt')->label('Image description')->required()->maxLength(255)->columnSpanFull(),
            FileUpload::make('upload')->label('Image')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->disk('public')->directory('products')->visibility('public')->preventFilePathTampering()->required(fn (string $operation) => $operation === 'create')->helperText('JPEG, PNG, or WebP, up to 4 MB and 16 megapixels (8000 pixels per side). Optimized WebP versions are generated in the background. Leave empty when editing to keep the photograph.')->columnSpanFull(),
        ]);
    }
}
