<?php

namespace App\Filament\Resources\ProductImages\Pages;

use App\Filament\Resources\ProductImages\ProductImageResource;
use App\Models\Product;
use App\Models\ProductImage;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateProductImage extends CreateRecord
{
    protected static string $resource = ProductImageResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): ProductImage {
            // Serialize uploads for one product before selecting its next slot.
            $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $data['position'] = ($product->images()->max('position') ?? -1) + 1;

            return ProductImage::create($data);
        }, 3);
    }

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
