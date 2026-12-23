<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\CourseEvaluationService;
use App\Services\Academic\LectureClassGradingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;

/**
 * 2nd Record Sub-Navigation Page inside LectureClassResource:
 * Nilai Perkuliahan ({record}/nilai-perkuliahan).
 *
 * Displays student enrollments, attendance percentage, dynamic evaluation component
 * columns, calculated final score/grade/pass status, missing component notes, inline
 * grade entry mode (Masukkan Nilai), grade lock toggle (Kunci Nilai), history modal
 * (Riwayat Nilai), composition editor modal (Komposisi Nilai), and Panduan Penilaian.
 */
class ManageLectureClassGrades extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-grades';

    public bool $isEditing = false;

    /**
     * Inline numeric score matrix bound during Edit Mode: [enrollment_id][component_id] => score string.
     *
     * @var array<int|string, array<int|string, mixed>>
     */
    public array $scoreMatrix = [];

    /**
     * Logic-free hydrated ViewModel payload for the grading page, modals, and summary strip.
     *
     * @var array<string, mixed>
     */
    public array $viewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_grades.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_grades.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_grades.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_grades.navigation_label');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->refreshViewData();
    }

    /**
     * Determine whether the authenticated user can modify grades, lock status, or composition.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Enter inline grade entry mode (Masukkan Nilai) when the class is unlocked.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();

        if ($class->is_grade_locked) {
            Notification::make()
                ->warning()
                ->title(__('academic.class_data.class_grades.notifications.class_locked'))
                ->send();

            return;
        }

        $this->refreshViewData();
        $this->hydrateScoreMatrix();
        $this->isEditing = true;
    }

    /**
     * Discard unsaved inline grade entries and exit edit mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->scoreMatrix = [];
        $this->refreshViewData();
    }

    /**
     * Persist inline component scores transactionally, recalculate final grades, and exit edit mode.
     */
    public function saveGrades(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;

        try {
            $updated = app(LectureClassGradingService::class)->saveStudentScores(
                class: $class,
                matrix: $this->scoreMatrix,
                userId: auth()->id(),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->isEditing = false;
        $this->scoreMatrix = [];
        $this->refreshViewData();

        Notification::make()
            ->success()
            ->title($updated > 0
                ? __('academic.class_data.class_grades.notifications.saved', ['count' => $updated])
                : __('academic.class_data.class_grades.notifications.no_changes'))
            ->send();
    }

    /**
     * Header actions registered unconditionally (omitting deferred Upload Excel & Aksi dropdown).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_grades.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('gradingGuide')
                ->label(__('academic.class_data.class_grades.actions.grading_guide'))
                ->icon(Heroicon::OutlinedBookOpen)
                ->color('primary')
                ->modalHeading(__('academic.class_data.class_grades.guide_modal.heading'))
                ->modalWidth('4xl')
                ->modalContent(fn (): View => view(
                    'filament.academic.components.lecture-class-grading-guide-modal',
                    [
                        'summary' => $this->viewData['summary'] ?? [],
                        'components' => $this->viewData['components'] ?? [],
                        'scales' => $this->viewData['scales'] ?? [],
                    ],
                ))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('academic.class_data.class_grades.actions.close')),
        ];
    }

    /**
     * View-mode toolbar action: Masukkan Nilai (enters inline editing mode).
     */
    public function startEditingAction(): Action
    {
        return Action::make('startEditing')
            ->label(__('academic.class_data.class_grades.actions.enter_grades'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
            ->disabled(fn (): bool => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false))
            ->tooltip(fn (): ?string => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false)
                ? __('academic.class_data.class_grades.tooltips.locked_cannot_edit')
                : null)
            ->action(fn () => $this->startEditing());
    }

    /**
     * View-mode toolbar action: Kunci Nilai / Buka Kunci Nilai.
     */
    public function toggleGradeLockAction(): Action
    {
        return Action::make('toggleGradeLock')
            ->label(fn (): string => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false)
                ? __('academic.class_data.class_grades.actions.unlock_grades')
                : __('academic.class_data.class_grades.actions.lock_grades'))
            ->icon(fn (): Heroicon => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false)
                ? Heroicon::OutlinedLockOpen
                : Heroicon::OutlinedLockClosed)
            ->color('warning')
            ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
            ->requiresConfirmation()
            ->modalHeading(fn (): string => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false)
                ? __('academic.class_data.class_grades.lock_modal.unlock_heading')
                : __('academic.class_data.class_grades.lock_modal.lock_heading'))
            ->modalDescription(fn (): string => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false)
                ? __('academic.class_data.class_grades.lock_modal.unlock_description')
                : __('academic.class_data.class_grades.lock_modal.lock_description'))
            ->modalSubmitActionLabel(fn (): string => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false)
                ? __('academic.class_data.class_grades.actions.unlock_grades')
                : __('academic.class_data.class_grades.actions.lock_grades'))
            ->action(function (): void {
                abort_unless($this->canManage(), 403);

                /** @var LectureClass $class */
                $class = $this->record;
                $class->refresh();
                $targetLocked = ! $class->is_grade_locked;

                app(LectureClassGradingService::class)->toggleGradeLock(
                    class: $class,
                    locked: $targetLocked,
                    userId: auth()->id(),
                );

                $this->refreshViewData();

                Notification::make()
                    ->success()
                    ->title($targetLocked
                        ? __('academic.class_data.class_grades.notifications.locked')
                        : __('academic.class_data.class_grades.notifications.unlocked'))
                    ->send();
            });
    }

    /**
     * View-mode toolbar action: Riwayat Nilai modal listing grade audit logs newest first.
     */
    public function gradeHistoryAction(): Action
    {
        return Action::make('gradeHistory')
            ->label(__('academic.class_data.class_grades.actions.grade_history'))
            ->icon(Heroicon::OutlinedClock)
            ->color('primary')
            ->visible(fn (): bool => ! $this->isEditing)
            ->modalHeading(__('academic.class_data.class_grades.history_modal.heading'))
            ->modalWidth('4xl')
            ->modalContent(function (): View {
                /** @var LectureClass $class */
                $class = $this->record;

                return view('filament.academic.components.lecture-class-grade-logs-modal', [
                    'logs' => app(LectureClassGradingService::class)->buildGradeLogsViewData($class),
                ]);
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.class_data.class_grades.actions.close'));
    }

    /**
     * View-mode toolbar action: Komposisi Nilai modal editing lecture_class_evaluation_components.
     */
    public function gradeCompositionAction(): Action
    {
        return Action::make('gradeComposition')
            ->label(__('academic.class_data.class_grades.actions.grade_composition'))
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('success')
            ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
            ->disabled(fn (): bool => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false))
            ->tooltip(fn (): ?string => (bool) ($this->viewData['summary']['is_grade_locked'] ?? false)
                ? __('academic.class_data.class_grades.tooltips.locked_cannot_edit')
                : null)
            ->modalHeading(__('academic.class_data.class_grades.composition_modal.heading'))
            ->modalWidth('3xl')
            ->modalSubmitActionLabel(__('academic.class_data.class_grades.actions.save_composition'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.class_data.class_grades.actions.cancel'))
            ->fillForm(function (): array {
                /** @var LectureClass $class */
                $class = $this->record;

                return [
                    'components' => app(LectureClassGradingService::class)->buildCompositionFormRows($class),
                ];
            })
            ->schema([
                TextEntry::make('weight_total_indicator')
                    ->label(__('academic.class_data.class_grades.composition_modal.total_weight'))
                    ->state(static function (Get $get): string {
                        $rows = is_array($get('components')) ? $get('components') : [];
                        $sum = 0.0;

                        foreach ($rows as $row) {
                            if (is_array($row)) {
                                $sum += (float) ($row['weight'] ?? 0);
                            }
                        }

                        return CourseEvaluationService::formatPercentage(round($sum, 2));
                    })
                    ->badge()
                    ->color(static function (Get $get): string {
                        $rows = is_array($get('components')) ? $get('components') : [];
                        $sum = 0.0;

                        foreach ($rows as $row) {
                            if (is_array($row)) {
                                $sum += (float) ($row['weight'] ?? 0);
                            }
                        }

                        return abs(round($sum, 2) - 100.0) <= 0.01 ? 'success' : 'danger';
                    }),

                Repeater::make('components')
                    ->label(__('academic.class_data.class_grades.composition_modal.components_label'))
                    ->addActionLabel(__('academic.class_data.class_grades.composition_modal.add_component'))
                    ->minItems(1)
                    ->reorderable()
                    ->live()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 12])
                            ->schema([
                                Select::make('grade_element_id')
                                    ->label(__('academic.class_data.class_grades.composition_modal.fields.element'))
                                    ->options(static fn (): array => app(CourseEvaluationService::class)->getGradeElementOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                Select::make('evaluation_type_code')
                                    ->label(__('academic.class_data.class_grades.composition_modal.fields.evaluation_type'))
                                    ->options(static fn (): array => CourseEvaluationService::evaluationTypeSelectOptions())
                                    ->placeholder('-')
                                    ->native(false)
                                    ->nullable()
                                    ->columnSpan(['default' => 1, 'md' => 4]),

                                TextInput::make('weight')
                                    ->label(__('academic.class_data.class_grades.composition_modal.fields.weight'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step('0.01')
                                    ->suffix('%')
                                    ->live(onBlur: true)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                Checkbox::make('is_passing_requirement')
                                    ->label(__('academic.class_data.class_grades.composition_modal.fields.passing_requirement'))
                                    ->inline(false)
                                    ->columnSpan(['default' => 1, 'md' => 2]),
                            ]),
                    ]),
            ])
            ->action(function (array $data, Action $action): void {
                abort_unless($this->canManage(), 403);

                /** @var LectureClass $class */
                $class = $this->record;

                try {
                    app(LectureClassGradingService::class)->updateComposition(
                        class: $class,
                        rows: array_values((array) ($data['components'] ?? [])),
                        userId: auth()->id(),
                    );
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();

                    $action->halt();
                }

                $this->refreshViewData();

                Notification::make()
                    ->success()
                    ->title(__('academic.class_data.class_grades.notifications.composition_saved'))
                    ->send();
            });
    }

    /**
     * Edit-mode toolbar action: Simpan Nilai.
     */
    public function saveGradesAction(): Action
    {
        return Action::make('saveGrades')
            ->label(__('academic.class_data.class_grades.actions.save_grades'))
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->visible(fn (): bool => $this->isEditing && $this->canManage())
            ->action(fn () => $this->saveGrades());
    }

    /**
     * Edit-mode toolbar action: Batalkan.
     */
    public function cancelEditingAction(): Action
    {
        return Action::make('cancelEditing')
            ->label(__('academic.class_data.class_grades.actions.cancel_editing'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('warning')
            ->visible(fn (): bool => $this->isEditing)
            ->action(fn () => $this->cancelEditing());
    }

    /**
     * Refresh the backing LectureClass record and logic-free ViewModel payload.
     */
    private function refreshViewData(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $class->load([
            'academicPeriod',
            'studyProgram',
            'course.courseType',
            'lectureSystem',
        ]);

        $this->record = $class;
        $this->viewData = app(LectureClassGradingService::class)->buildGradeMatrixViewData($class);
    }

    /**
     * Hydrate the live scoreMatrix array from the current viewData rows.
     */
    private function hydrateScoreMatrix(): void
    {
        $matrix = [];

        foreach ($this->viewData['rows'] ?? [] as $row) {
            $enrollmentId = (int) $row['enrollment_id'];
            $matrix[$enrollmentId] = [];

            foreach ($row['scores_by_component'] ?? [] as $componentId => $cell) {
                $matrix[$enrollmentId][(int) $componentId] = $cell['raw'] ?? '';
            }
        }

        $this->scoreMatrix = $matrix;
    }
}
