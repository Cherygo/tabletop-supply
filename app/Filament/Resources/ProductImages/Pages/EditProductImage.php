<?php

namespace App\Filament\Resources\ProductImages\Pages;

use App\Filament\Resources\ProductImages\ProductImageResource;
use Filament\Resources\Pages\EditRecord;

class EditProductImage extends EditRecord
{
    protected static string $resource = ProductImageResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['upload'])) {
            $data['source_path'] = $data['upload'];
            $data['path'] = $data['upload'];
            $data['small_path'] = $data['upload'];
            $data['disk'] = 'public';
        }
        unset($data['upload'], $data['position']);

        return $data;
    }
}
