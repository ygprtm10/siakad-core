<?php

namespace App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions;

use App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions\Pages\ManageReligionReferences;
use App\Filament\Spmb\Clusters\BiodataReferenceCluster;
use App\Models\Reference\Religion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven master reference resource for Religions (Agama) under Referensi > Biodata,
 * reusing the existing ref_religions table and Religion model.
 */
class ReligionReferenceResource extends Resource
{
    protected static ?string $cluster = BiodataReferenceCluster::class;

    protected static ?string $model = Religion::class;

    protected static ?string $slug = 'religions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.biodata_references.religions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.biodata_references.religions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.biodata_references.religions.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('feeder_code')
                ->label(__('spmb.biodata_references.religions.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: Religion::class, column: 'feeder_code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.biodata_references.religions.fields.name'))
                ->required()
                ->maxLength(100)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('feeder_code')
                    ->label(__('spmb.biodata_references.religions.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.biodata_references.religions.fields.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageReligionReferences::route('/'),
        ];
    }
}
