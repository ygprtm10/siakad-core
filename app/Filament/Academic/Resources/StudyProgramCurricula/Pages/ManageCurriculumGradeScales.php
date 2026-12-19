<?php

namespace App\Filament\Academic\Resources\StudyProgramCurricula\Pages;

use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\StudyProgramCurriculum;
use App\Services\Academic\CurriculumGradeScaleService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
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
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Detail Page 2: Skala Nilai ({record}/skala-nilai) inside StudyProgramCurriculumResource
 * left record sub-navigation.
 *
 * Provides View Mode with effective-period filtering ("Periode Awal Kurikulum" + academic
 * periods >= curriculum_year), fallback/inheritance info banners, Edit Mode with a native
 * Filament 5 Repeater (enforcing at most one default grade), and a 2-step Wizard modal
 * ("Salin Skala Nilai") for copying scales across study programs, curriculum years, and periods.
 *
 * TODO (Deferred):
 * - Sibling record sub-navigation pages: Ekivalensi Mata Kuliah, Predikat Kelulusan.
 *
 * @property-read Schema $periodFilterForm
 * @property-read Schema $editScalesForm
 */
class ManageCurriculumGradeScales extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudyProgramCurriculumResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected string $view = 'filament.academic.pages.study-program-curricula.manage-curriculum-grade-scales';

    public string $selectedPeriodKey = CurriculumGradeScaleService::PERIOD_KEY_INITIAL;

    public bool $isEditing = false;

    /**
     * Live state for the View Mode effective-period selector.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [
        'period_key' => CurriculumGradeScaleService::PERIOD_KEY_INITIAL,
    ];

    /**
     * Live state for Edit Mode Repeater rows.
     *
     * @var array<string, mixed>|null
     */
    public ?array $editData = [];

    /**
     * Refreshed View Mode scale payload hydrated explicitly after mount, period change, save, or copy.
     *
     * @var array<string, mixed>
     */
    public array $scaleViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.grade_scales');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.study_program_curricula.grade_scales.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.grade_scales');
    }

    /**
     * Authorize access using the parent StudyProgramCurriculumResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof StudyProgramCurriculum) {
            return false;
        }

        return StudyProgramCurriculumResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if ($this->record instanceof StudyProgramCurriculum) {
            $this->record->loadMissing('studyProgram');
        }

        $this->selectedPeriodKey = CurriculumGradeScaleService::PERIOD_KEY_INITIAL;
        $this->periodFilterForm->fill([
            'period_key' => $this->selectedPeriodKey,
        ]);
        $this->refreshScaleViewData();
    }

    /**
     * Determine whether the authenticated user can edit or copy curriculum grade scales.
     */
    public function canManage(): bool
    {
        return StudyProgramCurriculumResource::canManageCurricula();
    }

    /**
     * Switch into Edit Mode by hydrating the Repeater from the currently resolved scales.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->isEditing) {
            return;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $curriculum->refresh();
        $service = app(CurriculumGradeScaleService::class);
        $periodId = $service->parsePeriodKey($this->selectedPeriodKey);
        $resolved = $service->resolveScales($curriculum, $periodId);

        $repeaterRows = array_values(array_map(
            static fn (array $item): array => [
                'grade' => (string) $item['grade'],
                'grade_point' => number_format((float) $item['grade_point'], 2, '.', ''),
                'min_score' => number_format((float) $item['min_score'], 2, '.', ''),
                'max_score' => number_format((float) $item['max_score'], 2, '.', ''),
                'description' => $item['description'],
                'is_default' => (bool) $item['is_default'],
            ],
            $resolved['items'],
        ));

        $this->resetValidation();
        $this->editScalesForm->fill([
            'scales' => $repeaterRows,
        ]);

        $this->isEditing = true;
    }

    /**
     * Discard unsaved edits and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->editData = [];
        $this->resetValidation();
        $this->refreshScaleViewData();
    }

    /**
     * Validate and save the edited grade scale rows for the currently selected period.
     */
    public function saveScales(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->editScalesForm->getState();

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $service = app(CurriculumGradeScaleService::class);
        $periodId = $service->parsePeriodKey($this->selectedPeriodKey);

        try {
            $service->saveScales(
                curriculum: $curriculum,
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

        $curriculum->refresh();
        $curriculum->loadMissing('studyProgram');
        $this->record = $curriculum;

        $this->isEditing = false;
        $this->editData = [];
        $this->resetValidation();
        $this->refreshScaleViewData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.study_program_curricula.grade_scales.notifications.saved', [
                'period' => $service->getPeriodLabel($this->selectedPeriodKey),
            ]))
            ->send();
    }

    /**
     * Native Filament 5 searchable effective-period filter bar for View Mode.
     */
    public function periodFilterForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('filterData')
            ->columns(['default' => 1, 'md' => 12])
            ->components([
                Select::make('period_key')
                    ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period'))
                    ->options(function (): array {
                        /** @var StudyProgramCurriculum $curriculum */
                        $curriculum = $this->record;

                        return app(CurriculumGradeScaleService::class)
                            ->getEffectivePeriodOptions((string) $curriculum->curriculum_year);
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
                        $this->refreshScaleViewData();
                    })
                    ->columnSpan(['default' => 1, 'md' => 5]),
            ]);
    }

    /**
     * Native Filament 5 Repeater form for Edit Mode with single-default-grade toggle enforcement.
     */
    public function editScalesForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('editData')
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
     * Prepare logic-free Curriculum Summary Strip payload for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return app(StudyProgramCurriculumService::class)->buildSummaryStripData($curriculum);
    }

    /**
     * Reload resolved View Mode scale data directly from the database.
     */
    public function refreshScaleViewData(): void
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $this->scaleViewData = app(CurriculumGradeScaleService::class)->buildViewData(
            curriculum: $curriculum,
            periodKey: $this->selectedPeriodKey,
        );
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic ->visible() closures accurately after live mode transitions.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return [
            Action::make('saveScales')
                ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->isEditing && $this->canManage())
                ->action('saveScales'),

            Action::make('cancelEditing')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),

            Action::make('backToList')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->visible(fn (): bool => ! $this->isEditing)
                ->url(static fn (): string => StudyProgramCurriculumResource::getUrl('index')),

            Action::make('editScales')
                ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->action('startEditing'),

            Action::make('copyScales')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->modalHeading(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.heading'))
                ->modalWidth('4xl')
                ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                    ->nextAction(static fn (Action $action): Action => $action
                        ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.preview_button'))
                        ->icon(Heroicon::OutlinedEye)
                        ->color('info')))
                ->steps([
                    Step::make(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.step_select'))
                        ->schema([
                            Callout::make(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.notice_heading'))
                                ->warning()
                                ->description(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.notice')),

                            Grid::make(['default' => 1, 'md' => 11])
                                ->schema([
                                    Select::make('source_study_program_id')
                                        ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.source_study_program'))
                                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getStudyProgramOptions())
                                        ->default(static fn (): int => (int) $curriculum->study_program_id)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_study_program_id')
                                        ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.target_study_program'))
                                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getStudyProgramOptions())
                                        ->default(static fn (): int => (int) $curriculum->study_program_id)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),
                                ]),

                            Grid::make(['default' => 1, 'md' => 11])
                                ->schema([
                                    Select::make('source_curriculum_year')
                                        ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.source_curriculum_year'))
                                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                                        ->default(static fn (): string => (string) $curriculum->curriculum_year)
                                        ->searchable()
                                        ->native(false)
                                        ->live()
                                        ->afterStateUpdated(static function (?string $state, Get $get, Set $set): void {
                                            $options = app(CurriculumGradeScaleService::class)
                                                ->getEffectivePeriodOptions((string) ($state ?? ''));
                                            $current = (string) ($get('source_period_key') ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL);

                                            if (! array_key_exists($current, $options)) {
                                                $set('source_period_key', CurriculumGradeScaleService::PERIOD_KEY_INITIAL);
                                            }
                                        })
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_curriculum_year')
                                        ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.target_curriculum_year'))
                                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                                        ->default(static fn (): string => (string) $curriculum->curriculum_year)
                                        ->searchable()
                                        ->native(false)
                                        ->live()
                                        ->afterStateUpdated(static function (?string $state, Get $get, Set $set): void {
                                            $options = app(CurriculumGradeScaleService::class)
                                                ->getEffectivePeriodOptions((string) ($state ?? ''));
                                            $current = (string) ($get('target_period_key') ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL);

                                            if (! array_key_exists($current, $options)) {
                                                $set('target_period_key', CurriculumGradeScaleService::PERIOD_KEY_INITIAL);
                                            }
                                        })
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),
                                ]),

                            Grid::make(['default' => 1, 'md' => 11])
                                ->schema([
                                    Select::make('source_period_key')
                                        ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.source_effective_period'))
                                        ->options(static fn (Get $get): array => app(CurriculumGradeScaleService::class)
                                            ->getEffectivePeriodOptions((string) ($get('source_curriculum_year') ?? $curriculum->curriculum_year)))
                                        ->default(fn (): string => $this->selectedPeriodKey)
                                        ->selectablePlaceholder(false)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_period_key')
                                        ->label(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.target_effective_period'))
                                        ->options(static fn (Get $get): array => app(CurriculumGradeScaleService::class)
                                            ->getEffectivePeriodOptions((string) ($get('target_curriculum_year') ?? $curriculum->curriculum_year)))
                                        ->default(fn (): string => $this->selectedPeriodKey)
                                        ->selectablePlaceholder(false)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                            $sameProgram = (int) ($get('source_study_program_id') ?? 0) === (int) ($get('target_study_program_id') ?? 0);
                                            $sameYear = trim((string) ($get('source_curriculum_year') ?? '')) === trim((string) ($get('target_curriculum_year') ?? ''));
                                            $samePeriod = (string) ($get('source_period_key') ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL)
                                                === (string) ($value ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL);

                                            if ($sameProgram && $sameYear && $samePeriod) {
                                                $fail(__('academic.curriculum_management.study_program_curricula.grade_scales.validation.different_source_target'));
                                            }
                                        })
                                        ->columnSpan(['default' => 1, 'md' => 5]),
                                ]),
                        ]),

                    Step::make(__('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.step_preview'))
                        ->schema([
                            SchemaView::make('filament.academic.components.curriculum-grade-scale-copy-preview')
                                ->viewData(static fn (Get $get): array => app(CurriculumGradeScaleService::class)->buildCopyPreviewData(
                                    sourceStudyProgramId: (int) ($get('source_study_program_id') ?? $curriculum->study_program_id),
                                    sourceYear: (string) ($get('source_curriculum_year') ?? $curriculum->curriculum_year),
                                    sourcePeriodKey: (string) ($get('source_period_key') ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL),
                                    targetStudyProgramId: (int) ($get('target_study_program_id') ?? $curriculum->study_program_id),
                                    targetYear: (string) ($get('target_curriculum_year') ?? $curriculum->curriculum_year),
                                    targetPeriodKey: (string) ($get('target_period_key') ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL),
                                ))
                                ->columnSpanFull(),
                        ]),
                ])
                ->action(function (array $data, CurriculumGradeScaleService $service): void {
                    abort_unless($this->canManage(), 403);

                    $sourcePeriodId = $service->parsePeriodKey((string) ($data['source_period_key'] ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL));
                    $targetPeriodId = $service->parsePeriodKey((string) ($data['target_period_key'] ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL));

                    try {
                        $result = $service->copyScales(
                            sourceStudyProgramId: (int) $data['source_study_program_id'],
                            sourceYear: (string) $data['source_curriculum_year'],
                            sourcePeriodId: $sourcePeriodId,
                            targetStudyProgramId: (int) $data['target_study_program_id'],
                            targetYear: (string) $data['target_curriculum_year'],
                            targetPeriodId: $targetPeriodId,
                        );
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->warning()
                            ->title($exception->getMessage())
                            ->send();

                        return;
                    }

                    if ($this->record instanceof StudyProgramCurriculum) {
                        $this->record->refresh();
                        $this->record->loadMissing('studyProgram');
                    }

                    $this->refreshScaleViewData();

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.study_program_curricula.grade_scales.notifications.copied', [
                            'count' => $result['copied'],
                            'period' => $service->getPeriodLabel((string) ($data['target_period_key'] ?? CurriculumGradeScaleService::PERIOD_KEY_INITIAL)),
                        ]))
                        ->send();
                }),
        ];
    }
}
