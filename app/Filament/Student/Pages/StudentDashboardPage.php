<?php

namespace App\Filament\Student\Pages;

use App\Enums\StudyPlanStatus;
use App\Models\Academic\LectureClassAssignment;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use Illuminate\Support\Collection;
use App\Models\Academic\StudyPlan;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use App\Services\Finance\AcademicBlockingService;
use Filament\Livewire\Concerns\HasUserMenu;
use Filament\Pages\Dashboard;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Task-oriented Student Dashboard Custom Page on /student showing active period,
 * current IPS, cumulative IPK, earned SKS, financial clearance badge, and quick shortcuts.
 */
class StudentDashboardPage extends Dashboard
{
    use HasUserMenu;

    protected static string $routePath = '/';

    protected string $view = 'filament.student.pages.student-dashboard-page';

    #[Unexposed]
    public function getTitle(): string|Htmlable
    {
        return __('academic.student_portal.dashboard.title');
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        $student = $this->student;

        return __('academic.student_portal.dashboard.heading', [
            'name' => $student?->full_name ?? Auth::user()?->name ?? '',
        ]);
    }

    #[Unexposed]
    public function getSubheading(): string|Htmlable|null
    {
        $student = $this->student;

        if ($student === null) {
            return __('finance.student_portal.widget.no_student_profile');
        }

        return sprintf(
            '%s • %s',
            $student->nim,
            $student->studyProgram?->name ?? '-',
        );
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
            ->with(['studyProgram', 'advisorLecturer'])
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Compute all dashboard KPI metrics via GradeCalculationService and AcademicBlockingService.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function metrics(): array
    {
        $student = $this->student;
        $period = AcademicPeriod::query()->active()->first();

        if ($student === null) {
            return [
                'has_student' => false,
                'period_name' => $period?->name ?? '-',
                'semester_gpa' => '0.00',
                'cumulative_gpa' => '0.00',
                'earned_credits' => 0,
                'krs_eligible' => false,
                'exam_eligible' => false,
                'outstanding_label' => 'Rp 0',
                'unpaid_count' => 0,
                'krs_status_label' => '-',
                'krs_status_color' => 'gray',
            ];
        }

        $gradeService = app(GradeCalculationService::class);
        $blockingService = app(AcademicBlockingService::class);

        $semester = $period !== null
            ? $gradeService->calculateSemesterGpa($student, $period)
            : ['semester_gpa' => 0.00];
        $cumulative = $gradeService->calculateCumulativeGpa($student);
        $clearance = $blockingService->getStudentClearanceSummary($student, $period);

        $studyPlan = $period !== null
            ? StudyPlan::query()
                ->where('student_id', $student->getKey())
                ->where('academic_period_id', $period->getKey())
                ->first()
            : null;

        return [
            'has_student' => true,
            'plan_id' => $studyPlan?->status === StudyPlanStatus::Approved ? $studyPlan->id : null,
            'period_name' => $period?->name ?? '-',
            'semester_gpa' => number_format((float) $semester['semester_gpa'], 2),
            'cumulative_gpa' => number_format((float) $cumulative['cumulative_gpa'], 2),
            'earned_credits' => (int) $cumulative['earned_credits'],
            'krs_eligible' => (bool) $clearance['krs']['eligible'],
            'exam_eligible' => (bool) $clearance['exam_card']['eligible'],
            'outstanding_label' => 'Rp '.number_format((float) $clearance['total_outstanding'], 0, ',', '.'),
            'unpaid_count' => (int) $clearance['unpaid_invoice_count'],
            'krs_status_label' => $studyPlan?->status?->getLabel() ?? StudyPlanStatus::Draft->getLabel(),
            'krs_status_color' => $studyPlan?->status?->getColor() ?? 'gray',
        ];
    }

    #[Unexposed]
    public function getLayout(): string
    {
        return 'filament.student.home-layout';
    }

    #[Computed]
    public function todayClasses(): Collection
    {
        $plan = $this->metrics['plan_id'] ?? null;
        if (! $plan) {
            return collect();
        }

        return StudyPlanItem::where('study_plan_id', $plan)
            ->with(['courseClass.course', 'courseClass.room'])
            ->get()->pluck('courseClass')
            ->filter(fn ($class) => $class?->day_of_week?->value === now()->isoWeekday())
            ->sortBy('start_time');
    }

    #[Computed]
    public function deadlines(): Collection
    {
        $id = $this->student?->id;
        if (! $id || ! StudentAssignments::canAccess()) {
            return collect();
        }

        return LectureClassAssignment::whereIn('lecture_class_id', LectureClassEnrollment::where('student_id', $id)
            ->where('krs_status', LectureClassEnrollment::KRS_STATUS_APPROVED)->select('lecture_class_id'))
            ->whereDoesntHave('submissions', fn ($query) => $query->where('student_id', $id))
            ->where('due_at', '>', now())->with('lectureClass.course')->orderBy('due_at')->limit(4)->get();
    }

    #[Computed]
    public function shortcuts(): array
    {
        $links = [];
        foreach ([
            'schedule' => [StudentScheduleAttendancePage::class, 'calendar-days'],
            'tasks' => [StudentAssignments::class, 'clipboard-document-check'],
            'krs' => [StudentStudyPlanPage::class, 'document-plus'],
            'khs' => [StudentGradeReportPage::class, 'chart-bar'],
            'billing' => [StudentBillingPage::class, 'wallet'],
            'advisor' => [StudentConsultations::class, 'chat-bubble-left-right'],
            'transcript' => [StudentTranscriptPage::class, 'academic-cap'],
            'evaluation' => [StudentCourseEvaluationPage::class, 'star'],
            'project' => [StudentFinalProjectPage::class, 'book-open'],
            'graduation' => [StudentGraduationPage::class, 'check-badge'],
        ] as $key => [$page, $icon]) {
            if ($page::canAccess()) {
                $links[$key] = ['url' => $page::getUrl(panel: 'student'), 'icon' => 'heroicon-o-'.$icon];
            }
        }

        return $links;
    }
}
