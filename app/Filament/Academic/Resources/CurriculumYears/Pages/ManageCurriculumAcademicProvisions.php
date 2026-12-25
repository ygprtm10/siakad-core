<?php

namespace App\Filament\Academic\Resources\CurriculumYears\Pages;

use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Services\Academic\CurriculumAcademicProvisionService;
use App\Services\Academic\CurriculumGradeScaleService;
use App\Services\Academic\CurriculumYearService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Dynamic Record Sub-Navigation Page: Ketentuan Akademik ({record}/ketentuan-akademik/{educationLevel})
 * inside CurriculumYearResource, rendered dynamically for every active University Education Level
 * (D3, S1, S2, S3, Profesi, etc.).
 *
 * Exposes all 4 native Filament 5 tabs:
 * 1. Skala Nilai (grade_scales)
 * 2. Batas SKS (credit_limits)
 * 3. Predikat Kelulusan (graduation_predicates)
 * 4. Aturan Evaluasi (evaluation_rules)
 *
 * @property-read Schema $periodFilterForm
 * @property-read Schema $gradeScalesForm
 * @property-read Schema $creditLimitsForm
 * @property-read Schema $graduationPredicatesForm
 * @property-read Schema $evaluationRulesForm
 */
class ManageCurriculumAcademicProvisions extends Page
{
    use InteractsWithRecord;

    public const TAB_GRADE_SCALES = 'grade_scales';

    public const TAB_CREDIT_LIMITS = 'credit_limits';

    public const TAB_GRADUATION_PREDICATES = 'graduation_predicates';

    public const TAB_EVALUATION_RULES = 'evaluation_rules';

    protected static string $resource = CurriculumYearResource::class;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.academic.pages.curriculum-years.manage-curriculum-academic-provisions';

    public int $educationLevelId = 0;

    public string $educationLevelLabel = '';

    public string $activeTab = self::TAB_GRADE_SCALES;

    public bool $isEditing = false;

    public string $selectedPeriodKey = CurriculumGradeScaleService::PERIOD_KEY_INITIAL;

    /**
     * Live state for Tab 1 (Skala Nilai) effective-period selector.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [
        'period_key' => CurriculumGradeScaleService::PERIOD_KEY_INITIAL,
    ];

    /**
     * Live state for Tab 1 (Skala Nilai) Edit Mode Repeater.
     *
     * @var array<string, mixed>|null
     */
    public ?array $gradeScalesData = [];

    /**
     * Live state for Tab 2 (Batas SKS) Edit Mode Repeater.
     *
     * @var array<string, mixed>|null
     */
    public ?array $creditLimitsData = [];

    /**
     * Live state for Tab 3 (Predikat Kelulusan) Edit Mode Repeater.
     *
     * @var array<string, mixed>|null
     */
    public ?array $graduationPredicatesData = [];

    /**
     * Live state for Tab 4 (Aturan Evaluasi) Edit Mode Repeater.
     *
     * @var array<string, mixed>|null
     */
    public ?array $evaluationRulesData = [];

    /**
     * Refreshed View Mode payload for Tab 1 (Skala Nilai).
     *
     * @var array<string, mixed>
     */
    public array $gradeScaleViewData = [];

    /**
     * Refreshed View Mode rows for Tab 2 (Batas SKS).
     *
     * @var list<array<string, mixed>>
     */
    public array $creditLimitRows = [];

    public bool $hasExistingCreditLimits = false;

    /**
     * Refreshed View Mode rows for Tab 3 (Predikat Kelulusan).
     *
     * @var list<array<string, mixed>>
     */
    public array $predicateRows = [];

    public bool $hasExistingPredicates = false;

    /**
     * Refreshed View Mode rows for Tab 4 (Aturan Evaluasi).
     *
     * @var list<array<string, mixed>>
     */
    public array $evaluationRuleRows = [];

    public bool $hasExistingEvaluationRules = false;

