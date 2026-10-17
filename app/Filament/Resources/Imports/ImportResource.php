<?php

namespace App\Filament\Resources\Imports;

use App\Filament\Resources\Imports\Pages\ManageImports;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\Imports\Models\Import;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ImportResource extends Resource
{
    protected static ?string $model = Import::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|\UnitEnum|null $navigationGroup = 'Background work';

    protected static ?string $navigationLabel = 'CSV imports';

    protected static ?string $recordTitleAttribute = 'file_name';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('file_name')->label('File')->searchable()->wrap(),
            TextColumn::make('user.name')->label('Administrator'),
            TextColumn::make('progress')->state(fn (Import $record) => $record->processed_rows.' / '.$record->total_rows)->label('Processed rows'),
            TextColumn::make('successful_rows')->label('Successful')->numeric(),
            TextColumn::make('failed_rows_count')->counts('failedRows')->label('Failed')->numeric(),
            TextColumn::make('status')->state(fn (Import $record) => $record->completed_at ? 'Completed' : ($record->processed_rows ? 'Processing' : 'Queued'))->badge(),
            TextColumn::make('created_at')->dateTime()->timezone('Europe/Sofia')->sortable(),
        ])->recordActions([
            Action::make('failedRows')->label('Download failed rows')->visible(fn (Import $record) => (int) $record->failed_rows_count > 0)->url(fn (Import $record) => route('filament.imports.failed-rows.download', $record)),
        ])->defaultSort('id', 'desc')->poll('5s');
    }

    public static function getPages(): array
    {
        return ['index' => ManageImports::route('/')];
    }
}
