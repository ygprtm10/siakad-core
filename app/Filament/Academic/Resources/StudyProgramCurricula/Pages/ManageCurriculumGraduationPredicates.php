<?php

namespace App\Filament\Academic\Resources\StudyProgramCurricula\Pages;

use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\StudyProgramCurriculum;
use App\Services\Academic\CurriculumGradeScaleService;
use App\Services\Academic\CurriculumGraduationPredicateService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Detail Page 4: Predikat Kelulusan ({record}/predikat-kelulusan) inside
 * StudyProgramCurriculumResource left record sub-navigation.
 *
 * Provides View Mode with a 6-column read-only predicate table, Edit Mode with a native
 * Filament 5 Repeater (enforcing unique order/code, GPA range bounds, descending min_gpa,
 * and dynamic minimum grade selects from CurriculumGradeScaleService), and a 2-step Wizard
 * modal ("Salin Predikat Kelulusan") for copying predicates across study programs and years.
 *
 * @property-read Schema $form
 */
class ManageCurriculumGraduationPredicates extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = StudyProgramCurriculumResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.study-program-curricula.manage-curriculum-graduation-predicates';

    public bool $isEditing = false;

    /**
     * Live state for the Edit Mode Repeater form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $editData = [];

    /**
     * Logic-free View Mode rows hydrated from CurriculumGraduationPredicateService.
     *
     * @var list<array<string, mixed>>
     */
    public array $predicateRows = [];

    public bool $hasExistingPredicates = false;

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.graduation_predicates');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.study_program_curricula.graduation_predicates.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.graduation_predicates');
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

        $this->refreshPredicateViewData();
    }

    /**
     * Determine whether the authenticated user can edit or copy curriculum graduation predicates.
     */
    public function canManage(): bool
    {
        return StudyProgramCurriculumResource::canManageCurricula();
    }

    /**
     * Switch into Edit Mode, hydrating existing predicates or a single blank starter row (order_number = 1).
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
        $curriculum->loadMissing('studyProgram');
        $this->record = $curriculum;

        $repeaterRows = app(CurriculumGraduationPredicateService::class)->formatForEdit($curriculum);

        $this->resetValidation();
        $this->form->fill([
            'predicates' => $repeaterRows,
        ]);

        $this->isEditing = true;
    }

    /**
     * Discard unsaved edits, reload View Mode rows, and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->editData = [];
        $this->resetValidation();
        $this->refreshPredicateViewData();
    }

    /**
     * Validate and save graduation predicate rows transactionally without losing unsaved edits on error.
     */
    public function savePredicates(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->form->getState();

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        try {
            app(CurriculumGraduationPredicateService::class)->savePredicates(
                curriculum: $curriculum,
                rows: array_values((array) ($state['predicates'] ?? [])),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        } catch (ValidationException $exception) {
            $firstMessage = collect($exception->errors())->flatten()->first();

            Notification::make()
                ->danger()
                ->title(is_string($firstMessage) && $firstMessage !== '' ? $firstMessage : $exception->getMessage())
                ->send();

            return;
        }

        $curriculum->refresh();
        $curriculum->loadMissing('studyProgram');
        $this->record = $curriculum;

        $this->isEditing = false;
        $this->editData = [];
        $this->resetValidation();
        $this->refreshPredicateViewData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.study_program_curricula.graduation_predicates.notifications.saved'))
            ->send();
    }

    /**
     * Native Filament 5 Repeater form for Edit Mode.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('editData')
            ->columns(1)
            ->components([
                Callout::make(__('academic.curriculum_management.study_program_curricula.graduation_predicates.edit_notice.heading'))
                    ->info()
                    ->description(__('academic.curriculum_management.study_program_curricula.graduation_predicates.edit_notice.body')),

                Section::make(__('academic.curriculum_management.study_program_curricula.graduation_predicates.edit_section_heading'))
                    ->schema([
                        Repeater::make('predicates')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.study_program_curricula.graduation_predicates.actions.add_row'))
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
                                    ->placeholder(__('academic.curriculum_management.study_program_curricula.graduation_predicates.placeholders.name_id'))
                                    ->maxLength(150)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('name_en')
                                    ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.name_en'))
                                    ->placeholder(__('academic.curriculum_management.study_program_curricula.graduation_predicates.placeholders.name_en'))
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
                                    ->maxValue(20)
                                    ->suffix(__('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.semester_unit'))
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                Fieldset::make(__('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.additional_requirements'))
                                    ->columns(['default' => 1, 'md' => 12])
                                    ->columnSpanFull()
                                    ->schema([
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
                                            ->placeholder(__('academic.curriculum_management.study_program_curricula.graduation_predicates.placeholders.min_grade'))
                                            ->options(function (Get $get): array {
                                                /** @var StudyProgramCurriculum $curriculum */
                                                $curriculum = $this->record;
                                                $current = is_string($get('min_course_grade')) ? $get('min_course_grade') : null;

                                                return app(CurriculumGradeScaleService::class)
                                                    ->getGradeLettersForCurriculum($curriculum, $current);
                                            })
                                            ->searchable()
                                            ->native(false)
                                            ->nullable()
                                            ->columnSpan(['default' => 1, 'md' => 6]),

                                        Select::make('min_thesis_grade')
                                            ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.min_thesis_grade'))
                                            ->placeholder(__('academic.curriculum_management.study_program_curricula.graduation_predicates.placeholders.min_grade'))
                                            ->options(function (Get $get): array {
                                                /** @var StudyProgramCurriculum $curriculum */
                                                $curriculum = $this->record;
                                                $current = is_string($get('min_thesis_grade')) ? $get('min_thesis_grade') : null;

                                                return app(CurriculumGradeScaleService::class)
                                                    ->getGradeLettersForCurriculum($curriculum, $current);
                                            })
                                            ->searchable()
                                            ->native(false)
                                            ->nullable()
                                            ->columnSpan(['default' => 1, 'md' => 6]),
                                    ]),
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
     * Reload View Mode predicate rows and existing-row state directly from the database.
     */
    public function refreshPredicateViewData(): void
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $this->predicateRows = app(CurriculumGraduationPredicateService::class)->formatForView($curriculum);
        $this->hasExistingPredicates = $this->predicateRows !== [];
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
            Action::make('savePredicates')
                ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->isEditing && $this->canManage())
                ->action('savePredicates'),

            Action::make('cancelEditing')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),

            Action::make('backToList')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (): bool => ! $this->isEditing)
                ->url(static fn (): string => StudyProgramCurriculumResource::getUrl('index')),

            Action::make('editPredicates')
                ->label(fn (): string => $this->hasExistingPredicates
                    ? __('academic.curriculum_management.study_program_curricula.graduation_predicates.actions.edit')
                    : __('academic.curriculum_management.study_program_curricula.graduation_predicates.actions.add'))
                ->icon(fn (): BackedEnum => $this->hasExistingPredicates
                    ? Heroicon::OutlinedPencilSquare
                    : Heroicon::OutlinedPlus)
                ->color(fn (): string => $this->hasExistingPredicates ? 'warning' : 'success')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->action('startEditing'),

            Action::make('copyPredicates')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->modalHeading(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.heading'))
                ->modalWidth('4xl')
                ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                    ->nextAction(static fn (Action $action): Action => $action
                        ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.preview_button'))
                        ->icon(Heroicon::OutlinedEye)
                        ->color('info')))
                ->steps([
                    Step::make(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.step_select'))
                        ->schema([
                            Callout::make(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.notice_heading'))
                                ->warning()
                                ->description(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.notice')),

                            Grid::make(['default' => 1, 'md' => 11])
                                ->schema([
                                    Select::make('source_study_program_id')
                                        ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.source_study_program'))
                                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getStudyProgramOptions())
                                        ->default(static fn (): int => (int) $curriculum->study_program_id)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_study_program_id')
                                        ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.target_study_program'))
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
                                        ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.source_curriculum_year'))
                                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                                        ->default(static fn (): string => (string) $curriculum->curriculum_year)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_curriculum_year')
                                        ->label(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.target_curriculum_year'))
                                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                                        ->default(static fn (): string => (string) $curriculum->curriculum_year)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                            $sameProgram = (int) ($get('source_study_program_id') ?? 0) === (int) ($get('target_study_program_id') ?? 0);
                                            $sameYear = trim((string) ($get('source_curriculum_year') ?? '')) === trim((string) ($value ?? ''));

                                            if ($sameProgram && $sameYear) {
                                                $fail(__('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.different_source_target'));
                                            }
                                        })
                                        ->columnSpan(['default' => 1, 'md' => 5]),
                                ]),
                        ])
                        ->afterValidation(static function (Get $get): void {
                            $sourceProgramId = (int) ($get('source_study_program_id') ?? 0);
                            $sourceYear = trim((string) ($get('source_curriculum_year') ?? ''));

                            if (! app(CurriculumGraduationPredicateService::class)->hasPredicatesForTuple($sourceProgramId, $sourceYear)) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.empty_source'))
                                    ->send();

                                throw new Halt;
                            }
                        }),

                    Step::make(__('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.step_preview'))
                        ->schema([
                            SchemaView::make('filament.academic.components.curriculum-graduation-predicate-copy-preview')
                                ->viewData(static fn (Get $get): array => app(CurriculumGraduationPredicateService::class)->buildCopyPreviewData(
                                    sourceStudyProgramId: (int) ($get('source_study_program_id') ?? $curriculum->study_program_id),
                                    sourceYear: (string) ($get('source_curriculum_year') ?? $curriculum->curriculum_year),
                                    targetStudyProgramId: (int) ($get('target_study_program_id') ?? $curriculum->study_program_id),
                                    targetYear: (string) ($get('target_curriculum_year') ?? $curriculum->curriculum_year),
                                ))
                                ->columnSpanFull(),
                        ]),
                ])
                ->action(function (array $data, CurriculumGraduationPredicateService $service): void {
                    abort_unless($this->canManage(), 403);

                    try {
                        $result = $service->copyPredicates(
                            sourceStudyProgramId: (int) $data['source_study_program_id'],
                            sourceYear: (string) $data['source_curriculum_year'],
                            targetStudyProgramId: (int) $data['target_study_program_id'],
                            targetYear: (string) $data['target_curriculum_year'],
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
                            ->title(__('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.empty_source'))
                            ->send();

                        return;
                    }

                    if (
                        $this->record instanceof StudyProgramCurriculum
                        && (int) ($result['target_curriculum_id'] ?? 0) === (int) $this->record->getKey()
                    ) {
                        $this->record->refresh();
                        $this->record->loadMissing('studyProgram');
                        $this->refreshPredicateViewData();
                    }

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.study_program_curricula.graduation_predicates.notifications.copied', [
                            'count' => $result['copied'],
                        ]))
                        ->send();
                }),
        ];
    }
}
