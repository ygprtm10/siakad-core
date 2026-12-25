<?php

namespace App\Filament\Spmb\Clusters\RegionReference\Resources\Districts;

use App\Enums\RegionLevel;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Districts\Pages\ManageDistrictReferences;
use App\Filament\Spmb\Clusters\RegionReferenceCluster;
use App\Models\Reference\Region;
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
 * Modal-driven master reference resource for Districts (Kecamatan) under Referensi > Wilayah
 * with cascading Province -> City/Regency top filters and cascading modal form.
 */
class DistrictReferenceResource extends Resource
{
    protected static ?string $cluster = RegionReferenceCluster::class;

    protected static ?string $model = Region::class;

    protected static ?string $slug = 'districts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.region_references.districts.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.region_references.districts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.region_references.districts.plural_label');
    }

    /**
     * Scope query strictly to district-level regions and eager load regency & province ancestors.
     *
     * @return Builder<Region>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('level', RegionLevel::District->value)
            ->with(['parent', 'parent.parent']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('province_id')
                ->label(__('spmb.region_references.districts.fields.province'))
                ->options(static fn (): array => self::getProvinceOptions())
                ->searchable()
                ->preload()
                ->required()
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(static fn (Set $set): mixed => $set('parent_id', null))
                ->columnSpanFull(),
            Select::make('parent_id')
                ->label(__('spmb.region_references.districts.fields.regency'))
                ->options(static fn (Get $get): array => self::getRegencyOptions($get('province_id')))
                ->searchable()
                ->required()
                ->disabled(static fn (Get $get): bool => blank($get('province_id')))
                ->columnSpanFull(),
            TextInput::make('feeder_region_id')
                ->label(__('spmb.region_references.districts.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: Region::class, column: 'feeder_region_id', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.region_references.districts.fields.name'))
                ->required()
                ->maxLength(150)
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
                    ->label(__('spmb.region_references.districts.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.region_references.districts.fields.name'))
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
                                Select::make('province_id')
                                    ->label(__('spmb.region_references.districts.filters.province'))
                                    ->placeholder(__('spmb.region_references.filters.all_provinces'))
                                    ->options(static fn (): array => self::getProvinceOptions())
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(static fn (Set $set): mixed => $set('parent_id', null)),
                                Select::make('parent_id')
                                    ->label(__('spmb.region_references.districts.filters.regency'))
                                    ->placeholder(__('spmb.region_references.filters.all_regencies'))
                                    ->options(static fn (Get $get): array => self::getRegencyOptions($get('province_id')))
                                    ->searchable()
                                    ->live()
                                    ->disabled(static fn (Get $get): bool => blank($get('province_id'))),
                            ]),
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['parent_id'] ?? null),
                                static fn (Builder $sub): Builder => $sub->where('parent_id', (int) $data['parent_id']),
                                static fn (Builder $sub): Builder => $sub->when(
                                    filled($data['province_id'] ?? null),
                                    static fn (Builder $provinceSub): Builder => $provinceSub->whereHas(
                                        'parent',
                                        static fn (Builder $parentQuery): Builder => $parentQuery->where('parent_id', (int) $data['province_id']),
                                    ),
                                ),
                            );
                    })
                    ->indicateUsing(static function (array $data): array {
                        $indicators = [];

                        if (filled($data['province_id'] ?? null)) {
                            $provinceName = Region::query()
                                ->whereKey((int) $data['province_id'])
                                ->value('name') ?? (string) $data['province_id'];

                            $indicators[] = Indicator::make(sprintf(
                                '%s: %s',
                                __('spmb.region_references.districts.filters.province'),
                                $provinceName,
                            ))->removeField('province_id');
                        }

                        if (filled($data['parent_id'] ?? null)) {
                            $regencyName = Region::query()
                                ->whereKey((int) $data['parent_id'])
                                ->value('name') ?? (string) $data['parent_id'];

                            $indicators[] = Indicator::make(sprintf(
                                '%s: %s',
                                __('spmb.region_references.districts.filters.regency'),
                                $regencyName,
                            ))->removeField('parent_id');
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
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->mutateRecordDataUsing(static function (Region $record, array $data): array {
                        $record->loadMissing('parent');
                        $data['province_id'] = $record->parent?->parent_id;

                        return $data;
                    })
                    ->mutateDataUsing(static function (array $data): array {
                        $data['level'] = RegionLevel::District->value;
                        $data['country_code'] = $data['country_code'] ?? 'IDN';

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

    /**
     * Get cascading regency/city select options for a given province ID.
     *
     * @return array<int, string>
     */
    public static function getRegencyOptions(mixed $provinceId): array
    {
        if (! filled($provinceId)) {
            return [];
        }

        return Region::query()
            ->ofLevel(RegionLevel::Regency)
            ->where('parent_id', (int) $provinceId)
            ->orderBy('feeder_region_id')
            ->pluck('name', 'id')
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDistrictReferences::route('/'),
        ];
    }
}
