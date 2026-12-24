<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassGradingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;

/**
 * 9th Record Sub-Navigation Page inside LectureClassResource:
 * Nilai Perkuliahan ({record}/nilai-perkuliahan).
 *
 * Displays student enrollments, attendance percentage, dynamic evaluation component
 * columns, calculated final score/grade/pass status, missing component notes, inline
 * grade entry mode (Masukkan Nilai), grade lock confirmation modal (Kunci / Buka Kunci Nilai),
 * dedicated Riwayat Nilai & Komposisi Nilai sub-pages, and Panduan Penilaian.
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
     * Authoritative check for whether grades on the active class are currently locked.
     */
    public function isGradeLocked(): bool
    {
        return $this->record instanceof LectureClass && (bool) $this->record->is_grade_locked;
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
        $this->record = $class;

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
     * Persist inline component scores transactionally, recalculate final grades,
     * record per-component audit logs, and exit edit mode.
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
     * Header actions registered unconditionally.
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
            ->disabled(fn (): bool => $this->isGradeLocked())
            ->tooltip(fn (): ?string => $this->isGradeLocked()
                ? __('academic.class_data.class_grades.tooltips.locked_cannot_edit')
                : null)
            ->action(fn () => $this->startEditing());
    }

    /**
     * View-mode toolbar action: Kunci Nilai / Buka Kunci Nilai with native Filament 5
     * confirmation modal ("Apakah anda yakin akan membuka kunci nilai?" / "... mengunci nilai?").
     */
    public function toggleGradeLockAction(): Action
    {
        return Action::make('toggleGradeLock')
            ->label(fn (): string => $this->isGradeLocked()
                ? __('academic.class_data.class_grades.actions.unlock_grades')
                : __('academic.class_data.class_grades.actions.lock_grades'))
            ->icon(fn (): Heroicon => $this->isGradeLocked()
                ? Heroicon::OutlinedLockOpen
                : Heroicon::OutlinedLockClosed)
            ->color('warning')
            ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedInformationCircle)
            ->modalIconColor('warning')
            ->modalAlignment(Alignment::Center)
            ->modalHeading(__('academic.class_data.class_grades.lock_modal.confirm_heading'))
            ->modalDescription(fn (): string => $this->isGradeLocked()
                ? __('academic.class_data.class_grades.lock_modal.unlock_description')
                : __('academic.class_data.class_grades.lock_modal.lock_description'))
            ->modalCancelActionLabel(__('academic.class_data.class_grades.lock_modal.cancel_label'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('gray')->outlined())
            ->modalSubmitActionLabel(__('academic.class_data.class_grades.lock_modal.confirm_label'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('info'))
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

                if ($targetLocked && $this->isEditing) {
                    $this->isEditing = false;
                    $this->scoreMatrix = [];
                }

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
     * View-mode toolbar action: Riwayat Nilai -> dedicated full page ({record}/nilai-perkuliahan/riwayat).
     */
    public function gradeHistoryAction(): Action
    {
        return Action::make('gradeHistory')
            ->label(__('academic.class_data.class_grades.actions.grade_history'))
            ->icon(Heroicon::OutlinedClock)
            ->color('primary')
            ->visible(fn (): bool => ! $this->isEditing)
            ->url(fn (): string => LectureClassResource::getUrl('grade-history', [
                'record' => $this->record,
            ]));
    }

    /**
     * View-mode toolbar action: Komposisi Nilai -> dedicated full page ({record}/nilai-perkuliahan/komposisi).
     */
    public function gradeCompositionAction(): Action
    {
        return Action::make('gradeComposition')
            ->label(__('academic.class_data.class_grades.actions.grade_composition'))
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('success')
            ->visible(fn (): bool => ! $this->isEditing)
            ->url(fn (): string => LectureClassResource::getUrl('grade-composition', [
                'record' => $this->record,
            ]));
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
