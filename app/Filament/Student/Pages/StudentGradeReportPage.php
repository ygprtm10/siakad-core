<?php

namespace App\Filament\Student\Pages;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\CourseEvaluationGateService;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Student Portal KHS & Inline EDOM Custom Page (/student):
 * period selector, IPS/IPK summary, grade table, KHS/Transcript PDF downloads,
 * and an inline Likert 1-5 EDOM form that unlocks KHS immediately upon submission.
 */
class StudentGradeReportPage extends Page
{
    use HasStudentNavigation;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.student.pages.student-grade-report-page';

    public ?int $selectedPeriodId = null;

    /**
     * Inline Likert 1-5 answers keyed by [course_class_id][question_id].
     *
     * @var array<int, array<int, int|string>>
     */
    public array $edomAnswers = [];

    /**
     * Optional inline EDOM comments keyed by course_class_id.
     *
     * @var array<int, string>
     */
    public array $edomComments = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.khs.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.khs.title');
    }

    public function mount(): void
    {
        $this->selectedPeriodId = AcademicPeriod::query()->active()->value('id')
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');
    }

    /**
     * Submit an inline Likert 1-5 EDOM evaluation for one pending course class,
     * immediately unlocking KHS once all pending classes are evaluated.
     */
    public function submitInlineEdom(int $courseClassId): void
    {
        $student = $this->student;
        $courseClass = CourseClass::query()->withoutUnitScope()->find($courseClassId);

        if ($student === null || $courseClass === null) {
            return;
        }

        $answers = (array) ($this->edomAnswers[$courseClassId] ?? []);
        $comment = filled($this->edomComments[$courseClassId] ?? null)
            ? (string) $this->edomComments[$courseClassId]
            : null;

        try {
            app(CourseEvaluationGateService::class)->submitEvaluation(
                $student,
                $courseClass,
                $answers,
                $comment,
            );

            unset($this->edomAnswers[$courseClassId], $this->edomComments[$courseClassId]);
            unset($this->edomStatus, $this->pendingEdomCards, $this->gradeSummary, $this->gradeRows);

            Notification::make()
                ->title(__('academic.notifications.edom_submitted'))
                ->success()
                ->send();
        } catch (AcademicException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Resolve the currently authenticated student record.
     */
    #[Computed]
    public function student(): ?Student
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Student::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Resolve the selected academic period.
     */
    #[Computed]
    public function selectedPeriod(): ?AcademicPeriod
    {
        if ($this->selectedPeriodId === null) {
            return AcademicPeriod::query()->active()->first();
        }

        return AcademicPeriod::query()->find($this->selectedPeriodId);
    }

    /**
     * Selectable academic periods for the dropdown.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function periodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->get()
            ->map(static fn (AcademicPeriod $period): array => [
                'id' => $period->getKey(),
                'label' => sprintf('%s — %s', $period->code, $period->name),
            ])
            ->values()
            ->all();
    }

    /**
     * Evaluate EDOM completion and KHS unlock status via CourseEvaluationGateService.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function edomStatus(): array
    {
        $student = $this->student;
        $period = $this->selectedPeriod;

        if ($student === null || $period === null) {
            return [
                'required' => true,
                'is_khs_unlocked' => true,
                'total_classes' => 0,
                'completed_classes' => 0,
                'pending_class_ids' => [],
                'pending_classes' => collect(),
            ];
        }

        return app(CourseEvaluationGateService::class)->getEvaluationStatus($student, $period);
    }

    /**
     * Active Likert 1-5 EDOM questions formatted for Blade rendering.
     *
     * @return list<array{id: int, order: int, text: string}>
     */
    #[Computed]
    public function evaluationQuestions(): array
    {
        return EvaluationQuestion::query()
            ->activeOrdered()
            ->get()
            ->map(static fn (EvaluationQuestion $question): array => [
                'id' => $question->getKey(),
                'order' => (int) $question->sort_order,
                'text' => $question->getLocalizedText(),
            ])
            ->values()
            ->all();
    }

    /**
     * Likert 1-5 rating options.
     *
     * @return list<array{value: int, label: string}>
     */
    #[Computed]
    public function likertOptions(): array
    {
        return [
            ['value' => 1, 'label' => '1 — '.__('academic.edom.likert.1')],
            ['value' => 2, 'label' => '2 — '.__('academic.edom.likert.2')],
            ['value' => 3, 'label' => '3 — '.__('academic.edom.likert.3')],
            ['value' => 4, 'label' => '4 — '.__('academic.edom.likert.4')],
            ['value' => 5, 'label' => '5 — '.__('academic.edom.likert.5')],
        ];
    }

    /**
     * Pending course classes awaiting inline EDOM submission.
     *
     * @return list<array{class_id: int, course_code: string, course_name: string, class_name: string, lecturer_name: string}>
     */
    #[Computed]
    public function pendingEdomCards(): array
    {
        $status = $this->edomStatus;

        if ($status['is_khs_unlocked']) {
            return [];
        }

        return $status['pending_classes']
            ->map(static fn (CourseClass $class): array => [
                'class_id' => $class->getKey(),
                'course_code' => $class->course?->code ?? '-',
                'course_name' => $class->course?->name ?? '-',
                'class_name' => $class->name,
                'lecturer_name' => $class->lecturers->first()?->display_name ?? '-',
            ])
            ->values()
            ->all();
    }

    /**
     * IPS / IPK / PDF link summary computed via GradeCalculationService.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function gradeSummary(): array
    {
        $student = $this->student;
        $period = $this->selectedPeriod;
        $isUnlocked = (bool) $this->edomStatus['is_khs_unlocked'];

        $semesterGpa = '-';
        $cumulativeGpa = '-';
        $earnedCredits = 0;

        if ($student !== null && $period !== null && $isUnlocked) {
            $gradeService = app(GradeCalculationService::class);
            $semester = $gradeService->calculateSemesterGpa($student, $period);
            $cumulative = $gradeService->calculateCumulativeGpa($student, $period);
            $semesterGpa = number_format((float) $semester['semester_gpa'], 2);
            $cumulativeGpa = number_format((float) $cumulative['cumulative_gpa'], 2);
            $earnedCredits = (int) $cumulative['earned_credits'];
        }

        return [
            'is_unlocked' => $isUnlocked,
            'semester_gpa' => $semesterGpa,
            'cumulative_gpa' => $cumulativeGpa,
            'earned_credits' => $earnedCredits,
            'completed_classes' => (int) $this->edomStatus['completed_classes'],
            'total_classes' => (int) $this->edomStatus['total_classes'],
            'pending_count' => count($this->edomStatus['pending_class_ids']),
            'khs_pdf_url' => ($student !== null && $period !== null && $isUnlocked)
                ? route('documents.khs.pdf', ['student' => $student->getKey(), 'period' => $period->getKey()])
                : null,
            'transcript_pdf_url' => $student !== null
                ? route('documents.transcript.pdf', ['student' => $student->getKey()])
                : null,
        ];
    }

    /**
     * Grade rows for the unlocked KHS table.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function gradeRows(): array
    {
        $student = $this->student;
        $period = $this->selectedPeriod;

        if ($student === null || $period === null || ! $this->edomStatus['is_khs_unlocked']) {
            return [];
        }

        return StudyPlanItem::query()
            ->with(['course', 'courseClass'])
            ->whereHas('studyPlan', static fn ($query) => $query
                ->where('student_id', $student->getKey())
                ->where('academic_period_id', $period->getKey())
                ->where('status', StudyPlanStatus::Approved->value))
            ->orderBy('id')
            ->get()
            ->map(static fn (StudyPlanItem $item): array => [
                'course_code' => $item->course?->code ?? '-',
                'course_name' => $item->course?->name ?? '-',
                'class_name' => $item->courseClass?->name ?? '-',
                'credits' => (int) $item->credits,
                'numeric_score' => $item->numeric_score !== null ? number_format((float) $item->numeric_score, 2) : '-',
                'grade_letter' => $item->grade_letter ?? '-',
                'grade_point' => $item->grade_point !== null ? number_format((float) $item->grade_point, 2) : '-',
                'is_passing' => (bool) $item->is_passing,
            ])
            ->values()
            ->all();
    }
}
