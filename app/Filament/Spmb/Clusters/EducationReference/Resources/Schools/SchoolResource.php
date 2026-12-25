<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\Schools;

use App\Enums\RegionLevel;
use App\Filament\Spmb\Clusters\EducationReference\Resources\Schools\Pages\ManageSchools;
use App\Filament\Spmb\Clusters\EducationReferenceCluster;
use App\Models\Reference\RefSchool;
use App\Models\Reference\Region;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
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
 * Modal-driven master reference resource for SPMB Origin Schools (Sekolah)
 * with cascading Province -> City/Regency filters backed by Neo Feeder ref_regions.
 */
class SchoolResource extends Resource
{
    protected static ?string $cluster = EducationReferenceCluster::class;

    protected static ?string $model = RefSchool::class;

    protected static ?string $slug = 'schools';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.education_references.schools.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.education_references.schools.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.education_references.schools.plural_label');
    }

    /**
     * Eager load province and regency regions to avoid N+1 queries.
     *
     * @return Builder<RefSchool>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['province', 'regency']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        TextInput::make('npsn')
                            ->label(__('spmb.education_references.schools.fields.npsn'))
                            ->required()
                            ->maxLength(20)
                            ->unique(table: RefSchool::class, column: 'npsn', ignoreRecord: true),
                        Select::make('province_id')
                            ->label(__('spmb.education_references.schools.fields.province_id'))
                            ->options(static fn (): array => self::getProvinceOptions())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(static fn (Set $set): mixed => $set('regency_id', null)),
                        Select::make('regency_id')
                            ->label(__('spmb.education_references.schools.fields.regency_id'))
                            ->options(static fn (Get $get): array => self::getRegencyOptions($get('province_id')))
                            ->searchable()
                            ->required()
                            ->disabled(static fn (Get $get): bool => blank($get('province_id'))),
                        Select::make('school_type')
                            ->label(__('spmb.education_references.schools.fields.school_type'))
                            ->options(static fn (): array => self::getSchoolTypeOptions())
                            ->default('SMA')
                            ->required(),
                        TextInput::make('name')
                            ->label(__('spmb.education_references.schools.fields.name'))
                            ->required()
                            ->maxLength(180),
                        Textarea::make('address')
                            ->label(__('spmb.education_references.schools.fields.address'))
                            ->required()
                            ->rows(2)
                            ->maxLength(255),
                        TextInput::make('rt')
                            ->label(__('spmb.education_references.schools.fields.rt'))
                            ->maxLength(10),
                    ]),
                    Group::make([
                        TextInput::make('rw')
                            ->label(__('spmb.education_references.schools.fields.rw'))
                            ->maxLength(10),
                        TextInput::make('postal_code')
                            ->label(__('spmb.education_references.schools.fields.postal_code'))
                            ->maxLength(10),
                        TextInput::make('phone')
                            ->label(__('spmb.education_references.schools.fields.phone'))
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label(__('spmb.education_references.schools.fields.email'))
                            ->email()
                            ->maxLength(150),
                        TextInput::make('website')
                            ->label(__('spmb.education_references.schools.fields.website'))
                            ->url()
                            ->placeholder('https://')
                            ->maxLength(150),
                        Select::make('accreditation')
                            ->label(__('spmb.education_references.schools.fields.accreditation'))
                            ->options(static fn (): array => self::getAccreditationOptions())
                            ->nullable(),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('npsn')
                    ->label(__('spmb.education_references.schools.fields.npsn'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.education_references.schools.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('accreditation')
                    ->label(__('spmb.education_references.schools.fields.accreditation'))
                    ->badge()
                    ->color(static fn (?string $state): string => match ($state) {
                        'A', 'Unggul' => 'success',
                        'B', 'Baik Sekali' => 'info',
                        'C', 'Baik' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('regency.name')
                    ->label(__('spmb.education_references.schools.fields.regency_column'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('province.name')
                    ->label(__('spmb.education_references.schools.fields.province_id'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('region')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('province_id')
                                    ->label(__('spmb.education_references.schools.filters.province'))
                                    ->placeholder(__('spmb.education_references.schools.filters.all_provinces'))
                                    ->options(static fn (): array => self::getProvinceOptions())
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(static fn (Set $set): mixed => $set('regency_id', null)),
                                Select::make('regency_id')
                                    ->label(__('spmb.education_references.schools.filters.regency'))
                                    ->placeholder(__('spmb.education_references.schools.filters.all_regencies'))
                                    ->options(static fn (Get $get): array => self::getRegencyOptions($get('province_id')))
                                    ->searchable()
                                    ->live()
                                    ->disabled(static fn (Get $get): bool => blank($get('province_id'))),
                            ]),
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['province_id'] ?? null),
                                static fn (Builder $sub): Builder => $sub->where('province_id', (string) $data['province_id']),
                            )
                            ->when(
                                filled($data['regency_id'] ?? null),
                                static fn (Builder $sub): Builder => $sub->where('regency_id', (string) $data['regency_id']),
                            );
                    })
                    ->indicateUsing(static function (array $data): array {
                        $indicators = [];

                        if (filled($data['province_id'] ?? null)) {
                            $provinceName = Region::query()
                                ->where('feeder_region_id', (string) $data['province_id'])
                                ->value('name') ?? (string) $data['province_id'];

                            $indicators[] = Indicator::make(sprintf(
                                '%s: %s',
                                __('spmb.education_references.schools.filters.province'),
                                $provinceName,
                            ))->removeField('province_id');
                        }

                        if (filled($data['regency_id'] ?? null)) {
                            $regencyName = Region::query()
                                ->where('feeder_region_id', (string) $data['regency_id'])
                                ->value('name') ?? (string) $data['regency_id'];

                            $indicators[] = Indicator::make(sprintf(
                                '%s: %s',
                                __('spmb.education_references.schools.filters.regency'),
                                $regencyName,
                            ))->removeField('regency_id');
                        }

                        return $indicators;
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->modalHeading(__('spmb.education_references.schools.modal_heading'))
                    ->modalWidth('4xl'),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->modalHeading(__('spmb.education_references.schools.modal_heading'))
                    ->modalWidth('4xl'),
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
     * Get province select options keyed by Neo Feeder region ID (id_wilayah).
     *
     * @return array<string, string>
     */
    public static function getProvinceOptions(): array
    {
        return Region::query()
            ->ofLevel(RegionLevel::Province)
            ->orderBy('name')
            ->pluck('name', 'feeder_region_id')
            ->all();
    }

    /**
     * Get cascading regency/city select options for a given province Neo Feeder region ID.
     *
     * @return array<string, string>
     */
    public static function getRegencyOptions(mixed $provinceFeederCode): array
    {
        if (! filled($provinceFeederCode)) {
            return [];
        }

        $province = Region::query()
            ->ofLevel(RegionLevel::Province)
            ->where('feeder_region_id', (string) $provinceFeederCode)
            ->first();

        if ($province === null) {
            return [];
        }

        return Region::query()
            ->ofLevel(RegionLevel::Regency)
            ->where('parent_id', $province->getKey())
            ->orderBy('name')
            ->pluck('name', 'feeder_region_id')
            ->all();
    }

    /**
     * Get localized school type options aligned with SEVIMA school master data.
     *
     * @return array<string, string>
     */
    public static function getSchoolTypeOptions(): array
    {
        $codes = ['SMA', 'SMK', 'MA', 'MAK', 'Paket C', 'Pondok Pesantren', 'Lainnya'];
        $options = [];

        foreach ($codes as $code) {
            $options[$code] = __('spmb.education_references.schools.school_types.'.$code);
        }

        return $options;
    }

    /**
     * Get localized school accreditation options aligned with BAN-S/M & SEVIMA.
     *
     * @return array<string, string>
     */
    public static function getAccreditationOptions(): array
    {
        $codes = ['A', 'B', 'C', 'Unggul', 'Baik Sekali', 'Baik', 'Belum Terakreditasi'];
        $options = [];

        foreach ($codes as $code) {
            $options[$code] = __('spmb.education_references.schools.accreditations.'.$code);
        }

        return $options;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchools::route('/'),
        ];
    }
}
