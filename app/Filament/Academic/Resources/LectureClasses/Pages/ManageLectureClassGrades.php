<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassGradeExcelService;
use App\Services\Academic\LectureClassGradingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * 9th Record Sub-Navigation Page inside LectureClassResource:
 * Nilai Perkuliahan ({record}/nilai-perkuliahan).
 *
 * Supports full Unlocked & Locked states:
 * - Header: Kembali ke Daftar, Upload Excel (hidden when locked, with Download Template
 *   & native FileUpload), Panduan Penilaian (6-step guide + Sunting KRS callout), and
 *   amber Aksi dropdown (Cetak Nilai Perkuliahan, Cetak Nilai Mahasiswa, Umumkan / Sembunyikan Nilai).
 * - Toolbar: Masukkan Nilai (hidden when locked), Kunci Nilai / Buka Kunci Nilai confirmation modal,
 *   Riwayat Nilai dedicated page, and Komposisi Nilai dedicated page.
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
     * Determine whether the authenticated user can modify grades, lock/publish status, or composition.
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
     * Authoritative check for whether grades on the active class are currently published to students.
     */
    public function isGradePublished(): bool
    {
        return $this->record instanceof LectureClass && (bool) $this->record->is_grade_published;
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
        $this->fillScoreMatrixFromViewData();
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
        $class->refresh();
        $this->record = $class;

        if ($class->is_grade_locked) {
            $this->isEditing = false;
            $this->scoreMatrix = [];
            $this->refreshViewData();

            Notification::make()
                ->warning()
                ->title(__('academic.class_data.class_grades.notifications.class_locked'))
                ->send();

            return;
        }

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
     * Register ALL header actions unconditionally and toggle visibility strictly via ->visible(...).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_grades.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('uploadExcel')
                ->label(__('academic.class_data.class_grades.actions.upload_excel'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && ! $this->isGradeLocked())
                ->modalHeading(__('academic.class_data.class_grades.excel.modal_heading'))
                ->modalWidth('xl')
                ->modalSubmitActionLabel(__('academic.class_data.class_grades.actions.upload_excel'))
                ->modalSubmitAction(static fn (Action $action): Action => $action
                    ->color('success')
                    ->icon(Heroicon::OutlinedArrowUpTray))
                ->modalCancelActionLabel(__('academic.class_data.class_grades.actions.cancel'))
                ->extraModalFooterActions(fn (): array => [
                    Action::make('downloadGradeTemplate')
                        ->label(__('academic.class_data.class_grades.excel.download_template'))
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('info')
                        ->url(fn (): string => route('academic.class-grades.template.download', [
                            'lectureClass' => $this->record,
                        ])),
                ])
                ->schema([
                    Callout::make()
                        ->info()
                        ->description(new HtmlString(__('academic.class_data.class_grades.excel.modal_info'))),

                    FileUpload::make('excel_file')
                        ->label(__('academic.class_data.class_grades.excel.file_label'))
                        ->disk('local')
                        ->directory('tmp-class-grade-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->maxSize(2048)
                        ->helperText(__('academic.class_data.class_grades.excel.file_help'))
                        ->required(),
                ])
                ->action(function (array $data, Action $action): void {
                    abort_unless($this->canManage(), 403);

                    /** @var LectureClass $class */
                    $class = $this->record;
                    $relativePath = is_string($data['excel_file'] ?? null) ? $data['excel_file'] : '';

                    if ($relativePath === '' || ! Storage::disk('local')->exists($relativePath)) {
                        Notification::make()
                            ->danger()
                            ->title(__('academic.class_data.class_grades.excel.errors.file_unreadable'))
                            ->send();

                        $action->halt();

                        return;
                    }

                    $absolutePath = Storage::disk('local')->path($relativePath);

                    try {
                        $result = app(LectureClassGradeExcelService::class)->importScores(
                            class: $class,
                            absolutePath: $absolutePath,
                            userId: auth()->id(),
                        );
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        $action->halt();

                        return;
                    } finally {
                        Storage::disk('local')->delete($relativePath);
                    }

                    $this->isEditing = false;
                    $this->scoreMatrix = [];
                    $this->refreshViewData();

                    $errors = $result['errors'] ?? [];
                    $notification = Notification::make()
                        ->color($errors !== [] && $result['updated'] === 0 ? 'warning' : 'success')
                        ->title(__('academic.class_data.class_grades.excel.notifications.imported', [
                            'updated' => $result['updated'],
                            'skipped' => $result['skipped'],
                        ]));

                    if ($errors !== []) {
                        $preview = array_slice($errors, 0, 5);
                        if (count($errors) > 5) {
                            $preview[] = __('academic.class_data.class_grades.excel.notifications.more_errors', [
                                'count' => count($errors) - 5,
                            ]);
                        }
                        $notification->body(implode("\n", $preview));
                    }

                    $notification->send();
                }),

            Action::make('gradingGuide')
                ->label(__('academic.class_data.class_grades.actions.grading_guide'))
                ->icon(Heroicon::OutlinedInformationCircle)
                ->color('primary')
                ->modalHeading(__('academic.class_data.class_grades.guide_modal.heading'))
                ->modalWidth('2xl')
                ->modalContent(fn (): View => view('filament.academic.components.lecture-class-grading-guide-modal'))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('academic.class_data.class_grades.actions.close'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('info')),

            ActionGroup::make([
                Action::make('printLectureGrades')
                    ->label(__('academic.class_data.class_grades.actions.print_lecture_grades'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => route('academic.reports.lecture-grades', [
                        'period_id' => $this->record instanceof LectureClass ? $this->record->ref_academic_period_id : null,
                        'class_id' => $this->record instanceof LectureClass ? $this->record->getKey() : null,
                        'use_kop' => 1,
                        'format' => 'html',
                    ]))
                    ->openUrlInNewTab(),

                Action::make('printStudentGrades')
                    ->label(__('academic.class_data.class_grades.actions.print_student_grades'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => route('academic.reports.student-grade-list', [
                        'period_id' => $this->record instanceof LectureClass ? $this->record->ref_academic_period_id : null,
                        'class_id' => $this->record instanceof LectureClass ? $this->record->getKey() : null,
                        'use_kop' => 1,
                        'format' => 'html',
                    ]))
                    ->openUrlInNewTab(),

                Action::make('publishGrades')
                    ->label(__('academic.class_data.class_grades.actions.publish_grades'))
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (): bool => $this->canManage() && ! $this->isGradePublished())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedInformationCircle)
                    ->modalIconColor('warning')
                    ->modalAlignment(Alignment::Center)
                    ->modalHeading(__('academic.class_data.class_grades.lock_modal.confirm_heading'))
                    ->modalDescription(__('academic.class_data.class_grades.publish_modal.publish_description'))
                    ->modalCancelActionLabel(__('academic.class_data.class_grades.lock_modal.cancel_label'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('gray')->outlined())
                    ->modalSubmitActionLabel(__('academic.class_data.class_grades.lock_modal.confirm_label'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('info'))
                    ->action(function (): void {
                        abort_unless($this->canManage(), 403);

                        /** @var LectureClass $class */
                        $class = $this->record;
                        app(LectureClassGradingService::class)->toggleGradePublish($class, true, auth()->id());
                        $this->refreshViewData();

                        Notification::make()
                            ->success()
                            ->title(__('academic.class_data.class_grades.notifications.published'))
                            ->send();
                    }),

                Action::make('hideGrades')
                    ->label(__('academic.class_data.class_grades.actions.hide_grades'))
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->visible(fn (): bool => $this->canManage() && $this->isGradePublished())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedInformationCircle)
                    ->modalIconColor('warning')
                    ->modalAlignment(Alignment::Center)
                    ->modalHeading(__('academic.class_data.class_grades.lock_modal.confirm_heading'))
                    ->modalDescription(__('academic.class_data.class_grades.publish_modal.hide_description'))
                    ->modalCancelActionLabel(__('academic.class_data.class_grades.lock_modal.cancel_label'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('gray')->outlined())
                    ->modalSubmitActionLabel(__('academic.class_data.class_grades.lock_modal.confirm_label'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('info'))
                    ->action(function (): void {
                        abort_unless($this->canManage(), 403);

                        /** @var LectureClass $class */
                        $class = $this->record;
                        app(LectureClassGradingService::class)->toggleGradePublish($class, false, auth()->id());
                        $this->refreshViewData();

                        Notification::make()
                            ->success()
                            ->title(__('academic.class_data.class_grades.notifications.hidden'))
                            ->send();
                    }),
            ])
                ->label(__('academic.class_data.class_grades.actions.group_aksi'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),
        ];
    }

    /**
     * View-mode toolbar action: Masukkan Nilai (visible ONLY when unlocked).
     */
    public function startEditingAction(): Action
    {
        return Action::make('startEditing')
            ->label(__('academic.class_data.class_grades.actions.enter_grades'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->visible(fn (): bool => ! $this->isEditing && $this->canManage() && ! $this->isGradeLocked())
            ->action(fn () => $this->startEditing());
    }

    /**
     * View-mode toolbar action: Kunci Nilai / Buka Kunci Nilai with native Filament 5 confirmation modal.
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
            ->visible(fn (): bool => $this->isEditing && $this->canManage() && ! $this->isGradeLocked())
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
     * Populate the live scoreMatrix array from the current viewData rows.
     * Named to avoid colliding with Livewire's reserved hydrate{Property}() lifecycle hook.
     */
    private function fillScoreMatrixFromViewData(): void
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
