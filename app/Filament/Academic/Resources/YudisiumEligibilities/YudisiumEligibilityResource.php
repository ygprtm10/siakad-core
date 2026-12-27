<?php

namespace App\Filament\Academic\Resources\YudisiumEligibilities;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumEligibilities\Pages\ListYudisiumEligibilities;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumPeriod;
use App\Models\User;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View as ViewComponent;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Data Yudisium > Eligible / Pengajuan Yudisium (slug: list-eligibleyudisium).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 */
class YudisiumEligibilityResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $slug = 'list-eligibleyudisium';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_yudisium';
    }

    public static function getNavigationLabel(): string
    {
        return __('yudisium.eligibility.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('yudisium.eligibility.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('yudisium.eligibility.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return Builder<Student>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutUnitScope()
            ->with([
                'studyProgram',
                'entryPeriod',
                'semesterStatuses.academicPeriod',
                'finalTheses',
                'studentBills',
                'yudisiumApplications.yudisiumPeriod',
                'enrollments.lectureClass.course',
                'gradeConversions.course',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nim', 'asc')
            ->searchPlaceholder(__('yudisium.eligibility.search_placeholder'))
            ->recordActionsColumnLabel(__('yudisium.eligibility.columns.actions'))
            ->columns([
                TextColumn::make('full_name')
                    ->label(__('yudisium.eligibility.columns.student'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (Student $record): string => (string) ($record->nim ?? '-'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->where(static function (Builder $inner) use ($like): void {
                                $inner->where('full_name', 'like', $like)
                                    ->orWhere('nim', 'like', $like);
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('yudisium.eligibility.columns.study_program'))
                    ->state(static fn (Student $record): string => (string) ($record->studyProgram?->formatted_name ?? '-'))
                    ->description(static fn (Student $record): string => app(YudisiumService::class)->formatStudentCohortLabel($record))
                    ->wrap(),

                TextColumn::make('study_duration')
                    ->label(__('yudisium.eligibility.columns.study_duration'))
                    ->state(static fn (Student $record, mixed $livewire): string => self::evaluateForTable($record, $livewire)['study_duration_label'])
                    ->wrap(),

                TextColumn::make('passed_credits')
                    ->label(__('yudisium.eligibility.columns.passed_credits'))
                    ->state(static fn (Student $record, mixed $livewire): int => (int) self::evaluateForTable($record, $livewire)['passed_credits'])
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('passed_ipk')
                    ->label(__('yudisium.eligibility.columns.passed_ipk'))
                    ->state(static fn (Student $record, mixed $livewire): string => (string) self::evaluateForTable($record, $livewire)['ipk_formatted'])
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('thesis_status')
                    ->label(__('yudisium.eligibility.columns.thesis'))
                    ->state(static fn (Student $record, mixed $livewire): string => (string) self::evaluateForTable($record, $livewire)['thesis_status'])
                    ->badge()
                    ->color(static fn (Student $record, mixed $livewire): string => (string) self::evaluateForTable($record, $livewire)['thesis_color'])
                    ->alignCenter(),

                TextColumn::make('remaining_mandatory')
                    ->label(__('yudisium.eligibility.columns.remaining_mandatory'))
                    ->state(static fn (Student $record, mixed $livewire): int => (int) self::evaluateForTable($record, $livewire)['remaining_mandatory_courses'])
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                IconColumn::make('bill_free')
                    ->label(__('yudisium.eligibility.columns.bill_free'))
                    ->state(static fn (Student $record, mixed $livewire): bool => (bool) self::evaluateForTable($record, $livewire)['is_bill_free'])
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('eligibility_status_badge')
                    ->label(__('yudisium.eligibility.columns.status'))
                    ->state(static fn (Student $record, mixed $livewire): string => self::evaluateForTable($record, $livewire)['is_eligible']
                        ? __('yudisium.eligibility_badges.eligible')
                        : __('yudisium.eligibility_badges.ineligible'))
                    ->badge()
                    ->color(static fn (Student $record, mixed $livewire): string => self::evaluateForTable($record, $livewire)['is_eligible']
                        ? 'success'
                        : 'danger')
                    ->alignCenter(),

                TextColumn::make('eligibility_notes')
                    ->label(__('yudisium.eligibility.columns.notes'))
                    ->state(static fn (Student $record, mixed $livewire): array => self::evaluateForTable($record, $livewire)['reasons'])
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('yudisium.eligibility.filters.academic_period'))
                    ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(YudisiumService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false)
                    ->query(static fn (Builder $query): Builder => $query),

                SelectFilter::make('unit')
                    ->label(__('yudisium.eligibility.filters.unit'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(YudisiumService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(YudisiumService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereIn('study_program_id', $programIds);
                    }),

                SelectFilter::make('entry_period')
                    ->label(__('yudisium.eligibility.filters.entry_period'))
                    ->placeholder(__('yudisium.eligibility.filters.all_entry_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getEntryPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $entryPeriod = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($entryPeriod === '') {
                            return $query;
                        }

                        return app(YudisiumService::class)->finalThesisService
                            ->applyEntryPeriodFilter($query, [$entryPeriod]);
                    }),

                SelectFilter::make('eligibility_status')
                    ->label(__('yudisium.eligibility.filters.eligibility_status'))
                    ->placeholder(__('yudisium.eligibility.filters.all_eligibility_statuses'))
                    ->options(static fn (): array => [
                        'eligible' => __('yudisium.eligibility.filters.eligible'),
                        'ineligible' => __('yudisium.eligibility.filters.ineligible'),
                    ])
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $status = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if (! in_array($status, ['eligible', 'ineligible'], true)) {
                            return $query;
                        }

                        $service = app(YudisiumService::class);
                        $matchingIds = $service->resolveStudentIdsByEligibility(
                            $query,
                            $status,
                            $service->resolveDefaultAcademicPeriodId(),
                        );

                        if ($matchingIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereIn('academic_students.id', $matchingIds);
                    }),

                SelectFilter::make('participant_status')
                    ->label(__('yudisium.eligibility.filters.participant_status'))
                    ->placeholder(__('yudisium.eligibility.filters.all_participant_statuses'))
                    ->options(static fn (): array => [
                        'registered' => __('yudisium.eligibility.filters.registered'),
                        'unregistered' => __('yudisium.eligibility.filters.unregistered'),
                    ])
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $status = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        return match ($status) {
                            'registered' => $query->whereHas('yudisiumApplications'),
                            'unregistered' => $query->whereDoesntHave('yudisiumApplications'),
                            default => $query,
                        };
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                Action::make('add_to_yudisium')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('success')
                    ->icon('heroicon-m-plus')
                    ->tooltip(__('yudisium.eligibility.actions.add_single'))
                    ->visible(static fn (): bool => self::canManage())
                    ->modalHeading(__('yudisium.eligibility.single_add_modal.heading'))
                    ->modalDescription(__('yudisium.eligibility.single_add_modal.description'))
                    ->modalWidth('3xl')
                    ->modalSubmitActionLabel(__('yudisium.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->fillForm(static function (Student $record): array {
                        $selection = app(YudisiumService::class)->buildStudentPeriodSelectionData($record);

                        return [
                            'yudisium_period_id' => $selection['default_period_id'],
                        ];
                    })
                    ->schema(static function (Student $record, mixed $livewire): array {
                        $service = app(YudisiumService::class);
                        $evaluation = self::evaluateForTable($record, $livewire);
                        $selection = $service->buildStudentPeriodSelectionData($record);

                        $components = [];

                        if (! $evaluation['is_eligible']) {
                            $components[] = Callout::make()
                                ->warning()
                                ->icon(Heroicon::OutlinedExclamationTriangle)
                                ->description(__('yudisium.eligibility.single_add_modal.ineligible_warning'));
                        }

                        $components[] = Section::make(__('yudisium.eligibility.single_add_modal.student_info_section'))
                            ->compact()
                            ->schema([
                                Grid::make(['default' => 1, 'md' => 2])
                                    ->schema([
                                        TextEntry::make('student_nim')
                                            ->label(__('yudisium.eligibility.single_add_modal.fields.nim'))
                                            ->state((string) ($record->nim ?? '-')),

                                        TextEntry::make('student_name')
                                            ->label(__('yudisium.eligibility.single_add_modal.fields.name'))
                                            ->state((string) ($record->full_name ?? '-')),

                                        TextEntry::make('student_program')
                                            ->label(__('yudisium.eligibility.single_add_modal.fields.study_program'))
                                            ->state((string) ($record->studyProgram?->formatted_name ?? '-')),

                                        TextEntry::make('student_entry_period')
                                            ->label(__('yudisium.eligibility.single_add_modal.fields.entry_period'))
                                            ->state($service->formatStudentCohortLabel($record)),
                                    ]),
                            ]);

                        if ($selection['periods'] !== []) {
                            $components[] = ViewComponent::make('filament.academic.components.yudisium-period-selection-table')
                                ->viewData([
                                    'periods' => $selection['periods'],
                                ]);

                            $components[] = Radio::make('yudisium_period_id')
                                ->label(__('yudisium.eligibility.single_add_modal.fields.yudisium_period'))
                                ->options($selection['radio_options'])
                                ->descriptions($selection['radio_descriptions'])
                                ->required();
                        } else {
                            $components[] = Callout::make()
                                ->info()
                                ->description(__('yudisium.eligibility.single_add_modal.no_periods'));
                        }

                        return $components;
                    })
                    ->action(static function (Student $record, array $data): void {
                        abort_unless(self::canManage(), 403);

                        $periodId = (int) ($data['yudisium_period_id'] ?? 0);
                        if ($periodId <= 0) {
                            return;
                        }

                        app(YudisiumService::class)->createOrUpdateApplication($record, $periodId);

                        Notification::make()
                            ->success()
                            ->title(__('yudisium.eligibility.notifications.single_saved'))
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('bulk_add_yudisium')
                    ->label(__('yudisium.eligibility.actions.bulk_add'))
                    ->icon('heroicon-m-plus')
                    ->color('success')
                    ->visible(static fn (): bool => self::canManage())
                    ->modalHeading(__('yudisium.eligibility.bulk_add_modal.heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('yudisium.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('yudisium.actions.close'))
                    ->schema(static fn (mixed $livewire): array => [
                        Select::make('yudisium_period_id')
                            ->label(__('yudisium.eligibility.bulk_add_modal.period_field'))
                            ->placeholder(__('yudisium.eligibility.bulk_add_modal.period_placeholder'))
                            ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions(
                                self::resolveSelectedAcademicPeriodId($livewire),
                                onlyActive: true,
                            ))
                            ->searchable()
                            ->native(false)
                            ->required(),

                        Callout::make()
                            ->info()
                            ->icon(Heroicon::OutlinedInformationCircle)
                            ->description(__('yudisium.eligibility.bulk_add_modal.info_callout')),
                    ])
                    ->action(static function (EloquentCollection|Collection $records, array $data): void {
                        abort_unless(self::canManage(), 403);

                        if ($records->isEmpty()) {
                            Notification::make()
                                ->warning()
                                ->title(__('yudisium.eligibility.notifications.no_valid_students'))
                                ->send();

                            return;
                        }

                        $result = app(YudisiumService::class)->bulkCreateApplications(
                            $records,
                            (int) $data['yudisium_period_id'],
                        );

                        Notification::make()
                            ->success()
                            ->title(__('yudisium.eligibility.notifications.bulk_saved', [
                                'created' => $result['created'],
                                'skipped' => $result['skipped'],
                            ]))
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading(__('yudisium.eligibility.empty_table'));
    }

    /**
     * Evaluate a student's eligibility against the table's currently selected academic period.
     *
     * @return array<string, mixed>
     */
    private static function evaluateForTable(Student $student, mixed $livewire): array
    {
        $service = app(YudisiumService::class);
        $period = self::resolveReferencePeriodFromLivewire($livewire);

        return $service->evaluateStudentEligibility($student, $period);
    }

    /**
     * Resolve the active academic_period_id filter value from the Livewire list component.
     */
    private static function resolveSelectedAcademicPeriodId(mixed $livewire): ?int
    {
        if (is_object($livewire) && property_exists($livewire, 'tableFilters')) {
            $filters = is_array($livewire->tableFilters) ? $livewire->tableFilters : [];
            $value = $filters['academic_period_id']['value'] ?? null;

            if (is_numeric($value) && (int) $value > 0) {
                return (int) $value;
            }
        }

        return app(YudisiumService::class)->resolveDefaultAcademicPeriodId();
    }

    /**
     * Resolve the matching reference YudisiumPeriod for the table's active academic period filter.
     */
    private static function resolveReferencePeriodFromLivewire(mixed $livewire): ?YudisiumPeriod
    {
        return app(YudisiumService::class)
            ->resolveReferenceYudisiumPeriod(self::resolveSelectedAcademicPeriodId($livewire));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYudisiumEligibilities::route('/'),
        ];
    }
}
