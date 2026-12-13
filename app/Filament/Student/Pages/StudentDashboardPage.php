<?php

namespace App\Filament\Student\Pages;

use App\Enums\StudyPlanStatus;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use App\Services\Finance\AcademicBlockingService;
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

    /**
     * Quick-action shortcut cards to core student workflows.
     *
     * @return list<array{title: string, description: string, url: string, icon: string, color: string}>
     */
    #[Computed]
    public function shortcuts(): array
    {
        return [
            [
                'title' => __('academic.student_portal.study_plan.navigation_label'),
                'description' => __('academic.student_portal.dashboard.shortcut_krs_desc'),
                'url' => StudentStudyPlanPage::getUrl(panel: 'student'),
                'icon' => 'heroicon-o-document-text',
                'color' => 'primary',
            ],
            [
                'title' => __('academic.student_portal.khs.navigation_label'),
                'description' => __('academic.student_portal.dashboard.shortcut_khs_desc'),
                'url' => StudentGradeReportPage::getUrl(panel: 'student'),
                'icon' => 'heroicon-o-document-chart-bar',
                'color' => 'info',
            ],
            [
                'title' => __('finance.student_portal.billing.navigation_label'),
                'description' => __('academic.student_portal.dashboard.shortcut_billing_desc'),
                'url' => StudentBillingPage::getUrl(panel: 'student'),
                'icon' => 'heroicon-o-credit-card',
                'color' => 'warning',
            ],
            [
                'title' => __('academic.student_portal.schedule.navigation_label'),
                'description' => __('academic.student_portal.dashboard.shortcut_exam_desc'),
                'url' => StudentScheduleAttendancePage::getUrl(panel: 'student'),
                'icon' => 'heroicon-o-calendar',
                'color' => 'success',
            ],
            [
                'title' => __('academic.student_portal.final_project.navigation_label'),
                'description' => __('academic.student_portal.dashboard.shortcut_thesis_desc'),
                'url' => StudentFinalProjectPage::getUrl(panel: 'student'),
                'icon' => 'heroicon-o-book-open',
                'color' => 'gray',
            ],
        ];
    }
}

