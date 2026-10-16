<?php

namespace App\Filament\Resources\ProductVariants\Pages;

use App\Filament\Actions\AdjustStock;
use App\Filament\Resources\ProductVariants\ProductVariantResource;
use Filament\Resources\Pages\EditRecord;

class EditProductVariant extends EditRecord
{
    protected static string $resource = ProductVariantResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['stock_quantity'], $data['product_id']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [AdjustStock::make()];
    }
}
