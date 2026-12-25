<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentFinalClustersService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Dedicated Sunting KRS Edit page ({record}/sunting-krs/{enrollment}/edit) inside StudentResource,
 * enforcing SEVIMA's exact active/future vs past period grade-locking rules.
 */
class EditStudentKrsEdit extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected string $view = 'filament.academic.pages.students.form-student-krs-edit';

    public int $enrollmentId = 0;

    public bool $isPeriodEditable = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_krs_edits.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_krs_edits.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_krs_edits.breadcrumbs.edit');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Student) {
            return false;
        }

        return StudentResource::canEdit($record);
    }

    public function mount(int|string $record, int|string $enrollment): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $enrollmentModel = $this->resolveEnrollmentRecord($enrollment);
        $this->enrollmentId = (int) $enrollmentModel->getKey();

        /** @var Student $student */
        $student = $this->record;
        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($student);
        $this->detailViewData = app(StudentFinalClustersService::class)
            ->buildKrsEnrollmentDetailData($enrollmentModel);
        $this->isPeriodEditable = (bool) ($this->detailViewData['is_period_editable'] ?? false);

        $this->form->fill([
            'lecture_class_id' => (int) $enrollmentModel->lecture_class_id,
            'final_score' => $enrollmentModel->final_score !== null
                ? number_format((float) $enrollmentModel->final_score, 2, '.', '')
                : null,
            'grade_letter' => filled($enrollmentModel->grade_letter) ? (string) $enrollmentModel->grade_letter : null,
            'is_passed' => (bool) ($this->detailViewData['is_passed'] ?? false),
            'is_default_grade' => (bool) ($enrollmentModel->is_default_grade ?? false),
            'is_grade_deferred' => (bool) ($enrollmentModel->is_grade_deferred ?? false),
            'is_valid_locked' => $enrollmentModel->effective_grade_locked,
        ]);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof Student && StudentResource::canEdit($this->record), 403);

        $state = $this->form->getState();
        $enrollmentModel = $this->resolveEnrollmentRecord($this->enrollmentId);

        try {
            $updated = app(StudentFinalClustersService::class)
                ->updateStudentKrsEnrollment($enrollmentModel, $state);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__('academic.student_krs_edits.notifications.updated'))
            ->send();

        $this->redirect(StudentResource::getUrl('view-krs-edit', [
            'record' => $this->record,
            'enrollment' => $updated->getKey(),
        ], panel: 'academic'));
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_krs_edits.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => StudentResource::getUrl('krs-edits', array_filter([
                    'record' => $this->record,
                    'period_id' => $this->detailViewData['period_id'] ?? null,
                ]), panel: 'academic')),

            Action::make('save')
                ->label(__('academic.student_krs_edits.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancel')
                ->label(__('academic.student_krs_edits.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->url(fn (): string => StudentResource::getUrl('view-krs-edit', [
                    'record' => $this->record,
                    'enrollment' => $this->enrollmentId,
                ], panel: 'academic')),

            Action::make('delete')
                ->label(__('academic.student_krs_edits.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.student_krs_edits.modals.delete_heading'))
                ->modalDescription(__('academic.student_krs_edits.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.student_krs_edits.actions.delete'))
                ->action(function (): void {
                    abort_unless($this->record instanceof Student && StudentResource::canEdit($this->record), 403);

                    $enrollmentModel = $this->resolveEnrollmentRecord($this->enrollmentId);
                    $periodId = $enrollmentModel->lectureClass?->ref_academic_period_id;

                    app(StudentFinalClustersService::class)->deleteStudentKrsEnrollment($enrollmentModel);

                    Notification::make()
                        ->success()
                        ->title(__('academic.student_krs_edits.notifications.deleted'))
                        ->send();

                    $this->redirect(StudentResource::getUrl('krs-edits', array_filter([
                        'record' => $this->record,
                        'period_id' => $periodId,
                    ]), panel: 'academic'));
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $finalService = app(StudentFinalClustersService::class);

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Callout::make(__('academic.student_krs_edits.notices.heading'))
                    ->warning()
                    ->description(__('academic.student_krs_edits.notices.edit_locked'))
                    ->visible(fn (): bool => ! $this->isPeriodEditable)
                    ->columnSpanFull(),

                Section::make(__('academic.student_krs_edits.detail_subheading'))
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    TextEntry::make('period_display')
                                        ->label(__('academic.student_krs_edits.fields.period'))
                                        ->state(fn (): string => (string) ($this->detailViewData['period_label'] ?? '-')),

                                    TextEntry::make('curriculum_display')
                                        ->label(__('academic.student_krs_edits.fields.curriculum'))
                                        ->state(fn (): string => (string) ($this->detailViewData['curriculum_year'] ?? '-')),

                                    TextEntry::make('course_display')
                                        ->label(__('academic.student_krs_edits.fields.course'))
                                        ->state(fn (): string => (string) ($this->detailViewData['course_label'] ?? '-')),

                                    Select::make('lecture_class_id')
                                        ->label(__('academic.student_krs_edits.fields.class_name'))
                                        ->options(function () use ($finalService): array {
                                            if ($this->enrollmentId <= 0) {
                                                return [];
                                            }

                                            return $finalService->getParallelClassOptionsForEnrollment(
                                                $this->resolveEnrollmentRecord($this->enrollmentId),
                                            );
                                        })
                                        ->searchable()
                                        ->native(false)
                                        ->required(),

                                    TextEntry::make('numeric_score_readonly')
                                        ->label(__('academic.student_krs_edits.fields.numeric_score'))
                                        ->state(fn (): string => (string) ($this->detailViewData['numeric_score_formatted'] ?? '-'))
                                        ->visible(fn (): bool => ! $this->isPeriodEditable),

                                    TextEntry::make('grade_letter_readonly')
                                        ->label(__('academic.student_krs_edits.fields.grade_letter'))
                                        ->state(fn (): string => (string) ($this->detailViewData['grade_letter'] ?? '-'))
                                        ->visible(fn (): bool => ! $this->isPeriodEditable),

                                    TextInput::make('final_score')
                                        ->label(__('academic.student_krs_edits.fields.numeric_score'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->step('0.01')
                                        ->nullable()
                                        ->visible(fn (): bool => $this->isPeriodEditable)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(static function (mixed $state, Get $get, Set $set) use ($finalService): void {
                                            $classId = is_numeric($get('lecture_class_id')) ? (int) $get('lecture_class_id') : null;
                                            $class = $classId !== null ? LectureClass::query()->withoutUnitScope()->find($classId) : null;
                                            $resolved = $finalService->resolveGradeFromNumericScore($class, $state);

                                            $set('grade_letter', $resolved['grade_letter']);
                                            if ($resolved['is_passed'] !== null) {
                                                $set('is_passed', $resolved['is_passed']);
                                            }
                                        }),

                                    Select::make('grade_letter')
                                        ->label(__('academic.student_krs_edits.fields.grade_letter'))
                                        ->options(static function (Get $get) use ($finalService): array {
                                            $classId = is_numeric($get('lecture_class_id')) ? (int) $get('lecture_class_id') : null;
                                            $class = $classId !== null ? LectureClass::query()->withoutUnitScope()->find($classId) : null;

                                            return $finalService->getGradeLetterOptionsForClass($class);
                                        })
                                        ->searchable()
                                        ->native(false)
                                        ->nullable()
                                        ->visible(fn (): bool => $this->isPeriodEditable),
                                ])->columnSpan(1),

                                Group::make([
                                    // Read-only boolean indicators when active or future period (>= active_period)
                                    IconEntry::make('is_passed_readonly')
                                        ->label(__('academic.student_krs_edits.fields.is_passed'))
                                        ->state(fn (): bool => (bool) ($this->detailViewData['is_passed'] ?? false))
                                        ->boolean()
                                        ->visible(fn (): bool => ! $this->isPeriodEditable),

                                    IconEntry::make('is_default_grade_readonly')
                                        ->label(__('academic.student_krs_edits.fields.is_default_grade'))
                                        ->state(fn (): bool => (bool) ($this->detailViewData['is_default_grade'] ?? false))
                                        ->boolean()
                                        ->visible(fn (): bool => ! $this->isPeriodEditable),

                                    IconEntry::make('is_retake_readonly')
                                        ->label(__('academic.student_krs_edits.fields.is_retake'))
                                        ->state(fn (): bool => (bool) ($this->detailViewData['is_retake'] ?? false))
                                        ->boolean(),

                                    IconEntry::make('is_grade_deferred_readonly')
                                        ->label(__('academic.student_krs_edits.fields.is_grade_deferred'))
                                        ->state(fn (): bool => (bool) ($this->detailViewData['is_grade_deferred'] ?? false))
                                        ->boolean()
                                        ->visible(fn (): bool => ! $this->isPeriodEditable),

                                    IconEntry::make('is_krs_edited_readonly')
                                        ->label(__('academic.student_krs_edits.fields.is_krs_edited'))
                                        ->state(fn (): bool => (bool) ($this->detailViewData['is_krs_edited'] ?? false))
                                        ->boolean(),

                                    IconEntry::make('is_valid_locked_readonly')
                                        ->label(__('academic.student_krs_edits.fields.is_valid_locked'))
                                        ->state(fn (): bool => (bool) ($this->detailViewData['is_valid_locked'] ?? false))
                                        ->boolean()
                                        ->visible(fn (): bool => ! $this->isPeriodEditable),

                                    // Editable native Filament 5 checkboxes when past period (< active_period)
                                    Checkbox::make('is_passed')
                                        ->label(__('academic.student_krs_edits.fields.is_passed'))
                                        ->visible(fn (): bool => $this->isPeriodEditable),

                                    Checkbox::make('is_default_grade')
                                        ->label(__('academic.student_krs_edits.fields.is_default_grade'))
                                        ->visible(fn (): bool => $this->isPeriodEditable),

                                    Checkbox::make('is_grade_deferred')
                                        ->label(__('academic.student_krs_edits.fields.is_grade_deferred'))
                                        ->visible(fn (): bool => $this->isPeriodEditable),

                                    Checkbox::make('is_valid_locked')
                                        ->label(__('academic.student_krs_edits.fields.is_valid_locked'))
                                        ->visible(fn (): bool => $this->isPeriodEditable),
                                ])->columnSpan(1),
                            ]),
                    ]),
            ]);
    }

    /**
     * Resolve the enrollment strictly scoped to the parent Student record.
     */
    private function resolveEnrollmentRecord(int|string $enrollment): LectureClassEnrollment
    {
        /** @var Student $student */
        $student = $this->record;

        /** @var LectureClassEnrollment $model */
        $model = app(StudentAcademicProgressService::class)
            ->queryStudentEnrollments($student)
            ->with(['lectureClass.academicPeriod', 'lectureClass.course'])
            ->whereKey($enrollment)
            ->firstOrFail();

        return $model;
    }
}
