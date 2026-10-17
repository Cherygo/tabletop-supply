<?php

namespace App\Filament\Resources\ProductVariants\Pages;

use App\Filament\Imports\ProductVariantImporter;
use App\Filament\Resources\ProductVariants\ProductVariantResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListProductVariants extends ListRecords
{
    protected static string $resource = ProductVariantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ImportAction::make()->label('Import variants')->importer(ProductVariantImporter::class)->chunkSize(1)->maxRows(10000)->fileRules(['max:4096'])->visible(fn () => auth()->user()?->is_admin)->authorize(fn () => auth()->user()?->is_admin),
        ];
    }
}