    /**
     * Authorize access using the parent CurriculumYearResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof RefCurriculumYear) {
            return false;
        }

        return CurriculumYearResource::canView($record);
    }

    public function getTitle(): string|Htmlable
    {
        $key = match ($this->activeTab) {
            self::TAB_CREDIT_LIMITS => 'academic.curriculum_management.curriculum_years.academic_provisions.titles.credit_limits',
            self::TAB_GRADUATION_PREDICATES => 'academic.curriculum_management.curriculum_years.academic_provisions.titles.graduation_predicates',
            self::TAB_EVALUATION_RULES => 'academic.curriculum_management.curriculum_years.academic_provisions.titles.evaluation_rules',
            default => 'academic.curriculum_management.curriculum_years.academic_provisions.titles.grade_scales',
        };

        return __($key, [
            'level' => $this->educationLevelLabel,
        ]);
    }

    public function getBreadcrumb(): string
    {
        return $this->educationLevelLabel;
    }

    public function mount(int|string $record, int|string $educationLevel): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $levelId = (int) $educationLevel;
        $level = app(CurriculumAcademicProvisionService::class)->findEducationLevel($levelId);

        abort_unless($level instanceof RefUniversityEducationLevel, 404);

        if ($this->record instanceof RefCurriculumYear) {
            $this->record->loadMissing('effectiveAcademicPeriod');
        }

        $this->educationLevelId = (int) $level->getKey();
        $this->educationLevelLabel = $level->display_label;
        $this->activeTab = self::TAB_GRADE_SCALES;
        $this->isEditing = false;
        $this->selectedPeriodKey = CurriculumGradeScaleService::PERIOD_KEY_INITIAL;

        $this->periodFilterForm->fill([
            'period_key' => $this->selectedPeriodKey,
        ]);

        $this->refreshAllTabData();
    }

    /**
     * Determine whether the authenticated user may mutate academic provisions.
     */
    public function canManage(): bool
    {
        return CurriculumYearResource::canManageGeneralCpls();
    }

