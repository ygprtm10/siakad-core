<?php

namespace App\Filament\Academic\Resources\StudyProgramCurricula\Pages;

use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\Course;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Services\Academic\CurriculumGradeScaleService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Detail Page 1: Mata Kuliah Kurikulum ({record}/mata-kuliah-kurikulum) inside
 * StudyProgramCurriculumResource left record sub-navigation.
 *
 * Provides the summary strip, inline quick-add bar, Aktif / Nonaktif tabs with live counts,
 * Semester 1-8 grouped tables, direct links to ViewCurriculumCourse, row Delete modal,
 * Aksi > Salin Data modal, Aksi > Nonaktifkan MK bulk deactivation workflow, and Cetak dropdown.
 *
 * TODO (Deferred):
 * - Sibling record sub-navigation page: Predikat Kelulusan.
 *
 * @property-read Schema $quickAddForm
 */
class ManageCurriculumCourses extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudyProgramCurriculumResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.study-program-curricula.manage-curriculum-courses';

    public string $activeTab = 'active';

    public bool $isDeactivating = false;

    /**
     * Selected StudyProgramCurriculumCourse IDs checked during bulk deactivation mode.
     *
     * @var list<int|string>
     */
    public array $selectedDeactivateIds = [];

    /**
     * Live form state for the inline quick-add bar.
     *
     * @var array<string, mixed>|null
     */
    public ?array $quickAddData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.curriculum_courses');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.study_program_curricula.detail.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.curriculum_courses');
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

        $this->resetQuickAddForm();
    }

    /**
     * Determine whether the authenticated user can add, edit, copy, deactivate, or delete curriculum courses.
     */
    public function canManage(): bool
    {
        return StudyProgramCurriculumResource::canManageCurricula();
    }

    /**
     * Switch between the Aktif and Nonaktif tabs.
     */
    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, ['active', 'inactive'], true)) {
            return;
        }

        $this->activeTab = $tab;
    }

    /**
     * Enter bulk deactivation mode on the Aktif tab.
     */
    public function startDeactivationMode(): void
    {
        abort_unless($this->canManage(), 403);

        $this->isDeactivating = true;
        $this->activeTab = 'active';
        $this->selectedDeactivateIds = [];
    }

    /**
     * Exit bulk deactivation mode and discard checked selections.
     */
    public function cancelDeactivationMode(): void
    {
        $this->isDeactivating = false;
        $this->selectedDeactivateIds = [];
    }

    /**
     * Toggle selection of all active courses within a single semester during deactivation mode.
     */
    public function toggleSemesterSelection(int $semester): void
    {
        if (! $this->isDeactivating) {
            return;
        }

        $semesterIds = $this->resolveActiveSemesterCourseIds($semester);

        if ($semesterIds === []) {
            return;
        }

        $current = array_map('intval', $this->selectedDeactivateIds);
        $allSelected = count(array_intersect($semesterIds, $current)) === count($semesterIds);

        if ($allSelected) {
            $updated = array_values(array_diff($current, $semesterIds));
        } else {
            $updated = array_values(array_unique(array_merge($current, $semesterIds)));
        }

        $this->selectedDeactivateIds = array_map('strval', $updated);
    }

    /**
     * Determine whether every active course in the given semester is currently checked.
     */
    public function isSemesterFullySelected(int $semester): bool
    {
        $semesterIds = $this->resolveActiveSemesterCourseIds($semester);

        if ($semesterIds === []) {
            return false;
        }

        $current = array_map('intval', $this->selectedDeactivateIds);

        return count(array_intersect($semesterIds, $current)) === count($semesterIds);
    }

    /**
     * Execute bulk deactivation for checked courses and return to normal mode.
     */
    public function confirmDeactivation(): void
    {
        abort_unless($this->canManage(), 403);

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $this->selectedDeactivateIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            Notification::make()
                ->warning()
                ->title(__('academic.curriculum_management.study_program_curricula.notifications.deactivate_select_required'))
                ->send();

            return;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $count = app(StudyProgramCurriculumService::class)->deactivateCourses($curriculum, $ids);

        $this->isDeactivating = false;
        $this->selectedDeactivateIds = [];

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.study_program_curricula.notifications.deactivated', [
                'count' => $count,
            ]))
            ->send();
    }

    /**
     * Reactivate a deactivated curriculum course from the Nonaktif tab.
     */
    public function reactivateCourse(int $itemId): void
    {
        abort_unless($this->canManage(), 403);

        $item = $this->findScopedItem($itemId);

        if (! $item instanceof StudyProgramCurriculumCourse) {
            return;
        }

        app(StudyProgramCurriculumService::class)->reactivateCourse($item);

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.study_program_curricula.notifications.reactivated', [
                'course' => $item->course?->name ?: $item->course?->code ?: '-',
            ]))
            ->send();
    }

    /**
     * Submit the inline quick-add form to attach a course to this curriculum.
     */
    public function quickAddCourse(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->quickAddForm->getState();

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        try {
            $created = app(StudyProgramCurriculumService::class)->addCourseToCurriculum($curriculum, [
                'course_id' => $state['course_id'],
                'semester' => $state['semester'] ?? 1,
                'min_grade' => $state['min_grade'] ?? 'D',
                'is_mandatory' => $state['is_mandatory'] ?? 1,
                'is_package' => $state['is_package'] ?? 0,
            ]);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->warning()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $created->loadMissing('course');
        $this->resetQuickAddForm();
        $this->activeTab = 'active';

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.study_program_curricula.notifications.course_added', [
                'course' => $created->course?->name ?: $created->course?->code ?: '-',
            ]))
            ->send();
    }

    /**
     * Native Filament 5 inline quick-add Schema arranged in a compact horizontal grid.
     */
    public function quickAddForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('quickAddData')
            ->columns(['default' => 1, 'md' => 12])
            ->components([
                Select::make('course_id')
                    ->label(__('academic.curriculum_management.study_program_curricula.quick_add.course'))
                    ->options(function (): array {
                        /** @var StudyProgramCurriculum $curriculum */
                        $curriculum = $this->record;

                        return app(StudyProgramCurriculumService::class)->getAvailableCourseOptions($curriculum);
                    })
                    ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.select_course'))
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->columnSpan(['default' => 1, 'md' => 4]),
                Select::make('semester')
                    ->label(__('academic.curriculum_management.study_program_curricula.quick_add.semester'))
                    ->options(StudyProgramCurriculumCourse::semesterSelectOptions())
                    ->default(1)
                    ->native(false)
                    ->required()
                    ->columnSpan(['default' => 1, 'md' => 2]),
                Select::make('min_grade')
                    ->label(__('academic.curriculum_management.study_program_curricula.quick_add.min_grade'))
                    ->options(function (): array {
                        /** @var StudyProgramCurriculum $curriculum */
                        $curriculum = $this->record;

                        return app(CurriculumGradeScaleService::class)->getGradeLettersForCurriculum($curriculum, 'D');
                    })
                    ->default('D')
                    ->native(false)
                    ->required()
                    ->columnSpan(['default' => 1, 'md' => 2]),
                Radio::make('is_mandatory')
                    ->label(__('academic.curriculum_management.study_program_curricula.quick_add.status'))
                    ->options([
                        1 => __('academic.curriculum_management.study_program_curricula.status.mandatory'),
                        0 => __('academic.curriculum_management.study_program_curricula.status.elective'),
                    ])
                    ->default(1)
                    ->inline()
                    ->inlineLabel(false)
                    ->required()
                    ->columnSpan(['default' => 1, 'md' => 2]),
                Radio::make('is_package')
                    ->label(__('academic.curriculum_management.study_program_curricula.quick_add.is_package'))
                    ->options([
                        1 => __('academic.curriculum_management.study_program_curricula.boolean.yes'),
                        0 => __('academic.curriculum_management.study_program_curricula.boolean.no'),
                    ])
                    ->default(0)
                    ->inline()
                    ->inlineLabel(false)
                    ->required()
                    ->columnSpan(['default' => 1, 'md' => 2]),
            ]);
    }

    /**
     * Native Filament 5 confirmation modal Action for deleting a StudyProgramCurriculumCourse row.
     */
    public function deleteCourseAction(): Action
    {
        return Action::make('deleteCourse')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->modalHeading(__('academic.curriculum_management.study_program_curricula.modals.delete_course.heading'))
            ->modalDescription(function (array $arguments): string {
                $item = $this->findScopedItem((int) ($arguments['item_id'] ?? 0));
                $courseLabel = $item?->course instanceof Course
                    ? sprintf('%s - %s', $item->course->code, $item->course->name)
                    : '-';

                return __('academic.curriculum_management.study_program_curricula.modals.delete_course.description', [
                    'course' => $courseLabel,
                ]);
            })
            ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.modals.delete_course.confirm'))
            ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.modals.delete_course.cancel'))
            ->action(function (array $arguments): void {
                abort_unless($this->canManage(), 403);

                $item = $this->findScopedItem((int) ($arguments['item_id'] ?? 0));

                if (! $item instanceof StudyProgramCurriculumCourse) {
                    return;
                }

                app(StudyProgramCurriculumService::class)->deleteCurriculumCourse($item);

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.study_program_curricula.notifications.course_deleted'))
                    ->send();
            });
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
     * Live active curriculum course count for the Aktif tab badge.
     */
    public function getActiveCountProperty(): int
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return $curriculum->activeCourses()->count();
    }

    /**
     * Live inactive curriculum course count for the Nonaktif tab badge.
     */
    public function getInactiveCountProperty(): int
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return $curriculum->inactiveCourses()->count();
    }

    /**
     * Pre-computed Semester 1..8 active course tables for zero-@php Blade rendering.
     *
     * @return list<array<string, mixed>>
     */
    public function getSemesterGroupsProperty(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return app(StudyProgramCurriculumService::class)->buildSemesterGroupsViewData(
            curriculum: $curriculum,
            hideEmpty: $this->isDeactivating,
        );
    }

    /**
     * Pre-computed deactivated course rows for the Nonaktif tab (zero-@php Blade).
     *
     * @return list<array<string, mixed>>
     */
    public function getInactiveRowsProperty(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return app(StudyProgramCurriculumService::class)->buildInactiveRowsViewData($curriculum);
    }

    /**
     * Top header actions switching dynamically between normal mode and bulk deactivation mode.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        if ($this->isDeactivating) {
            return [
                Action::make('confirmDeactivation')
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.deactivate_confirm'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->action('confirmDeactivation'),

                Action::make('cancelDeactivation')
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('warning')
                    ->action('cancelDeactivationMode'),
            ];
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudyProgramCurriculumResource::getUrl('index')),

            ActionGroup::make([
                Action::make('copyCurriculum')
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.copy_data'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(__('academic.curriculum_management.study_program_curricula.modals.copy.heading'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.modals.copy.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.modals.copy.submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->schema([
                        Select::make('source_year')
                            ->label(__('academic.curriculum_management.study_program_curricula.fields.source_curriculum'))
                            ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                            ->default((string) $curriculum->curriculum_year)
                            ->searchable()
                            ->native(false)
                            ->required(),
                        Select::make('target_year')
                            ->label(__('academic.curriculum_management.study_program_curricula.fields.target_curriculum'))
                            ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                            ->default((string) $curriculum->curriculum_year)
                            ->searchable()
                            ->native(false)
                            ->different('source_year')
                            ->validationMessages([
                                'different' => __('academic.curriculum_management.study_program_curricula.validation.different_years'),
                            ])
                            ->required(),
                    ])
                    ->action(function (array $data, StudyProgramCurriculumService $service) use ($curriculum): void {
                        $result = $service->copyCurriculumCourses(
                            studyProgramId: (int) $curriculum->study_program_id,
                            sourceYear: (string) $data['source_year'],
                            targetYear: (string) $data['target_year'],
                        );

                        $body = __('academic.curriculum_management.study_program_curricula.notifications.copy_summary_body', [
                            'copied' => $result['copied'],
                            'skipped' => $result['skipped'],
                            'missing' => $result['missing_courses'],
                        ]);

                        if ($result['missing_courses'] > 0) {
                            $body .= ' '.__('academic.curriculum_management.study_program_curricula.notifications.copy_missing_hint', [
                                'target' => $data['target_year'],
                            ]);
                        }

                        $notification = Notification::make()
                            ->title(__('academic.curriculum_management.study_program_curricula.notifications.copy_summary_title', [
                                'source' => $data['source_year'],
                                'target' => $data['target_year'],
                            ]))
                            ->body($body);

                        if ($result['missing_courses'] > 0) {
                            $notification->warning()->persistent();
                        } elseif ($result['copied'] > 0) {
                            $notification->success();
                        } else {
                            $notification->info();
                        }

                        $notification->send();
                    }),

                Action::make('enterDeactivationMode')
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.deactivate_courses'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->visible(fn (): bool => $this->canManage())
                    ->action('startDeactivationMode'),
            ])
                ->label(__('academic.curriculum_management.study_program_curricula.actions.group_aksi'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button()
                ->visible(fn (): bool => $this->canManage()),

            ActionGroup::make([
                Action::make('printRps')
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.print_rps'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(static fn (): string => route('academic.curricula.rps.print', ['curriculum' => $curriculum]))
                    ->openUrlInNewTab(),

                Action::make('printCurriculumList')
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.print_curriculum_list'))
                    ->icon(Heroicon::OutlinedTableCells)
                    ->url(static fn (): string => route('academic.curricula.report.print', ['curriculum' => $curriculum]))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.curriculum_management.study_program_curricula.actions.group_cetak'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Find a StudyProgramCurriculumCourse row strictly scoped to the current curriculum header.
     */
    private function findScopedItem(int $itemId): ?StudyProgramCurriculumCourse
    {
        if ($itemId <= 0) {
            return null;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->whereKey($itemId)
            ->first();
    }

    /**
     * Return active StudyProgramCurriculumCourse IDs within a specific semester for this curriculum.
     *
     * @return list<int>
     */
    private function resolveActiveSemesterCourseIds(int $semester): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', true)
            ->where('semester', $semester)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Reset the inline quick-add form to clean defaults.
     */
    private function resetQuickAddForm(): void
    {
        $this->quickAddForm->fill([
            'course_id' => null,
            'semester' => 1,
            'min_grade' => 'D',
            'is_mandatory' => 1,
            'is_package' => 0,
        ]);
    }
}
