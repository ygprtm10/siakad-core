<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\Pages\CreateHonorRate;
use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\Pages\EditHonorRate;
use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\Pages\ListHonorRates;
use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\Pages\ViewHonorRate;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\RefHonorRate;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing honorarium rate schedules (Tarif Honor / list-honortarif).
 */
class HonorRateResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefHonorRate::class;

    protected static ?string $slug = 'list-honortarif';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 7;

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.honor_rates.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.honor_rates.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.honor_rates.plural_label');
    }

    /**
     * Eager-load all five reference relationships to prevent N+1 queries.
     *
     * @return Builder<RefHonorRate>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'honorType',
            'employeeType',
            'functionalPosition',
            'structuralPosition',
            'educationLevel',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.employee_references.honor_rates.detail_title'))
                    ->icon(Heroicon::OutlinedCurrencyDollar)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('ref_honor_type_id')
                                    ->label(__('academic.employee_references.honor_rates.fields.honor_type'))
                                    ->relationship('honorType', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.select_honor_type'))
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->rule(static function (Get $get, ?RefHonorRate $record): Closure {
                                        return static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                            $honorTypeId = self::normalizeNullableId($value);
                                            $employeeTypeId = self::normalizeNullableId($get('ref_employee_type_id'));

                                            if ($honorTypeId === null || $employeeTypeId === null) {
                                                return;
                                            }

                                            $isDuplicate = RefHonorRate::hasDuplicateCombination(
                                                honorTypeId: $honorTypeId,
                                                employeeTypeId: $employeeTypeId,
                                                functionalPositionId: self::normalizeNullableId($get('ref_functional_position_id')),
                                                structuralPositionId: self::normalizeNullableId($get('ref_structural_position_id')),
                                                educationLevelId: self::normalizeNullableId($get('ref_education_level_id')),
                                                ignoreId: $record?->getKey(),
                                            );

                                            if ($isDuplicate) {
                                                $fail(__('academic.employee_references.honor_rates.validation.duplicate_combination'));
                                            }
                                        };
                                    }),
                                Select::make('ref_employee_type_id')
                                    ->label(__('academic.employee_references.honor_rates.fields.employee_type'))
                                    ->relationship('employeeType', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.select_employee_type'))
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->native(false),
                                Select::make('ref_functional_position_id')
                                    ->label(__('academic.employee_references.honor_rates.fields.functional_position'))
                                    ->relationship('functionalPosition', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_functional_positions'))
                                    ->nullable()
                                    ->searchable()
                                    ->preload()
                                    ->native(false),
                            ]),
                        Group::make()
                            ->schema([
                                Select::make('ref_structural_position_id')
                                    ->label(__('academic.employee_references.honor_rates.fields.structural_position'))
                                    ->relationship(
                                        'structuralPosition',
                                        'name',
                                        static fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('code'),
                                    )
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_structural_positions'))
                                    ->nullable()
                                    ->searchable()
                                    ->preload()
                                    ->native(false),
                                Select::make('ref_education_level_id')
                                    ->label(__('academic.employee_references.honor_rates.fields.education_level'))
                                    ->relationship(
                                        'educationLevel',
                                        'name',
                                        static fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('code'),
                                    )
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_education_levels'))
                                    ->nullable()
                                    ->searchable()
                                    ->preload()
                                    ->native(false),
                                TextInput::make('rate_amount')
                                    ->label(__('academic.employee_references.honor_rates.fields.rate_amount'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.employee_references.honor_rates.detail_title'))
                    ->icon(Heroicon::OutlinedCurrencyDollar)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('honorType.name')
                                    ->label(__('academic.employee_references.honor_rates.fields.honor_type'))
                                    ->weight(FontWeight::SemiBold),
                                TextEntry::make('employeeType.name')
                                    ->label(__('academic.employee_references.honor_rates.fields.employee_type')),
                                TextEntry::make('functionalPosition.name')
                                    ->label(__('academic.employee_references.honor_rates.fields.functional_position'))
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_functional_positions')),
                            ]),
                        Group::make()
                            ->schema([
                                TextEntry::make('structuralPosition.name')
                                    ->label(__('academic.employee_references.honor_rates.fields.structural_position'))
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_structural_positions')),
                                TextEntry::make('educationLevel.name')
                                    ->label(__('academic.employee_references.honor_rates.fields.education_level'))
                                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_education_levels')),
                                TextEntry::make('rate_amount')
                                    ->label(__('academic.employee_references.honor_rates.fields.rate_amount'))
                                    ->numeric(decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.')
                                    ->weight(FontWeight::SemiBold),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('honorType.name')
                    ->label(__('academic.employee_references.honor_rates.columns.honor_type'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employeeType.name')
                    ->label(__('academic.employee_references.honor_rates.columns.employee_type'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('functionalPosition.name')
                    ->label(__('academic.employee_references.honor_rates.columns.functional_position'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('structuralPosition.name')
                    ->label(__('academic.employee_references.honor_rates.columns.structural_position'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('educationLevel.name')
                    ->label(__('academic.employee_references.honor_rates.columns.education_level'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rate_amount')
                    ->label(__('academic.employee_references.honor_rates.columns.rate_amount'))
                    ->numeric(decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_honor_type_id')
                    ->label(__('academic.employee_references.honor_rates.fields.honor_type'))
                    ->relationship('honorType', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_honor_types'))
                    ->searchable()
                    ->preload()
                    ->native(false),
                SelectFilter::make('ref_employee_type_id')
                    ->label(__('academic.employee_references.honor_rates.fields.employee_type'))
                    ->relationship('employeeType', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_employee_types'))
                    ->searchable()
                    ->preload()
                    ->native(false),
                SelectFilter::make('ref_functional_position_id')
                    ->label(__('academic.employee_references.honor_rates.fields.functional_position'))
                    ->relationship('functionalPosition', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_functional_positions'))
                    ->searchable()
                    ->preload()
                    ->native(false),
                SelectFilter::make('ref_structural_position_id')
                    ->label(__('academic.employee_references.honor_rates.fields.structural_position'))
                    ->relationship(
                        'structuralPosition',
                        'name',
                        static fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('code'),
                    )
                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_structural_positions'))
                    ->searchable()
                    ->preload()
                    ->native(false),
                SelectFilter::make('ref_education_level_id')
                    ->label(__('academic.employee_references.honor_rates.fields.education_level'))
                    ->relationship(
                        'educationLevel',
                        'name',
                        static fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('code'),
                    )
                    ->placeholder(__('academic.employee_references.honor_rates.placeholders.all_education_levels'))
                    ->searchable()
                    ->preload()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->icon(Heroicon::OutlinedEye),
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
                        ->label(__('academic.employee_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHonorRates::route('/'),
            'create' => CreateHonorRate::route('/create'),
            'view' => ViewHonorRate::route('/{record}'),
            'edit' => EditHonorRate::route('/{record}/edit'),
        ];
    }

    /**
     * Normalize an optional foreign key state into a positive integer or null.
     */
    private static function normalizeNullableId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
