<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\Ethnicities;

use App\Filament\Academic\Clusters\BiodataReference\Resources\Ethnicities\Pages\ManageEthnicities;
use App\Filament\Academic\Clusters\BiodataReferenceCluster;
use App\Models\Reference\RefEthnicity;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Biodata
 * for managing ethnicities (Suku / ms-suku) without a code column.
 */
class EthnicityResource extends Resource
{
    protected static ?string $cluster = BiodataReferenceCluster::class;

    protected static ?string $model = RefEthnicity::class;

    protected static ?string $slug = 'ms-suku';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.biodata_references.ethnicities.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.biodata_references.ethnicities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.biodata_references.ethnicities.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('academic.biodata_references.ethnicities.fields.name'))
                ->required()
                ->maxLength(120)
                ->unique(table: RefEthnicity::class, column: 'name', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchable()
            ->searchPlaceholder(__('academic.biodata_references.ethnicities.search_placeholder'))
            ->defaultSort('name', 'asc')
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.biodata_references.ethnicities.fields.name'))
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
                    DeleteBulkAction::make()
                        ->label(__('academic.biodata_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEthnicities::route('/'),
        ];
    }
}
