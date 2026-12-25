<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Districts;

use App\Filament\Academic\Clusters\RegionReference\Resources\Districts\Pages\ManageDistricts;
use App\Filament\Academic\Clusters\RegionReferenceCluster;
use App\Models\Reference\RefCity;
use App\Models\Reference\RefDistrict;
use App\Models\Reference\RefProvince;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for Districts (Kecamatan / ms-kecamatan)
 * under Data Pelengkap > Wilayah in SIM Akademik (/academic) with cascading Province -> City filters.
 */
class DistrictResource extends Resource
{
    protected static ?string $cluster = RegionReferenceCluster::class;

    protected static ?string $model = RefDistrict::class;

    protected static ?string $slug = 'ms-kecamatan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.region_references.districts.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.region_references.districts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.region_references.districts.plural_label');
    }

    /**
     * Eager-load parent city and province to prevent N+1 queries.
     *
     * @return Builder<RefDistrict>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['city', 'city.province']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_province_id')
                ->label(__('academic.region_references.districts.fields.province'))
                ->options(static fn (): array => self::getProvinceOptions())
                ->searchable()
                ->preload()
                ->required()
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(static fn (Set $set): mixed => $set('ref_city_id', null))
                ->columnSpanFull(),
            Select::make('ref_city_id')
                ->label(__('academic.region_references.districts.fields.city'))
                ->options(static fn (Get $get): array => self::getCityOptions($get('ref_province_id')))
                ->searchable()
                ->required()
                ->disabled(static fn (Get $get): bool => blank($get('ref_province_id')))
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('academic.region_references.districts.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefDistrict::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.region_references.districts.fields.name'))
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.region_references.districts.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.region_references.districts.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
            ])
            ->filters([
                Filter::make('region')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('ref_province_id')
                                    ->label(__('academic.region_references.districts.filters.province'))
                                    ->placeholder(__('academic.region_references.filters.all_provinces'))
                                    ->options(static fn (): array => self::getProvinceOptions())
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(static fn (Set $set): mixed => $set('ref_city_id', null)),
                                Select::make('ref_city_id')
                                    ->label(__('academic.region_references.districts.filters.city'))
                                    ->placeholder(__('academic.region_references.filters.all_cities'))
                                    ->options(static fn (Get $get): array => self::getCityOptions($get('ref_province_id')))
                                    ->searchable()
                                    ->live()
                                    ->disabled(static fn (Get $get): bool => blank($get('ref_province_id'))),
                            ]),
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['ref_city_id'] ?? null),
                                static fn (Builder $sub): Builder => $sub->where('ref_city_id', (int) $data['ref_city_id']),
                                static fn (Builder $sub): Builder => $sub->when(
                                    filled($data['ref_province_id'] ?? null),
                                    static fn (Builder $provinceSub): Builder => $provinceSub->whereHas(
                                        'city',
                                        static fn (Builder $cityQuery): Builder => $cityQuery->where('ref_province_id', (int) $data['ref_province_id']),
                                    ),
                                ),
                            );
                    })
                    ->indicateUsing(static function (array $data): array {
                        $indicators = [];

                        if (filled($data['ref_province_id'] ?? null)) {
                            $provinceName = RefProvince::query()
                                ->whereKey((int) $data['ref_province_id'])
                                ->value('name') ?? (string) $data['ref_province_id'];

                            $indicators[] = Indicator::make(sprintf(
                                '%s: %s',
                                __('academic.region_references.districts.filters.province'),
                                $provinceName,
                            ))->removeField('ref_province_id');
                        }

                        if (filled($data['ref_city_id'] ?? null)) {
                            $cityName = RefCity::query()
                                ->whereKey((int) $data['ref_city_id'])
                                ->value('name') ?? (string) $data['ref_city_id'];

                            $indicators[] = Indicator::make(sprintf(
                                '%s: %s',
                                __('academic.region_references.districts.filters.city'),
                                $cityName,
                            ))->removeField('ref_city_id');
                        }

                        return $indicators;
                    }),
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
                    ->label(__('academic.region_references.actions.edit'))
                    ->mutateRecordDataUsing(static function (RefDistrict $record, array $data): array {
                        $record->loadMissing('city');
                        $data['ref_province_id'] = $record->city?->ref_province_id;

                        return $data;
                    }),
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

    /**
     * Get province select options ordered by BPS/Kemendagri code.
     *
     * @return array<int, string>
     */
    public static function getProvinceOptions(): array
    {
        return RefProvince::query()
            ->orderBy('code')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Get cascading city/regency select options for a given province ID.
     *
     * @return array<int, string>
     */
    public static function getCityOptions(mixed $provinceId): array
    {
        if (! filled($provinceId)) {
            return [];
        }

        return RefCity::query()
            ->where('ref_province_id', (int) $provinceId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDistricts::route('/'),
        ];
    }
}
