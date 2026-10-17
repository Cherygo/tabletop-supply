<?php

namespace App\Filament\Resources\ProductImages\Pages;

use App\Filament\Resources\ProductImages\ProductImageResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProductImage extends CreateRecord
{
    protected static string $resource = ProductImageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! empty($data['upload'])) {
            $data['source_path'] = $data['upload'];
            $data['path'] = $data['upload'];
            $data['small_path'] = $data['upload'];
            $data['disk'] = 'public';
        }
        unset($data['upload']);

        return $data;
    }
}
