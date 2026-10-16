<?php

namespace App\Filament\Resources\ProductVariants\Pages;

use App\Filament\Resources\ProductVariants\ProductVariantResource;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateProductVariant extends CreateRecord
{
    protected static string $resource = ProductVariantResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
        if ($product->kitSlots()->exists()) {
            throw ValidationException::withMessages(['data.product_id' => 'Kits use component inventory and cannot have their own SKU.']);
        }
        unset($data['stock_quantity']);

        return $data;
    }
}
