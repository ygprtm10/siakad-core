<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Cities;

use App\Filament\Academic\Clusters\RegionReference\Resources\Cities\Pages\ManageCities;
use App\Filament\Academic\Clusters\RegionReferenceCluster;
use App\Models\Reference\RefCity;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for Cities/Regencies (Kota / ms-kota)
 * under Data Pelengkap > Wilayah in SIM Akademik (/academic).
 */
class CityResource extends Resource
{
    protected static ?string $cluster = RegionReferenceCluster::class;

    protected static ?string $model = RefCity::class;

    protected static ?string $slug = 'ms-kota';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.region_references.cities.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.region_references.cities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.region_references.cities.plural_label');
    }

    /**
     * Eager-load parent province to prevent N+1 queries.
     *
     * @return Builder<RefCity>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('province');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_province_id')
                ->label(__('academic.region_references.cities.fields.province'))
                ->relationship('province', 'name', static fn (Builder $query): Builder => $query->orderBy('code'))
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('academic.region_references.cities.fields.code'))
                ->required()
                ->maxLength(15)
                ->unique(table: RefCity::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.region_references.cities.fields.name'))
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.region_references.cities.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.region_references.cities.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('ref_province_id')
                    ->label(__('academic.region_references.cities.filters.province'))
                    ->placeholder(__('academic.region_references.filters.all_provinces'))
                    ->relationship('province', 'name', static fn (Builder $query): Builder => $query->orderBy('code'))
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.region_references.actions.edit'))
                    ->label(__('academic.region_references.actions.edit')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.region_references.actions.delete'))
                    ->label(__('academic.region_references.actions.delete')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.region_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCities::route('/'),
        ];
    }
}
