<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\KitSlot;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KitSlotsRelationManager extends RelationManager
{
    protected static string $relationship = 'kitSlots';

    protected static ?string $title = 'Kit components';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->is_admin && ! $ownerRecord->variants()->exists();
    }

    public function mount(): void
    {
        $this->authorizeOwner();
        parent::mount();
    }

    public function hydrate(): void
    {
        $this->authorizeOwner();
    }

    private function authorizeOwner(): void
    {
        Gate::authorize('update', $this->getOwnerRecord());
        abort_if($this->getOwnerRecord()->variants()->exists(), 403);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Slot name')->required()->maxLength(255),
            Select::make('component_product_id')->label('Component product')->relationship('component', 'name', modifyQueryUsing: fn (Builder $query) => $query->whereKeyNot($this->getOwnerRecord()->id)->whereHas('variants')->whereDoesntHave('kitSlots'))->required()->preload()->searchable()->live()->disabledOn('edit')->afterStateUpdated(fn (Set $set) => $set('variants', []))->rules([fn (?KitSlot $record) => Rule::unique('kit_slots', 'component_product_id')->where('product_id', $this->getOwnerRecord()->id)->ignore($record)]),
            TextInput::make('quantity')->integer()->required()->default(1)->minValue(1)->maxValue(99),
            TextInput::make('position')->label('Display order')->integer()->required()->default(0)->minValue(0)->maxValue(1000000),
            CheckboxList::make('variants')->label('Eligible options')->relationship('variants', 'name', modifyQueryUsing: fn (Builder $query, Get $get, ?KitSlot $record) => $query->where('product_id', $get('component_product_id') ?? $record?->component_product_id ?? 0))->pivotData(fn (Get $get, ?KitSlot $record) => ['component_product_id' => $get('component_product_id') ?? $record?->component_product_id])->required()->minItems(1)->rules([fn (Get $get, ?KitSlot $record) => Rule::exists('product_variants', 'id')->where('product_id', $get('component_product_id') ?? $record?->component_product_id ?? 0)])->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->recordTitleAttribute('name')->columns([
            TextColumn::make('name'), TextColumn::make('component.name')->label('Product'),
            TextColumn::make('quantity'), TextColumn::make('variants.name')->label('Eligible options')->listWithLineBreaks(),
        ])->headerActions([CreateAction::make()->before(function (): void {
            $owner = Product::whereKey($this->getOwnerRecord()->id)->lockForUpdate()->firstOrFail();
            if ($owner->variants()->exists()) {
                throw ValidationException::withMessages([$this->getMountedActionSchema()->getStatePath().'.name' => 'Products with their own SKU cannot become kits.']);
            }
        })])->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
