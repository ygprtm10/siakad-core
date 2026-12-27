<?php

namespace App\Filament\Academic\Pages;

use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudyPlanItem;
use App\Models\User;
use App\Services\Academic\CourseClassGradeWorkbook;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Task-oriented Class Grid Grading Custom Page on /academic for Lecturers and Super Admins:
 * select class -> spreadsheet-style editable grade components with live numeric/letter grade preview,
 * bulk Save Draft, and Finalize Grades actions powered by GradeCalculationService.
 */
class ClassGridGradingPage extends Page
{
    use UsesLecturerWorkspace;
    use \Livewire\WithFileUploads;

    public $workbook = null;

    public ?int $importCount = null;

    public function downloadGrades(CourseClassGradeWorkbook $excel)
    {
        $class = $this->selectedClass;
        abort_unless(static::canAccess() && $class, 403);
        $items = $this->enrolledItems;

        return response()->streamDownload(
            fn () => $excel->write($class, $items, 'php://output'),
            'grades-'.$class->id.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function previewGrades(CourseClassGradeWorkbook $excel): void
    {
        $class = $this->selectedClass;
        abort_unless(static::canAccess() && $class, 403);
        $this->importCount = null;
        $this->validate(['workbook' => 'required|file|max:4096|extensions:xlsx']);
        $updates = $excel->read($class, $this->enrolledItems, $this->workbook->getRealPath());
        foreach ($updates as $id => $scores) {
            $this->gradeRows[$id] = array_replace($this->gradeRows[$id] ?? [], $scores);
        }
        $this->importCount = count($updates);
        $this->workbook = null;
        unset($this->gridRows);
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.academic.pages.class-grid-grading-page';

    public ?int $selectedClassId = null;

    /**
     * Editable component score rows keyed by StudyPlanItem ID.
     *
     * @var array<int, array{attendance_score: mixed, assignment_score: mixed, midterm_score: mixed, final_score: mixed}>
     */
    public array $gradeRows = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.navigation.lecturer_workspace');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.grading.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.grading.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->hasAnyRole([UserRole::Lecturer->value, UserRole::SuperAdmin->value]);
    }

    public function mount(): void
    {
        $classes = $this->availableClasses;
        $requested = request()->integer('class');
        $this->selectedClassId = request()->has('class')
            ? $classes->firstWhere('id', $requested)?->getKey()
            : $classes->first()?->getKey();
        $this->loadGradeRows();
    }

    /**
     * Reload student rows whenever the selected class changes.
     */
    public function updatedSelectedClassId(): void
    {
        $this->reset('workbook', 'importCount');
        $this->resetValidation();
        $this->loadGradeRows();
    }

    /**
     * Save all unlocked student grade rows as draft via GradeCalculationService.
     */
    public function saveDraftGrades(): bool
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return false;
        }

        /** @var User $actor */
        $actor = Auth::user();
        $this->validate([
            'gradeRows.*.*' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $service = app(GradeCalculationService::class);
        $items = $this->enrolledItems;
        $savedCount = 0;

        try {
            foreach ($items as $item) {
                if ($item->is_grade_locked) {
                    continue;
                }

                $row = $this->gradeRows[$item->getKey()] ?? null;

                if ($row === null) {
                    continue;
                }

                $hasAnyScore = filled($row['attendance_score'] ?? null)
                    || filled($row['assignment_score'] ?? null)
                    || filled($row['midterm_score'] ?? null)
                    || filled($row['final_score'] ?? null);

                if (! $hasAnyScore) {
                    continue;
                }

                $service->saveItemScores(
                    $item,
                    [
                        'attendance_score' => filled($row['attendance_score']) ? (float) $row['attendance_score'] : 0.0,
                        'assignment_score' => filled($row['assignment_score']) ? (float) $row['assignment_score'] : 0.0,
                        'midterm_score' => filled($row['midterm_score']) ? (float) $row['midterm_score'] : 0.0,
                        'final_score' => filled($row['final_score']) ? (float) $row['final_score'] : 0.0,
                    ],
                    false,
                    $actor,
                );

                $savedCount++;
            }

            unset($this->enrolledItems, $this->gridRows);
            $this->loadGradeRows();

            Notification::make()
                ->title(__('academic.lecturer_portal.grading.draft_saved', ['count' => $savedCount]))
                ->success()
                ->send();

            return true;
        } catch (AcademicException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return false;
        }
    }

    /**
     * Save pending score changes and finalize (lock) all graded items for the selected class.
     */
    public function finalizeGrades(): void
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return;
        }

        if (! $this->saveDraftGrades()) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();
        $lockedCount = app(GradeCalculationService::class)->finalizeClassGrades($courseClass, $actor);

        unset($this->enrolledItems, $this->gridRows);
        $this->loadGradeRows();

        Notification::make()
            ->title(__('academic.notifications.grades_finalized', ['count' => $lockedCount]))
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('configure_weights')
                ->label(__('academic.actions.configure_grade_weights'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('gray')
                ->visible(fn (): bool => $this->selectedClass !== null)
                ->fillForm(fn (): array => $this->selectedClass?->getEffectiveGradeWeights() ?? [
                    'attendance' => 10,
                    'assignment' => 20,
                    'midterm' => 30,
                    'final' => 40,
                ])
                ->form([
                    TextInput::make('attendance')
                        ->label(__('academic.grades.components.attendance'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                    TextInput::make('assignment')
                        ->label(__('academic.grades.components.assignment'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                    TextInput::make('midterm')
                        ->label(__('academic.grades.components.midterm'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                    TextInput::make('final')
                        ->label(__('academic.grades.components.final'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $courseClass = $this->selectedClass;

                    if ($courseClass === null) {
                        return;
                    }

                    try {
                        app(GradeCalculationService::class)->updateClassGradeWeights($courseClass, $data);
                        unset($this->selectedClass, $this->gridRows);

                        Notification::make()
                            ->title(__('academic.notifications.grade_weights_updated'))
                            ->success()
                            ->send();
                    } catch (AcademicException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    /**
     * Resolve selectable course classes for the current lecturer (or all active classes for SuperAdmin).
     *
     * @return Collection<int, CourseClass>
     */
    #[Computed]
    public function availableClasses(): Collection
    {
        $user = Auth::user();
        $lecturer = $this->getCurrentLecturer();

        $query = CourseClass::query()
            ->withoutUnitScope()
            ->with(['academicPeriod', 'course', 'room'])
            ->where('is_active', true)
            ->orderByDesc('academic_period_id')
            ->orderBy('id');

        if ($lecturer !== null) {
            $classIds = $lecturer->classAssignments()->pluck('course_class_id')->all();
            if ($classIds !== [] || ! ($user instanceof User && $user->hasRole(UserRole::SuperAdmin->value))) {
                $query->whereIn('id', $classIds === [] ? [0] : $classIds);
            }
        } elseif (! ($user instanceof User && $user->hasRole(UserRole::SuperAdmin->value))) {
            $query->whereRaw('1 = 0');
        }

        return $query->get();
    }

    /**
     * Formatted options for the class dropdown selector.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function classOptions(): array
    {
        return $this->availableClasses
            ->map(static fn (CourseClass $class): array => [
                'id' => $class->getKey(),
                'label' => sprintf(
                    '[%s] %s — %s (%s)',
                    $class->academicPeriod?->code ?? '-',
                    $class->course?->code ?? '-',
                    $class->course?->name ?? '-',
                    $class->name,
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve the currently selected CourseClass model.
     */
    #[Computed]
    public function selectedClass(): ?CourseClass
    {
        if ($this->selectedClassId === null) {
            return null;
        }

        return $this->availableClasses->firstWhere('id', $this->selectedClassId);
    }

    /**
     * Resolve effective component weights for the selected class.
     *
     * @return array{attendance: float, assignment: float, midterm: float, final: float}
     */
    #[Computed]
    public function effectiveWeights(): array
    {
        $weights = $this->selectedClass?->getEffectiveGradeWeights() ?? [
            'attendance' => 10.0,
            'assignment' => 20.0,
            'midterm' => 30.0,
            'final' => 40.0,
        ];

        return [
            'attendance' => (float) $weights['attendance'],
            'assignment' => (float) $weights['assignment'],
            'midterm' => (float) $weights['midterm'],
            'final' => (float) $weights['final'],
        ];
    }

    /**
     * Load approved study plan items enrolled in the selected class.
     *
     * @return Collection<int, StudyPlanItem>
     */
    #[Computed]
    public function enrolledItems(): Collection
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return new Collection;
        }

        return StudyPlanItem::query()
            ->with(['studyPlan.student'])
            ->where('course_class_id', $courseClass->getKey())
            ->whereHas('studyPlan', static fn ($query) => $query->where('status', StudyPlanStatus::Approved->value))
            ->orderBy('id')
            ->get();
    }

    /**
     * Build spreadsheet rows with live preview numeric score, letter grade, and grade point via GradeCalculationService.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function gridRows(): array
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return [];
        }

        $service = app(GradeCalculationService::class);
        $weights = $this->effectiveWeights;
        $rows = [];

        foreach ($this->enrolledItems as $item) {
            $input = $this->gradeRows[$item->getKey()] ?? [
                'attendance_score' => $item->attendance_score,
                'assignment_score' => $item->assignment_score,
                'midterm_score' => $item->midterm_score,
                'final_score' => $item->final_score,
            ];

            $hasAnyInput = filled($input['attendance_score'] ?? null)
                || filled($input['assignment_score'] ?? null)
                || filled($input['midterm_score'] ?? null)
                || filled($input['final_score'] ?? null);

            $previewNumeric = null;
            $previewLetter = '-';
            $previewPoint = '-';
            $previewPassing = false;

            if ($hasAnyInput) {
                $previewNumeric = $service->calculateNumericScore([
                    'attendance' => filled($input['attendance_score'] ?? null) ? (float) $input['attendance_score'] : 0.0,
                    'assignment' => filled($input['assignment_score'] ?? null) ? (float) $input['assignment_score'] : 0.0,
                    'midterm' => filled($input['midterm_score'] ?? null) ? (float) $input['midterm_score'] : 0.0,
                    'final' => filled($input['final_score'] ?? null) ? (float) $input['final_score'] : 0.0,
                ], $weights);

                try {
                    $scale = $service->resolveGradeScale($previewNumeric, $courseClass->study_program_id);
                    $previewLetter = $scale->grade_letter;
                    $previewPoint = number_format((float) $scale->grade_point, 2);
                    $previewPassing = (bool) $scale->is_passing;
                } catch (AcademicException) {
                    $previewLetter = '-';
                    $previewPoint = '-';
                }
            }

            $rows[] = [
                'item_id' => $item->getKey(),
                'nim' => $item->studyPlan?->student?->nim ?? '-',
                'student_name' => $item->studyPlan?->student?->full_name ?? '-',
                'is_locked' => (bool) $item->is_grade_locked,
                'preview_numeric' => $previewNumeric !== null ? number_format($previewNumeric, 2) : '-',
                'preview_letter' => $previewLetter,
                'preview_point' => $previewPoint,
                'preview_passing' => $previewPassing,
            ];
        }

        return $rows;
    }

    /**
     * Populate editable score inputs from persisted database items.
     */
    private function loadGradeRows(): void
    {
        $this->gradeRows = [];

        foreach ($this->enrolledItems as $item) {
            $this->gradeRows[$item->getKey()] = [
                'attendance_score' => $item->attendance_score !== null ? (string) $item->attendance_score : '',
                'assignment_score' => $item->assignment_score !== null ? (string) $item->assignment_score : '',
                'midterm_score' => $item->midterm_score !== null ? (string) $item->midterm_score : '',
                'final_score' => $item->final_score !== null ? (string) $item->final_score : '',
            ];
        }
    }

    /**
     * Resolve the currently authenticated lecturer profile, if linked.
     */
    private function getCurrentLecturer(): ?Lecturer
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Lecturer::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }
}
