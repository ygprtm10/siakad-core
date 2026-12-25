<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\LecturerPredicates;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\LecturerPredicates\Pages\ManageLecturerPredicates;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLecturerPredicate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing lecturer predicates (Predikat Pegawai / Predikat Dosen / ms-predikatdosen).
 */
class LecturerPredicateResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefLecturerPredicate::class;

    protected static ?string $slug = 'ms-predikatdosen';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.lecturer_predicates.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.lecturer_predicates.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.lecturer_predicates.plural_label');
    }

    /**
     * Eager-load academic period relation to prevent N+1 queries.
     *
     * @return Builder<RefLecturerPredicate>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('academicPeriod');
    }

    /**
     * Resolve the default active or latest academic period ID for filters and forms.
     */
    public static function getDefaultPeriodId(): ?int
    {
        $activeId = AcademicPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->value('id');

        if ($activeId !== null) {
            return (int) $activeId;
        }

        $latestId = AcademicPeriod::query()
            ->orderByDesc('code')
            ->value('id');

        return $latestId !== null ? (int) $latestId : null;
    }

    /**
     * Build ordered academic period options for copy modals and forms.
     *
     * @return array<int, string>
     */
    public static function getPeriodSelectOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->get()
            ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                (int) $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
            ])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_academic_period_id')
                ->label(__('academic.employee_references.lecturer_predicates.fields.academic_period'))
                ->relationship('academicPeriod', 'name', static fn (Builder $query): Builder => $query->orderByDesc('code'))
                ->getOptionLabelFromRecordUsing(static fn (AcademicPeriod $record): string => sprintf('%s — %s', $record->code, $record->name))
                ->default(static fn (): ?int => static::getDefaultPeriodId())
                ->searchable()
                ->preload()
                ->native(false)
                ->required()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('academic.employee_references.lecturer_predicates.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(
                    table: RefLecturerPredicate::class,
                    column: 'code',
                    ignoreRecord: true,
                    modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                        ->where('ref_academic_period_id', $get('ref_academic_period_id')),
                )
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
            TextInput::make('name')
                ->label(__('academic.employee_references.lecturer_predicates.fields.name'))
                ->required()
                ->maxLength(120),
            TextInput::make('name_en')
                ->label(__('academic.employee_references.lecturer_predicates.fields.name_en'))
                ->maxLength(120)
                ->nullable()
                ->columnSpanFull(),
            TextInput::make('min_score')
                ->label(__('academic.employee_references.lecturer_predicates.fields.min_score'))
                ->numeric()
                ->minValue(0)
                ->maxValue(9999.99)
                ->step(0.01)
                ->default(0)
                ->required(),
            TextInput::make('max_score')
                ->label(__('academic.employee_references.lecturer_predicates.fields.max_score'))
                ->numeric()
                ->minValue(0)
                ->maxValue(9999.99)
                ->step(0.01)
                ->default(0)
                ->gte('min_score')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.employee_references.lecturer_predicates.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.employee_references.lecturer_predicates.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(__('academic.employee_references.lecturer_predicates.fields.name_en'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('min_score')
                    ->label(__('academic.employee_references.lecturer_predicates.fields.min_score'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('max_score')
                    ->label(__('academic.employee_references.lecturer_predicates.fields.max_score'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.employee_references.lecturer_predicates.fields.academic_period'))
                    ->relationship('academicPeriod', 'name', static fn (Builder $query): Builder => $query->orderByDesc('code'))
                    ->default(static fn (): ?int => static::getDefaultPeriodId())
                    ->searchable()
                    ->preload()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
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
                        ->label(__('academic.employee_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLecturerPredicates::route('/'),
        ];
    }
}
