<?php

namespace App\Filament\Imports;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\PriceInput;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductVariantImporter extends Importer
{
    protected static ?string $model = ProductVariant::class;

    protected static bool $shouldPreventFormulaInjection = true;

    public function __invoke(array $data): void
    {
        // Filament catches individual row failures. A savepoint also recovers
        // PostgreSQL after a constraint failure so later rows can still import.
        DB::transaction(fn () => parent::__invoke($data), 3);
    }

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('product_slug')->requiredMapping()->rules(['required', 'string', 'max:255', 'exists:products,slug'])->fillRecordUsing(fn () => null)->example('aether-dice-set')->helperText('Existing product slug. Kits cannot own SKUs.'),
            ImportColumn::make('sku')->requiredMapping()->rules(['required', 'string', 'max:255'])->example('TT-AETHER-DICE-SET-1'),
            ImportColumn::make('name')->label('Variant name')->requiredMapping()->rules(['required', 'string', 'max:255'])->example('Seven-piece set'),
            ImportColumn::make('price_eur')->label('Price (EUR)')->requiredMapping()->rules(['required', 'regex:/^[0-9]{1,7}(\.[0-9]{1,2})?$/'])->fillRecordUsing(fn (ProductVariant $record, string $state) => $record->price_minor = PriceInput::minorUnits($state))->example('24.00'),
            ImportColumn::make('is_active')->label('Active')->rules(['nullable', 'boolean'])->ignoreBlankState()->example('1'),
            ImportColumn::make('position')->rules(['nullable', 'integer', 'min:0', 'max:1000000'])->ignoreBlankState()->example('0'),
        ];
    }

    public function resolveRecord(): ProductVariant
    {
        $actor = $this->import->user?->fresh();
        if (! $actor?->is_admin) {
            throw new RowImportFailedException('Administrator access is required. No row was changed.');
        }
        Validator::make($this->data, ['sku' => ['required', 'string', 'max:255'], 'product_slug' => ['required', 'string', 'max:255']])->validate();
        DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['import-sku:'.$this->data['sku']]);
        $variant = ProductVariant::where('sku', $this->data['sku'])->lockForUpdate()->first();
        $product = Product::where('slug', $this->data['product_slug'])->lockForUpdate()->first();
        if (! $product || $product->kitSlots()->exists()) {
            throw new RowImportFailedException('Choose an existing individual product. Kits use component inventory.');
        }
        if ($variant && $variant->product_id !== $product->id) {
            throw new RowImportFailedException('An existing SKU cannot be moved to another product.');
        }
        if ($variant) {
            Gate::forUser($actor)->authorize('update', $variant);
        } else {
            Gate::forUser($actor)->authorize('create', ProductVariant::class);
        }

        return $variant ?? new ProductVariant(['product_id' => $product->id, 'stock_quantity' => 0, 'options' => [], 'is_active' => true, 'position' => 0]);
    }

    protected function beforeSave(): void
    {
        Validator::make(['name' => $this->record->name], ['name' => [Rule::unique('product_variants', 'name')->where('product_id', $this->record->product_id)->ignore($this->record->id)]])->validate();
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return $import->successful_rows.' rows imported; '.$import->getFailedRowsCount().' failed. Existing SKUs were updated. Stock and option metadata were preserved; new SKUs start at zero stock. Review failed rows before retrying.';
    }
}
