<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('viewStorefront')->label('View storefront')->url(fn () => route('products.show', $this->getRecord()))->openUrlInNewTab()];
    }
}
