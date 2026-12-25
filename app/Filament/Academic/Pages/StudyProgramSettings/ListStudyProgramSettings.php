<?php

namespace App\Filament\Academic\Pages\StudyProgramSettings;

use App\Enums\UserRole;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

/**
 * Native Filament 5 Table page for SIM Akademik Setting > Setting Prodi (list-settingprodi).
 * Displays University, Faculty, and Study Program nodes in deterministic tree order with
 * above-content Periode & Unit/Prodi filters, inline SelectColumn for Kurikulum Mahasiswa Baru,
 * 8 cascading ToggleColumn switches, and a detail View action.
 */
class ListStudyProgramSettings extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'list-settingprodi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.academic.pages.study-program-settings.list-study-program-settings';

    /**
     * Optional period ID query parameter used when returning from View/Edit detail pages.
     */
    #[Url(as: 'period')]
    public ?int $period = null;

    /**
     * Per-request memoized metadata map keyed by "{unit_type}:{unit_id}" for zero-N+1 rendering.
     *
     * @var array<string, array{label: string, type_label: ?string}>|null
     */
    private ?array $unitMetadataCache = null;

    /**
     * Per-request memoized string-keyed curriculum year select options.
     *
     * @var array<string, string>|null
     */
    private ?array $curriculumYearOptionsCache = null;

    /**
     * Track period IDs already ensured during the current request to avoid duplicate sync work.
     *
     * @var array<int, true>
     */
    private array $ensuredPeriodIds = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.setting');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.study_program_settings.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.study_program_settings.titles.list');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && $user->hasAnyRole(UserRole::academicStaffRoles());
    }

    public function mount(): void
    {
        $initialPeriodId = $this->resolveInitialPeriodId();

        if ($initialPeriodId !== null) {
            $this->ensurePeriodRows($initialPeriodId);

            if ($this->period !== null) {
                $this->tableFilters['ref_academic_period_id']['value'] = (string) $initialPeriodId;
            }
        }
    }

    /**
     * Ensure period rows exist whenever the user switches the Periode table filter.
     */
    public function updatedTableFilters(): void
    {
        $selectedPeriod = $this->tableFilters['ref_academic_period_id']['value'] ?? null;

        if (filled($selectedPeriod) && is_numeric($selectedPeriod)) {
            $periodId = (int) $selectedPeriod;
            $this->period = $periodId;
            $this->ensurePeriodRows($periodId);
        }
    }

    /**
     * Configure the native Filament 5 Table for hierarchical Setting Prodi management.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getBaseTableQuery())
            ->paginated(false)
            ->recordClasses(static fn (AcademicUnitSetting $record): ?string => match ($record->unit_type) {
                AcademicUnitSetting::UNIT_TYPE_UNIVERSITY => 'bg-primary-50/50 dark:bg-primary-950/20',
                AcademicUnitSetting::UNIT_TYPE_FACULTY => 'bg-gray-50/80 dark:bg-white/[0.03]',
                default => null,
            })
            ->columns([
                TextColumn::make('unit_label')
                    ->label(__('academic.study_program_settings.columns.study_program'))
                    ->getStateUsing(fn (AcademicUnitSetting $record): string => $this->resolveUnitLabel($record))
                    ->description(fn (AcademicUnitSetting $record): ?string => $this->resolveUnitTypeLabel($record))
                    ->weight(static fn (AcademicUnitSetting $record): FontWeight => $record->isStudyProgram()
                        ? FontWeight::Normal
                        : FontWeight::Bold)
                    ->icon(static fn (AcademicUnitSetting $record): Heroicon => match ($record->unit_type) {
                        AcademicUnitSetting::UNIT_TYPE_UNIVERSITY => Heroicon::OutlinedBuildingLibrary,
                        AcademicUnitSetting::UNIT_TYPE_FACULTY => Heroicon::OutlinedBuildingOffice2,
                        default => Heroicon::OutlinedAcademicCap,
                    })
                    ->iconColor(static fn (AcademicUnitSetting $record): string => match ($record->unit_type) {
                        AcademicUnitSetting::UNIT_TYPE_UNIVERSITY => 'primary',
                        AcademicUnitSetting::UNIT_TYPE_FACULTY => 'info',
                        default => 'gray',
                    })
                    ->extraCellAttributes(static fn (AcademicUnitSetting $record): array => match ($record->unit_type) {
                        AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM => ['style' => 'padding-left: 2.25rem; min-width: 17rem;'],
                        AcademicUnitSetting::UNIT_TYPE_FACULTY => ['style' => 'padding-left: 1.25rem; min-width: 17rem;'],
                        default => ['style' => 'min-width: 17rem;'],
                    })
                    ->wrap()
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => app(StudyProgramSettingService::class)->applyUnitSearch($query, $search),
                    ),

                SelectColumn::make('new_student_curriculum_year')
                    ->label(__('academic.study_program_settings.columns.new_student_curriculum_year'))
                    ->options(fn (): array => $this->getCurriculumYearSelectOptions())
                    ->placeholder(static fn (AcademicUnitSetting $record): string => $record->isStudyProgram()
                        ? __('academic.study_program_settings.placeholders.select_curriculum')
                        : '-')
                    ->selectablePlaceholder(true)
                    ->getStateUsing(static fn (AcademicUnitSetting $record): ?string => $record->isStudyProgram() && $record->new_student_curriculum_year !== null
                        ? (string) $record->new_student_curriculum_year
                        : null)
                    ->disabled(static fn (AcademicUnitSetting $record): bool => ! $record->isStudyProgram())
                    ->extraAttributes(static fn (AcademicUnitSetting $record): array => $record->isStudyProgram()
                        ? ['style' => 'min-width: 10.5rem;']
                        : ['style' => 'min-width: 10.5rem; opacity: 0.45;'])
                    ->wrapHeader()
                    ->updateStateUsing(function (AcademicUnitSetting $record, mixed $state): ?string {
                        if (! $record->isStudyProgram()) {
                            return null;
                        }

                        $parsedYear = filled($state) && ctype_digit(trim((string) $state))
                            ? (int) trim((string) $state)
                            : null;

                        app(StudyProgramSettingService::class)->updateCurriculumYear(
                            (int) $record->ref_academic_period_id,
                            (int) $record->unit_id,
                            $parsedYear,
                        );

                        Notification::make()
                            ->success()
                            ->title(__('academic.study_program_settings.notifications.curriculum_updated', [
                                'unit' => $this->resolveUnitLabel($record),
                            ]))
                            ->send();

                        return $parsedYear !== null ? (string) $parsedYear : null;
                    }),

                $this->makeCascadeToggleColumn('is_biodata_edit_open'),
                $this->makeCascadeToggleColumn('is_krs_open'),
                $this->makeCascadeToggleColumn('is_krs_validation_open'),
                $this->makeCascadeToggleColumn('is_krs_print_open'),
                $this->makeCascadeToggleColumn('is_khs_open'),
                $this->makeCascadeToggleColumn('is_grading_open'),
                $this->makeCascadeToggleColumn('is_questionnaire_open'),
                $this->makeCascadeToggleColumn('can_lecturer_generate_meetings'),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.study_program_settings.filters.period'))
                    ->options(static fn (): array => app(StudyProgramSettingService::class)->buildPeriodOptions())
                    ->default(fn (): ?int => $this->resolveInitialPeriodId())
                    ->selectablePlaceholder(false)
                    ->searchable()
                    ->native(false)
                    ->query(function (Builder $query, array $data): Builder {
                        $periodId = filled($data['value'] ?? null) && is_numeric($data['value'])
                            ? (int) $data['value']
                            : $this->resolveInitialPeriodId();

                        if ($periodId === null) {
                            return $query->whereRaw('1 = 0');
                        }

                        $this->ensurePeriodRows($periodId);

                        return $query->where('ref_academic_period_id', $periodId);
                    }),

                SelectFilter::make('unit_filter')
                    ->label(__('academic.study_program_settings.filters.unit'))
                    ->options(static fn (): array => app(StudyProgramSettingService::class)->buildUnitFilterOptions())
                    ->default(fn (): ?string => $this->resolveDefaultUnitFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitFilter = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(StudyProgramSettingService::class)->applyUnitFilter($query, $unitFilter);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                Action::make('view')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.study_program_settings.actions.view_detail'))
                    ->tooltip(__('academic.study_program_settings.actions.view_detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (AcademicUnitSetting $record): string => ViewStudyProgramSetting::getUrl([
                        'period' => (int) $record->ref_academic_period_id,
                        'unitType' => (string) $record->unit_type,
                        'unitId' => (int) $record->unit_id,
                    ], panel: 'academic')),
            ])
            ->emptyStateHeading(__('academic.study_program_settings.empty.rows'));
    }

    /**
     * Build a standardized centered Filament 5 ToggleColumn wired to transactional descendant cascade.
     */
    private function makeCascadeToggleColumn(string $column): ToggleColumn
    {
        return ToggleColumn::make($column)
            ->label(__('academic.study_program_settings.columns.'.$column))
            ->alignCenter()
            ->wrapHeader()
            ->updateStateUsing(function (AcademicUnitSetting $record, bool $state) use ($column): bool {
                app(StudyProgramSettingService::class)->toggleFlagWithCascade(
                    (int) $record->ref_academic_period_id,
                    (string) $record->unit_type,
                    (int) $record->unit_id,
                    $column,
                    $state,
                );

                $notificationKey = $record->isStudyProgram()
                    ? 'academic.study_program_settings.notifications.flag_updated'
                    : 'academic.study_program_settings.notifications.flag_updated_cascade';

                Notification::make()
                    ->success()
                    ->title(__($notificationKey, [
                        'unit' => $this->resolveUnitLabel($record),
                    ]))
                    ->send();

                return $state;
            });
    }

    /**
     * Return the base Eloquent query ordered deterministically by tree sort_order.
     *
     * @return Builder<AcademicUnitSetting>
     */
    private function getBaseTableQuery(): Builder
    {
        return AcademicUnitSetting::query()
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Ensure all hierarchy rows exist for the given period at most once per request.
     */
    private function ensurePeriodRows(int $periodId): void
    {
        if (isset($this->ensuredPeriodIds[$periodId])) {
            return;
        }

        app(StudyProgramSettingService::class)->ensurePeriodRowsExist($periodId);
        $this->ensuredPeriodIds[$periodId] = true;
    }

    /**
     * Resolve the initial period ID honoring the optional ?period= query parameter.
     */
    private function resolveInitialPeriodId(): ?int
    {
        $service = app(StudyProgramSettingService::class);
        $options = $service->buildPeriodOptions();

        if ($this->period !== null && array_key_exists($this->period, $options)) {
            return $this->period;
        }

        return $service->resolveDefaultPeriodId();
    }

    /**
     * Resolve the default Unit/Prodi filter key (root University node first).
     */
    private function resolveDefaultUnitFilterKey(): ?string
    {
        $options = app(StudyProgramSettingService::class)->buildUnitFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : null;
    }

    /**
     * Resolve the display label for a setting row from the memoized unit metadata map.
     */
    private function resolveUnitLabel(AcademicUnitSetting $record): string
    {
        $key = StudyProgramSettingService::buildUnitKey((string) $record->unit_type, (int) $record->unit_id);
        $meta = $this->getUnitMetadataMap()[$key] ?? null;

        return $meta['label'] ?? sprintf('%s #%d', $record->unit_type, (int) $record->unit_id);
    }

    /**
     * Resolve the subtle hierarchy type description (Universitas / Fakultas) for non-prodi rows.
     */
    private function resolveUnitTypeLabel(AcademicUnitSetting $record): ?string
    {
        $key = StudyProgramSettingService::buildUnitKey((string) $record->unit_type, (int) $record->unit_id);

        return $this->getUnitMetadataMap()[$key]['type_label'] ?? null;
    }

    /**
     * Return memoized per-request unit metadata map.
     *
     * @return array<string, array{label: string, type_label: ?string}>
     */
    private function getUnitMetadataMap(): array
    {
        if ($this->unitMetadataCache === null) {
            $this->unitMetadataCache = app(StudyProgramSettingService::class)->buildUnitMetadataMap();
        }

        return $this->unitMetadataCache;
    }

    /**
     * Return memoized string-keyed curriculum year select options for SelectColumn.
     *
     * @return array<string, string>
     */
    private function getCurriculumYearSelectOptions(): array
    {
        if ($this->curriculumYearOptionsCache === null) {
            $this->curriculumYearOptionsCache = app(StudyProgramSettingService::class)->buildCurriculumYearSelectOptions();
        }

        return $this->curriculumYearOptionsCache;
    }
}
