<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\Occupations;

use App\Filament\Academic\Clusters\BiodataReference\Resources\Occupations\Pages\ManageOccupations;
use App\Filament\Academic\Clusters\BiodataReferenceCluster;
use App\Models\Reference\RefOccupation;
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
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Biodata
 * for managing occupations (Pekerjaan / ms-pekerjaan), reusing ref_occupations.
 */
class OccupationResource extends Resource
{
    protected static ?string $cluster = BiodataReferenceCluster::class;

    protected static ?string $model = RefOccupation::class;

    protected static ?string $slug = 'ms-pekerjaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.biodata_references.occupations.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.biodata_references.occupations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.biodata_references.occupations.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.biodata_references.occupations.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefOccupation::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.biodata_references.occupations.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchable()
            ->searchPlaceholder(__('academic.biodata_references.occupations.search_placeholder'))
            ->defaultSort('id', 'asc')
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.biodata_references.occupations.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.biodata_references.occupations.fields.name'))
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
            'index' => ManageOccupations::route('/'),
        ];
    }
}
