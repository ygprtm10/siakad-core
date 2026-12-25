<?php

namespace App\Filament\Academic\Resources\StudyProgramCurricula\Pages;

use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\Course;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\StudyProgramCurriculumCoursePrerequisite;
use App\Services\Academic\CurriculumGradeScaleService;
use App\Services\Academic\StudyProgramCurriculumService;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated View/Edit detail page for a mapped StudyProgramCurriculumCourse
 * (SEVIMA data_mkkurikulum/detail) under StudyProgramCurriculumResource.
 *
 * Hidden from the left sub-navigation menu itself while keeping Mata Kuliah Kurikulum
 * highlighted as active in the parent StudyProgramCurriculum sub-navigation.
 *
 * @property-read Schema $detailForm
 */
class ViewCurriculumCourse extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudyProgramCurriculumResource::class;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.academic.pages.study-program-curricula.view-curriculum-course';

    public StudyProgramCurriculumCourse $curriculumCourse;

    public bool $isEditing = false;

    /**
     * Live form state for Edit Mode (core attributes, prerequisites Repeater, concentrations Repeater).
     *
     * @var array<string, mixed>|null
     */
    public ?array $detailData = [];

    public function getTitle(): string|Htmlable
    {
        return $this->isEditing
            ? __('academic.curriculum_management.study_program_curricula.course_detail.titles.edit')
            : __('academic.curriculum_management.study_program_curricula.course_detail.titles.view');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.study_program_curricula.course_detail.breadcrumb');
    }

    /**
     * Build breadcrumbs linking cleanly back to Kurikulum Prodi and Mata Kuliah Kurikulum.
     *
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return [
            StudyProgramCurriculumResource::getUrl('index') => StudyProgramCurriculumResource::getPluralModelLabel(),
            StudyProgramCurriculumResource::getUrl('courses', ['record' => $curriculum]) => __('academic.curriculum_management.study_program_curricula.sub_navigation.curriculum_courses'),
            $this->getBreadcrumb(),
        ];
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

    /**
     * Resolve parent StudyProgramCurriculum and strictly scoped StudyProgramCurriculumCourse (404 guard).
     */
    public function mount(
        int|string $record,
        StudyProgramCurriculumCourse|int|string $curriculumCourse,
    ): void {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $curriculum->loadMissing('studyProgram');

        $curriculumCourseId = $curriculumCourse instanceof StudyProgramCurriculumCourse
            ? (int) $curriculumCourse->getKey()
            : (int) $curriculumCourse;

        $this->curriculumCourse = StudyProgramCurriculumCourse::query()
            ->with(['course', 'concentration', 'concentrations', 'prerequisiteItems.prerequisiteCourse'])
            ->where('study_program_curriculum_id', (int) $curriculum->getKey())
            ->whereKey($curriculumCourseId)
            ->firstOrFail();

        $this->hydrateEditForm();
    }

    /**
     * Determine whether the authenticated user can edit, toggle status, or delete curriculum courses.
     */
    public function canManage(): bool
    {
        return StudyProgramCurriculumResource::canManageCurricula();
    }

    /**
     * Switch into Edit Mode with hydrated form state.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        $this->hydrateEditForm();
        $this->isEditing = true;
    }

    /**
     * Cancel Edit Mode, discard unsaved state, and reload fresh data.
     */
    public function cancelEditing(): void
    {
        $this->curriculumCourse->refresh();
        $this->hydrateEditForm();
        $this->isEditing = false;
    }

    /**
     * Validate and save attributes, Prasyarat Mata Kuliah, and Konsentrasi Mata Kuliah transactionally.
     */
    public function saveDetail(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->detailForm->getState();

        $concentrationIds = array_values(array_filter(
            array_map(
                static fn (mixed $row): int => is_array($row) ? (int) ($row['concentration_id'] ?? 0) : 0,
                (array) ($state['concentration_items'] ?? []),
            ),
            static fn (int $id): bool => $id > 0,
        ));

        $this->curriculumCourse = app(StudyProgramCurriculumService::class)->saveCurriculumCourseDetail(
            item: $this->curriculumCourse,
            attributes: [
                'semester' => $state['semester'] ?? $this->curriculumCourse->semester,
                'min_grade' => $state['min_grade'] ?? $this->curriculumCourse->min_grade,
                'is_mandatory' => $state['is_mandatory'] ?? 1,
                'is_package' => $state['is_package'] ?? 0,
                'topic' => $state['topic'] ?? null,
                'basic_competency' => $state['basic_competency'] ?? null,
                'min_credits' => $state['min_credits'] ?? null,
            ],
            prerequisiteRows: array_values((array) ($state['prerequisite_items'] ?? [])),
            concentrationIds: $concentrationIds,
        );

        $this->curriculumCourse->load([
            'course',
            'concentration',
            'concentrations',
            'prerequisiteItems.prerequisiteCourse',
        ]);

        $this->hydrateEditForm();
        $this->isEditing = false;

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.study_program_curricula.notifications.course_updated'))
            ->send();
    }

    /**
     * Native Filament 5 Edit Mode form Schema: 2-column attributes, Prasyarat Repeater, and Konsentrasi Repeater.
     */
    public function detailForm(Schema $schema): Schema
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $service = app(StudyProgramCurriculumService::class);
        $gradeScaleService = app(CurriculumGradeScaleService::class);
        $prerequisiteOptions = $service->getPrerequisiteOptions($curriculum, $this->curriculumCourse);
        $concentrationOptions = $service->getConcentrationOptions($curriculum);
        $gradeOptions = $gradeScaleService->getGradeLettersForCurriculum(
            $curriculum,
            filled($this->curriculumCourse->min_grade) ? (string) $this->curriculumCourse->min_grade : null,
        );

        return $schema
            ->statePath('detailData')
            ->columns(1)
            ->components([
                Section::make(__('academic.curriculum_management.study_program_curricula.course_detail.sections.attributes'))
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('semester')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.semester'))
                                    ->options(StudyProgramCurriculumCourse::semesterSelectOptions())
                                    ->native(false)
                                    ->required(),
                                Select::make('min_grade')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.min_grade'))
                                    ->options($gradeOptions)
                                    ->native(false)
                                    ->required(),
                                Radio::make('is_mandatory')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.status'))
                                    ->options([
                                        1 => __('academic.curriculum_management.study_program_curricula.status.mandatory'),
                                        0 => __('academic.curriculum_management.study_program_curricula.status.elective'),
                                    ])
                                    ->inline()
                                    ->inlineLabel(false)
                                    ->required(),
                                Radio::make('is_package')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.is_package'))
                                    ->options([
                                        1 => __('academic.curriculum_management.study_program_curricula.boolean.yes'),
                                        0 => __('academic.curriculum_management.study_program_curricula.boolean.no'),
                                    ])
                                    ->inline()
                                    ->inlineLabel(false)
                                    ->required(),
                            ]),

                        Group::make()
                            ->schema([
                                Textarea::make('topic')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.topic'))
                                    ->rows(2)
                                    ->nullable(),
                                Textarea::make('basic_competency')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.basic_competency'))
                                    ->rows(2)
                                    ->nullable(),
                                TextInput::make('min_credits')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.min_credits'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->nullable(),
                            ]),
                    ]),

                Section::make(__('academic.curriculum_management.study_program_curricula.course_detail.sections.prerequisites'))
                    ->schema([
                        Repeater::make('prerequisite_items')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.study_program_curricula.course_detail.actions.add_prerequisite'))
                            ->defaultItems(0)
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                Select::make('prerequisite_course_id')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.prerequisite_course'))
                                    ->options($prerequisiteOptions)
                                    ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.select_prerequisites'))
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 6]),
                                Select::make('requirement_type')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.requirement_type'))
                                    ->options(StudyProgramCurriculumCoursePrerequisite::requirementTypeOptions())
                                    ->default(StudyProgramCurriculumCoursePrerequisite::TYPE_PASSED)
                                    ->native(false)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 3]),
                                Select::make('min_grade')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.prerequisite_min_grade'))
                                    ->options($gradeOptions)
                                    ->placeholder('-')
                                    ->native(false)
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 3]),
                            ]),
                    ]),

                Section::make(__('academic.curriculum_management.study_program_curricula.course_detail.sections.concentrations'))
                    ->schema([
                        Repeater::make('concentration_items')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.study_program_curricula.course_detail.actions.add_concentration'))
                            ->defaultItems(0)
                            ->columns(1)
                            ->schema([
                                Select::make('concentration_id')
                                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.fields.concentration'))
                                    ->options($concentrationOptions)
                                    ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.select_concentration'))
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Prepare logic-free Top Summary Strip payload for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return app(StudyProgramCurriculumService::class)->buildCourseDetailSummaryStripData(
            $curriculum,
            $this->curriculumCourse,
        );
    }

    /**
     * Prepare logic-free View Mode attributes, prerequisites, and concentrations data for Blade.
     *
     * @return array<string, mixed>
     */
    public function getDetailViewData(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return app(StudyProgramCurriculumService::class)->buildCourseDetailViewData(
            $curriculum,
            $this->curriculumCourse,
        );
    }

    /**
     * Header actions dynamically switching between View Mode and Edit Mode.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        if ($this->isEditing) {
            return [
                Action::make('saveDetail')
                    ->label(__('academic.curriculum_management.study_program_curricula.course_detail.actions.save_data'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->action('saveDetail'),

                Action::make('cancelEditing')
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('warning')
                    ->action('cancelEditing'),
            ];
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $courseLabel = $this->curriculumCourse->course instanceof Course
            ? sprintf('%s - %s', $this->curriculumCourse->course->code, $this->curriculumCourse->course->name)
            : '-';

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudyProgramCurriculumResource::getUrl('courses', ['record' => $curriculum])),

            Action::make('editDetail')
                ->label(__('academic.curriculum_management.study_program_curricula.course_detail.actions.edit_data'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage())
                ->action('startEditing'),

            Action::make('deactivateItem')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.deactivate_confirm'))
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->visible(fn (): bool => $this->canManage() && (bool) $this->curriculumCourse->is_active)
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedXCircle)
                ->modalHeading(__('academic.curriculum_management.study_program_curricula.course_detail.modals.deactivate.heading'))
                ->modalDescription(__('academic.curriculum_management.study_program_curricula.course_detail.modals.deactivate.description', [
                    'course' => $courseLabel,
                ]))
                ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.course_detail.modals.deactivate.confirm'))
                ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                ->action(function (StudyProgramCurriculumService $service): void {
                    abort_unless($this->canManage(), 403);

                    $this->curriculumCourse = $service->setCourseActiveStatus($this->curriculumCourse, false);

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.study_program_curricula.notifications.deactivated', [
                            'count' => 1,
                        ]))
                        ->send();
                }),

            Action::make('reactivateItem')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.reactivate'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && ! (bool) $this->curriculumCourse->is_active)
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedCheckCircle)
                ->modalHeading(__('academic.curriculum_management.study_program_curricula.course_detail.modals.reactivate.heading'))
                ->modalDescription(__('academic.curriculum_management.study_program_curricula.course_detail.modals.reactivate.description', [
                    'course' => $courseLabel,
                ]))
                ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.course_detail.modals.reactivate.confirm'))
                ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                ->action(function (StudyProgramCurriculumService $service) use ($courseLabel): void {
                    abort_unless($this->canManage(), 403);

                    $this->curriculumCourse = $service->setCourseActiveStatus($this->curriculumCourse, true);

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.study_program_curricula.notifications.reactivated', [
                            'course' => $courseLabel,
                        ]))
                        ->send();
                }),

            Action::make('deleteItem')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('academic.curriculum_management.study_program_curricula.modals.delete_course.heading'))
                ->modalDescription(__('academic.curriculum_management.study_program_curricula.modals.delete_course.description', [
                    'course' => $courseLabel,
                ]))
                ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.modals.delete_course.confirm'))
                ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.modals.delete_course.cancel'))
                ->action(function (StudyProgramCurriculumService $service) use ($curriculum): void {
                    abort_unless($this->canManage(), 403);

                    $service->deleteCurriculumCourse($this->curriculumCourse);

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.study_program_curricula.notifications.course_deleted'))
                        ->send();

                    $this->redirect(
                        StudyProgramCurriculumResource::getUrl('courses', ['record' => $curriculum]),
                    );
                }),
        ];
    }

    /**
     * Fill Edit Mode form state from the current StudyProgramCurriculumCourse record.
     */
    private function hydrateEditForm(): void
    {
        $this->detailForm->fill(
            app(StudyProgramCurriculumService::class)->buildCourseDetailFormState($this->curriculumCourse),
        );
    }
}