    /**
     * Prepare logic-free Tahun Kurikulum Summary Strip payload for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;

        return app(CurriculumYearService::class)->buildSummaryStripData($curriculumYear);
    }

    /**
     * Switch active tab among the 4 supported provisions, exiting Edit Mode cleanly.
     */
    public function switchTab(string $tab): void
    {
        if (! in_array($tab, [
            self::TAB_GRADE_SCALES,
            self::TAB_CREDIT_LIMITS,
            self::TAB_GRADUATION_PREDICATES,
            self::TAB_EVALUATION_RULES,
        ], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->isEditing = false;
        $this->gradeScalesData = [];
        $this->creditLimitsData = [];
        $this->graduationPredicatesData = [];
        $this->evaluationRulesData = [];
        $this->resetValidation();
        $this->refreshAllTabData();
    }

    /**
     * Enter Edit Mode for the currently active tab and hydrate its Repeater form with dot-decimals.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->isEditing) {
            return;
        }

        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $year = (string) $curriculumYear->year;
        $service = app(CurriculumAcademicProvisionService::class);

        $this->resetValidation();

        if ($this->activeTab === self::TAB_GRADE_SCALES) {
            $periodId = $service->parsePeriodKey($this->selectedPeriodKey);
            $this->gradeScalesForm->fill([
                'scales' => $service->formatGradeScalesForEdit($year, $this->educationLevelId, $periodId),
            ]);
        } elseif ($this->activeTab === self::TAB_CREDIT_LIMITS) {
            $this->creditLimitsForm->fill([
                'limits' => $service->formatCreditLimitsForEdit($year, $this->educationLevelId),
            ]);
        } elseif ($this->activeTab === self::TAB_GRADUATION_PREDICATES) {
            $this->graduationPredicatesForm->fill([
                'predicates' => $service->formatLevelPredicatesForEdit($year, $this->educationLevelId),
            ]);
        } else {
            $this->evaluationRulesForm->fill([
                'rules' => $service->formatEvaluationRulesForEdit($year, $this->educationLevelId),
            ]);
        }

        $this->isEditing = true;
    }

    /**
     * Discard unsaved edits and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->gradeScalesData = [];
        $this->creditLimitsData = [];
        $this->graduationPredicatesData = [];
        $this->evaluationRulesData = [];
        $this->resetValidation();
        $this->refreshAllTabData();
    }

    /**
     * Validate and save Tab 1 (Skala Nilai) rows for the active period.
     */
    public function saveGradeScales(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->gradeScalesForm->getState();

        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $service = app(CurriculumAcademicProvisionService::class);
        $periodId = $service->parsePeriodKey($this->selectedPeriodKey);

        try {
            $service->saveLevelGradeScales(
                curriculumYear: (string) $curriculumYear->year,
                educationLevelId: $this->educationLevelId,
                periodId: $periodId,
                rows: array_values((array) ($state['scales'] ?? [])),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->isEditing = false;
        $this->gradeScalesData = [];
        $this->resetValidation();
        $this->refreshAllTabData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.notifications.saved', [
                'period' => $service->getPeriodLabel($this->selectedPeriodKey),
            ]))
            ->send();
    }

    /**
     * Validate and save Tab 2 (Batas SKS) rows for the active curriculum year & education level.
     */
    public function saveCreditLimits(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->creditLimitsForm->getState();

        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $service = app(CurriculumAcademicProvisionService::class);

        try {
            $service->saveCreditLimits(
                curriculumYear: (string) $curriculumYear->year,
                educationLevelId: $this->educationLevelId,
                rows: array_values((array) ($state['limits'] ?? [])),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->isEditing = false;
        $this->creditLimitsData = [];
        $this->resetValidation();
        $this->refreshAllTabData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.notifications.saved'))
            ->send();
    }

    /**
     * Validate and save Tab 3 (Predikat Kelulusan) rows for the active curriculum year & education level.
     */
    public function saveGraduationPredicates(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->graduationPredicatesForm->getState();

        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $service = app(CurriculumAcademicProvisionService::class);

        try {
            $service->saveLevelPredicates(
                curriculumYear: (string) $curriculumYear->year,
                educationLevelId: $this->educationLevelId,
                rows: array_values((array) ($state['predicates'] ?? [])),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->isEditing = false;
        $this->graduationPredicatesData = [];
        $this->resetValidation();
        $this->refreshAllTabData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.notifications.saved'))
            ->send();
    }

    /**
     * Validate and save Tab 4 (Aturan Evaluasi) rows for the active curriculum year & education level.
     */
    public function saveEvaluationRules(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->evaluationRulesForm->getState();

        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $service = app(CurriculumAcademicProvisionService::class);

        try {
            $service->saveEvaluationRules(
                curriculumYear: (string) $curriculumYear->year,
                educationLevelId: $this->educationLevelId,
                rows: array_values((array) ($state['rules'] ?? [])),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->isEditing = false;
        $this->evaluationRulesData = [];
        $this->resetValidation();
        $this->refreshAllTabData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.notifications.saved'))
            ->send();
    }

    /**
     * Reload View Mode datasets for all 4 tabs cleanly from the database.
     */
    public function refreshAllTabData(): void
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $year = (string) $curriculumYear->year;
        $service = app(CurriculumAcademicProvisionService::class);

        $this->gradeScaleViewData = $service->buildGradeScaleViewData($year, $this->educationLevelId, $this->selectedPeriodKey);
        $this->creditLimitRows = $service->formatCreditLimitsForView($year, $this->educationLevelId);
        $this->hasExistingCreditLimits = $this->creditLimitRows !== [];
        $this->predicateRows = $service->formatLevelPredicatesForView($year, $this->educationLevelId);
        $this->hasExistingPredicates = $this->predicateRows !== [];
        $this->evaluationRuleRows = $service->formatEvaluationRulesForView($year, $this->educationLevelId);
        $this->hasExistingEvaluationRules = $this->evaluationRuleRows !== [];
    }

    /**
     * Tab 1 View Mode searchable effective-period filter selector.
     */
    public function periodFilterForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('filterData')
            ->columns(1)
            ->components([
                Select::make('period_key')
                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period'))
                    ->options(function (): array {
                        /** @var RefCurriculumYear $curriculumYear */
                        $curriculumYear = $this->record;

                        return app(CurriculumAcademicProvisionService::class)
                            ->getEffectivePeriodOptions((string) $curriculumYear->year);
                    })
                    ->default(CurriculumGradeScaleService::PERIOD_KEY_INITIAL)
                    ->selectablePlaceholder(false)
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (?string $state): void {
                        $normalized = trim((string) ($state ?? ''));
                        $this->selectedPeriodKey = $normalized !== ''
                            ? $normalized
                            : CurriculumGradeScaleService::PERIOD_KEY_INITIAL;
                        $this->refreshAllTabData();
                    }),
            ]);
    }

    /**
     * Tab 1 Edit Mode native Filament 5 Repeater form for Skala Nilai.
     */
    public function gradeScalesForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('gradeScalesData')
            ->columns(1)
            ->components([
                Section::make(__('academic.curriculum_management.study_program_curricula.grade_scales.edit_section_heading'))
                    ->schema([
                        Repeater::make('scales')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.study_program_curricula.grade_scales.actions.add_grade'))
                            ->minItems(1)
                            ->reorderableWithButtons()
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                TextInput::make('grade')
                                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade'))
                                    ->maxLength(10)
                                    ->required()
                                    ->distinct()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                TextInput::make('grade_point')
                                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade_point'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step('0.01')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                TextInput::make('min_score')
                                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.columns.min_score'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step('0.01')
                                    ->lte('max_score')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                TextInput::make('max_score')
                                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.columns.max_score'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step('0.01')
                                    ->gte('min_score')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                TextInput::make('description')
                                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.columns.description'))
                                    ->maxLength(150)
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                Checkbox::make('is_default')
                                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.columns.is_default'))
                                    ->inline(false)
                                    ->live()
                                    ->afterStateUpdated(static function (bool $state, Get $get, Set $set, Checkbox $component): void {
                                        if (! $state) {
                                            return;
                                        }

                                        $items = $get('../../scales');

                                        if (! is_array($items)) {
                                            return;
                                        }

                                        $segments = explode('.', $component->getStatePath());
                                        $currentItemKey = $segments[count($segments) - 2] ?? null;

                                        foreach (array_keys($items) as $itemKey) {
                                            if ((string) $itemKey !== (string) $currentItemKey) {
                                                $set("../../scales.{$itemKey}.is_default", false);
                                            }
                                        }
                                    })
                                    ->columnSpan(['default' => 1, 'md' => 2]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Tab 2 Edit Mode native Filament 5 Repeater form for Batas SKS.
     */
    public function creditLimitsForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('creditLimitsData')
            ->columns(1)
            ->components([
                Section::make(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.edit_section_heading'))
                    ->schema([
                        Repeater::make('limits')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.curriculum_years.academic_provisions.actions.add_row'))
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                TextInput::make('min_ips')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.min_ips'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(4)
                                    ->step('0.01')
                                    ->lte('max_ips')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('max_ips')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.max_ips'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(4)
                                    ->step('0.01')
                                    ->gte('min_ips')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('max_credits')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.max_credits'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(40)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Tab 3 Edit Mode native Filament 5 Repeater form for Predikat Kelulusan.
     */
    public function graduationPredicatesForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('graduationPredicatesData')
            ->columns(1)
            ->components([
                Section::make(__('academic.curriculum_management.study_program_curricula.graduation_predicates.edit_section_heading'))
                    ->schema([
                        Repeater::make('predicates')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.curriculum_years.academic_provisions.actions.add_row'))
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                TextInput::make('order_number')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.order_number'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required()
                                    ->distinct()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                TextInput::make('code')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.code'))
                                    ->maxLength(20)
                                    ->required()
                                    ->distinct()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                TextInput::make('name_id')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.name_id'))
                                    ->maxLength(150)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('name_en')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.name_en'))
                                    ->maxLength(150)
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('min_gpa')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.min_gpa'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(4)
                                    ->step('0.01')
                                    ->lte('max_gpa')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('max_gpa')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.max_gpa'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(4)
                                    ->step('0.01')
                                    ->gte('min_gpa')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('max_study_semesters')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.study_duration'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(30)
                                    ->suffix(__('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.semester_unit'))
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                Checkbox::make('no_retake_course')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.no_retake_course'))
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                Checkbox::make('no_leave_or_inactive')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.no_leave_or_inactive'))
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                Checkbox::make('is_new_student_only')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.is_new_student_only'))
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                Select::make('min_course_grade')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.min_course_grade'))
                                    ->options(function (): array {
                                        /** @var RefCurriculumYear $curriculumYear */
                                        $curriculumYear = $this->record;

                                        return app(CurriculumAcademicProvisionService::class)
                                            ->getLevelGradeLetters((string) $curriculumYear->year, $this->educationLevelId);
                                    })
                                    ->placeholder(__('academic.curriculum_management.study_program_curricula.graduation_predicates.placeholders.min_grade'))
                                    ->searchable()
                                    ->native(false)
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 6]),

                                Select::make('min_thesis_grade')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.min_thesis_grade'))
                                    ->options(function (): array {
                                        /** @var RefCurriculumYear $curriculumYear */
                                        $curriculumYear = $this->record;

                                        return app(CurriculumAcademicProvisionService::class)
                                            ->getLevelGradeLetters((string) $curriculumYear->year, $this->educationLevelId);
                                    })
                                    ->placeholder(__('academic.curriculum_management.study_program_curricula.graduation_predicates.placeholders.min_grade'))
                                    ->searchable()
                                    ->native(false)
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 6]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Tab 4 Edit Mode native Filament 5 Repeater form for Aturan Evaluasi.
     */
    public function evaluationRulesForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('evaluationRulesData')
            ->columns(1)
            ->components([
                Section::make(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.edit_section_heading'))
                    ->schema([
                        Repeater::make('rules')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.curriculum_years.academic_provisions.actions.add_row'))
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                Select::make('semester')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.columns.semester'))
                                    ->options(static fn (): array => CurriculumAcademicProvisionService::evaluationSemesterOptions())
                                    ->placeholder(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.placeholders.semester'))
                                    ->native(false)
                                    ->distinct()
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('min_total_credits')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.columns.min_total_credits'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(300)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('min_gpa')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.columns.min_gpa'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(4)
                                    ->step('0.01')
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),
                            ]),
                    ]),
            ]);
    }

    /**
     * 2-step Wizard modal: Salin Skala Nilai (Tab 1).
     */
    public function copyGradeScalesAction(): Action
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $targetYear = (string) $curriculumYear->year;
        $targetLevelId = $this->educationLevelId;

        return Action::make('copyGradeScales')
            ->label(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('warning')
            ->modalHeading(__('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.copy_modal.heading'))
            ->modalWidth('4xl')
            ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
            ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
            ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                ->nextAction(static fn (Action $action): Action => $action
                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')))
            ->steps([
                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_select'))
                    ->schema([
                        Callout::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.notice_heading'))
                            ->warning()
                            ->description(__('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.copy_modal.notice')),

                        SchemaView::make('filament.academic.components.level-provision-copy-target-card')
                            ->viewData(fn (): array => [
                                'year' => $targetYear,
                                'level' => $this->educationLevelLabel,
                                'period' => app(CurriculumAcademicProvisionService::class)->getPeriodLabel($this->selectedPeriodKey),
                            ]),

                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                Select::make('source_curriculum_year')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_year'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getCurriculumYearOptions())
                                    ->default($targetYear)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(static function (Set $set): void {
                                        $set('source_period_key', CurriculumGradeScaleService::PERIOD_KEY_INITIAL);
                                    })
                                    ->required(),

                                Select::make('source_education_level_id')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_level'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getEducationLevelOptions())
                                    ->default($targetLevelId)
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                Select::make('source_period_key')
                                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period'))
                                    ->options(static fn (Get $get): array => app(CurriculumAcademicProvisionService::class)
                                        ->getEffectivePeriodOptions((string) ($get('source_curriculum_year') ?: $targetYear)))
                                    ->default(CurriculumGradeScaleService::PERIOD_KEY_INITIAL)
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->required()
                                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $targetYear, $targetLevelId): void {
                                        $sameYear = trim((string) ($get('source_curriculum_year') ?? '')) === $targetYear;
                                        $sameLevel = (int) ($get('source_education_level_id') ?? 0) === $targetLevelId;
                                        $samePeriod = trim((string) ($value ?? '')) === trim($this->selectedPeriodKey);

                                        if ($sameYear && $sameLevel && $samePeriod) {
                                            $fail(__('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.validation.different_source_target'));
                                        }
                                    }),
                            ]),
                    ]),

                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_preview'))
                    ->schema([
                        SchemaView::make('filament.academic.components.level-grade-scale-copy-preview')
                            ->viewData(fn (Get $get): array => app(CurriculumAcademicProvisionService::class)->buildGradeScaleCopyPreviewData(
                                sourceYear: (string) ($get('source_curriculum_year') ?: $targetYear),
                                sourceLevelId: (int) ($get('source_education_level_id') ?: $targetLevelId),
                                sourcePeriodKey: (string) ($get('source_period_key') ?: CurriculumGradeScaleService::PERIOD_KEY_INITIAL),
                                targetYear: $targetYear,
                                targetLevelId: $targetLevelId,
                                targetPeriodKey: $this->selectedPeriodKey,
                            ))
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (array $data, CurriculumAcademicProvisionService $service) use ($targetYear, $targetLevelId): void {
                abort_unless($this->canManage(), 403);

                try {
                    $result = $service->copyLevelGradeScales(
                        sourceYear: (string) $data['source_curriculum_year'],
                        sourceLevelId: (int) $data['source_education_level_id'],
                        sourcePeriodId: $service->parsePeriodKey((string) ($data['source_period_key'] ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL)),
                        targetYear: $targetYear,
                        targetLevelId: $targetLevelId,
                        targetPeriodId: $service->parsePeriodKey($this->selectedPeriodKey),
                    );
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();

                    return;
                }

                $this->refreshAllTabData();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.notifications.copied', [
                        'count' => $result['copied'],
                    ]))
                    ->send();
            });
    }

    /**
     * 2-step Wizard modal: Salin Batas SKS (Tab 2).
     */
    public function copyCreditLimitsAction(): Action
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $targetYear = (string) $curriculumYear->year;
        $targetLevelId = $this->educationLevelId;

        return Action::make('copyCreditLimits')
            ->label(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('warning')
            ->modalHeading(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.copy_modal.heading'))
            ->modalWidth('4xl')
            ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
            ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
            ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                ->nextAction(static fn (Action $action): Action => $action
                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')))
            ->steps([
                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_select'))
                    ->schema([
                        Callout::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.notice_heading'))
                            ->warning()
                            ->description(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.copy_modal.notice')),

                        SchemaView::make('filament.academic.components.level-provision-copy-target-card')
                            ->viewData(fn (): array => [
                                'year' => $targetYear,
                                'level' => $this->educationLevelLabel,
                                'period' => null,
                            ]),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('source_curriculum_year')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_year'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getCurriculumYearOptions())
                                    ->default($targetYear)
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                Select::make('source_education_level_id')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_level'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getEducationLevelOptions())
                                    ->default($targetLevelId)
                                    ->searchable()
                                    ->native(false)
                                    ->required()
                                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $targetYear, $targetLevelId): void {
                                        $sameYear = trim((string) ($get('source_curriculum_year') ?? '')) === $targetYear;
                                        $sameLevel = (int) ($value ?? 0) === $targetLevelId;

                                        if ($sameYear && $sameLevel) {
                                            $fail(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.different_source_target'));
                                        }
                                    }),
                            ]),
                    ])
                    ->afterValidation(static function (Get $get): void {
                        $sourceYear = trim((string) ($get('source_curriculum_year') ?? ''));
                        $sourceLevelId = (int) ($get('source_education_level_id') ?? 0);

                        if (! app(CurriculumAcademicProvisionService::class)->hasCreditLimits($sourceYear, $sourceLevelId)) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.empty_source'))
                                ->send();

                            throw new Halt;
                        }
                    }),

                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_preview'))
                    ->schema([
                        SchemaView::make('filament.academic.components.level-credit-limit-copy-preview')
                            ->viewData(static fn (Get $get): array => app(CurriculumAcademicProvisionService::class)->buildCreditLimitCopyPreviewData(
                                sourceYear: (string) ($get('source_curriculum_year') ?: $targetYear),
                                sourceLevelId: (int) ($get('source_education_level_id') ?: $targetLevelId),
                                targetYear: $targetYear,
                                targetLevelId: $targetLevelId,
                            ))
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (array $data, CurriculumAcademicProvisionService $service) use ($targetYear, $targetLevelId): void {
                abort_unless($this->canManage(), 403);

                try {
                    $result = $service->copyCreditLimits(
                        sourceYear: (string) $data['source_curriculum_year'],
                        sourceLevelId: (int) $data['source_education_level_id'],
                        targetYear: $targetYear,
                        targetLevelId: $targetLevelId,
                    );
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();

                    return;
                }

                if ($result['empty_source']) {
                    Notification::make()
                        ->danger()
                        ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.empty_source'))
                        ->send();

                    return;
                }

                $this->refreshAllTabData();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.notifications.copied', [
                        'count' => $result['copied'],
                    ]))
                    ->send();
            });
    }

    /**
     * 2-step Wizard modal: Salin Predikat Kelulusan (Tab 3).
     */
    public function copyGraduationPredicatesAction(): Action
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $targetYear = (string) $curriculumYear->year;
        $targetLevelId = $this->educationLevelId;

        return Action::make('copyGraduationPredicates')
            ->label(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('warning')
            ->modalHeading(__('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.copy_modal.heading'))
            ->modalWidth('4xl')
            ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
            ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
            ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                ->nextAction(static fn (Action $action): Action => $action
                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')))
            ->steps([
                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_select'))
                    ->schema([
                        Callout::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.notice_heading'))
                            ->warning()
                            ->description(__('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.copy_modal.notice')),

                        SchemaView::make('filament.academic.components.level-provision-copy-target-card')
                            ->viewData(fn (): array => [
                                'year' => $targetYear,
                                'level' => $this->educationLevelLabel,
                                'period' => null,
                            ]),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('source_curriculum_year')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_year'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getCurriculumYearOptions())
                                    ->default($targetYear)
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                Select::make('source_education_level_id')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_level'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getEducationLevelOptions())
                                    ->default($targetLevelId)
                                    ->searchable()
                                    ->native(false)
                                    ->required()
                                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $targetYear, $targetLevelId): void {
                                        $sameYear = trim((string) ($get('source_curriculum_year') ?? '')) === $targetYear;
                                        $sameLevel = (int) ($value ?? 0) === $targetLevelId;

                                        if ($sameYear && $sameLevel) {
                                            $fail(__('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.validation.different_source_target'));
                                        }
                                    }),
                            ]),
                    ])
                    ->afterValidation(static function (Get $get): void {
                        $sourceYear = trim((string) ($get('source_curriculum_year') ?? ''));
                        $sourceLevelId = (int) ($get('source_education_level_id') ?? 0);

                        if (! app(CurriculumAcademicProvisionService::class)->hasLevelPredicates($sourceYear, $sourceLevelId)) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.validation.empty_source'))
                                ->send();

                            throw new Halt;
                        }
                    }),

                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_preview'))
                    ->schema([
                        SchemaView::make('filament.academic.components.level-graduation-predicate-copy-preview')
                            ->viewData(static fn (Get $get): array => app(CurriculumAcademicProvisionService::class)->buildGraduationPredicateCopyPreviewData(
                                sourceYear: (string) ($get('source_curriculum_year') ?: $targetYear),
                                sourceLevelId: (int) ($get('source_education_level_id') ?: $targetLevelId),
                                targetYear: $targetYear,
                                targetLevelId: $targetLevelId,
                            ))
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (array $data, CurriculumAcademicProvisionService $service) use ($targetYear, $targetLevelId): void {
                abort_unless($this->canManage(), 403);

                try {
                    $result = $service->copyLevelPredicates(
                        sourceYear: (string) $data['source_curriculum_year'],
                        sourceLevelId: (int) $data['source_education_level_id'],
                        targetYear: $targetYear,
                        targetLevelId: $targetLevelId,
                    );
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();

                    return;
                }

                if ($result['empty_source']) {
                    Notification::make()
                        ->danger()
                        ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.validation.empty_source'))
                        ->send();

                    return;
                }

                $this->refreshAllTabData();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.notifications.copied', [
                        'count' => $result['copied'],
                    ]))
                    ->send();
            });
    }

    /**
     * 2-step Wizard modal: Salin Aturan Evaluasi (Tab 4).
     */
    public function copyEvaluationRulesAction(): Action
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $targetYear = (string) $curriculumYear->year;
        $targetLevelId = $this->educationLevelId;

        return Action::make('copyEvaluationRules')
            ->label(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('warning')
            ->modalHeading(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.copy_modal.heading'))
            ->modalWidth('4xl')
            ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
            ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
            ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                ->nextAction(static fn (Action $action): Action => $action
                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')))
            ->steps([
                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_select'))
                    ->schema([
                        Callout::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.notice_heading'))
                            ->warning()
                            ->description(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.copy_modal.notice')),

                        SchemaView::make('filament.academic.components.level-provision-copy-target-card')
                            ->viewData(fn (): array => [
                                'year' => $targetYear,
                                'level' => $this->educationLevelLabel,
                                'period' => null,
                            ]),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('source_curriculum_year')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_year'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getCurriculumYearOptions())
                                    ->default($targetYear)
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                Select::make('source_education_level_id')
                                    ->label(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.source_level'))
                                    ->options(static fn (): array => app(CurriculumAcademicProvisionService::class)->getEducationLevelOptions())
                                    ->default($targetLevelId)
                                    ->searchable()
                                    ->native(false)
                                    ->required()
                                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $targetYear, $targetLevelId): void {
                                        $sameYear = trim((string) ($get('source_curriculum_year') ?? '')) === $targetYear;
                                        $sameLevel = (int) ($value ?? 0) === $targetLevelId;

                                        if ($sameYear && $sameLevel) {
                                            $fail(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.different_source_target'));
                                        }
                                    }),
                            ]),
                    ])
                    ->afterValidation(static function (Get $get): void {
                        $sourceYear = trim((string) ($get('source_curriculum_year') ?? ''));
                        $sourceLevelId = (int) ($get('source_education_level_id') ?? 0);

                        if (! app(CurriculumAcademicProvisionService::class)->hasEvaluationRules($sourceYear, $sourceLevelId)) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.empty_source'))
                                ->send();

                            throw new Halt;
                        }
                    }),

                Step::make(__('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.step_preview'))
                    ->schema([
                        SchemaView::make('filament.academic.components.level-evaluation-rule-copy-preview')
                            ->viewData(static fn (Get $get): array => app(CurriculumAcademicProvisionService::class)->buildEvaluationRuleCopyPreviewData(
                                sourceYear: (string) ($get('source_curriculum_year') ?: $targetYear),
                                sourceLevelId: (int) ($get('source_education_level_id') ?: $targetLevelId),
                                targetYear: $targetYear,
                                targetLevelId: $targetLevelId,
                            ))
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (array $data, CurriculumAcademicProvisionService $service) use ($targetYear, $targetLevelId): void {
                abort_unless($this->canManage(), 403);

                try {
                    $result = $service->copyEvaluationRules(
                        sourceYear: (string) $data['source_curriculum_year'],
                        sourceLevelId: (int) $data['source_education_level_id'],
                        targetYear: $targetYear,
                        targetLevelId: $targetLevelId,
                    );
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();

                    return;
                }

                if ($result['empty_source']) {
                    Notification::make()
                        ->danger()
                        ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.empty_source'))
                        ->send();

                    return;
                }

                $this->refreshAllTabData();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.notifications.copied', [
                        'count' => $result['copied'],
                    ]))
                    ->send();
            });
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.curriculum_years.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => CurriculumYearResource::getUrl('index')),
        ];
    }
}
