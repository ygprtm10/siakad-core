<?php

namespace App\Filament\Spmb\Clusters\RegionReference\Resources\Regencies;

use App\Enums\RegionLevel;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Regencies\Pages\ManageRegencyReferences;
use App\Filament\Spmb\Clusters\RegionReferenceCluster;
use App\Models\Reference\Region;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for Cities/Regencies (Kota/Kabupaten)
 * under Referensi > Wilayah with Province filter, coordinates, and DTPK status.
 */
class RegencyReferenceResource extends Resource
{
    protected static ?string $cluster = RegionReferenceCluster::class;

    protected static ?string $model = Region::class;

    protected static ?string $slug = 'regencies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.region_references.regencies.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.region_references.regencies.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.region_references.regencies.plural_label');
    }

    /**
     * Scope query strictly to regency/city-level regions and eager load parent province.
     *
     * @return Builder<Region>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('level', RegionLevel::Regency->value)
            ->with('parent');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('parent_id')
                ->label(__('spmb.region_references.regencies.fields.province'))
                ->options(static fn (): array => self::getProvinceOptions())
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            TextInput::make('feeder_region_id')
                ->label(__('spmb.region_references.regencies.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: Region::class, column: 'feeder_region_id', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.region_references.regencies.fields.name'))
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
            Grid::make(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('latitude')
                        ->label(__('spmb.region_references.regencies.fields.latitude'))
                        ->numeric()
                        ->step('any')
                        ->minValue(-90)
                        ->maxValue(90)
                        ->nullable(),
                    TextInput::make('longitude')
                        ->label(__('spmb.region_references.regencies.fields.longitude'))
                        ->numeric()
                        ->step('any')
                        ->minValue(-180)
                        ->maxValue(180)
                        ->nullable(),
                ]),
            Checkbox::make('is_dtpk')
                ->label(__('spmb.region_references.regencies.fields.is_dtpk'))
                ->helperText(__('spmb.region_references.regencies.helpers.is_dtpk'))
                ->default(false)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('feeder_region_id')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('feeder_region_id')
                    ->label(__('spmb.region_references.regencies.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.region_references.regencies.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('latitude')
                    ->label(__('spmb.region_references.regencies.fields.latitude'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('longitude')
                    ->label(__('spmb.region_references.regencies.fields.longitude'))
                    ->placeholder('-')
                    ->sortable(),
                IconColumn::make('is_dtpk')
                    ->label(__('spmb.region_references.regencies.fields.is_dtpk'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('parent_id')
                    ->label(__('spmb.region_references.regencies.filters.province'))
                    ->placeholder(__('spmb.region_references.filters.all_provinces'))
                    ->options(static fn (): array => self::getProvinceOptions())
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
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['level'] = RegionLevel::Regency->value;
                        $data['country_code'] = $data['country_code'] ?? 'IDN';
                        $data['is_dtpk'] = (bool) ($data['is_dtpk'] ?? false);

                        return $data;
                    }),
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

    /**
     * Get province select options keyed by ref_regions primary ID.
     *
     * @return array<int, string>
     */
    public static function getProvinceOptions(): array
    {
        return Region::query()
            ->ofLevel(RegionLevel::Province)
            ->orderBy('feeder_region_id')
            ->pluck('name', 'id')
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRegencyReferences::route('/'),
        ];
    }
}
