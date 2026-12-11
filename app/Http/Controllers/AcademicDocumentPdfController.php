<?php

namespace App\Http\Controllers;

use App\Enums\FeeBlockingStage;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\CourseEvaluationGateService;
use App\Services\Documents\AcademicDocumentService;
use App\Services\Finance\AcademicBlockingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves official A4 PDF academic documents (KRS, KHS, Academic Transcript, and Exam Card)
 * with strict role/unit-scope authorization and institutional gating checks.
 */
class AcademicDocumentPdfController extends Controller
{
    public function __construct(
        private readonly AcademicDocumentService $documentService,
        private readonly CourseEvaluationGateService $evaluationGateService,
        private readonly AcademicBlockingService $academicBlockingService,
        private readonly AttendanceService $attendanceService,
    ) {}

    /**
     * Render and stream the official Study Plan Card (KRS) PDF.
     */
    public function studyPlan(Request $request, int $studyPlan): Response
    {
        $user = $this->resolveAuthenticatedUser($request);

        /** @var StudyPlan $plan */
        $plan = StudyPlan::query()
            ->with(['student', 'academicPeriod'])
            ->findOrFail($studyPlan);

        $student = $plan->student;

        if ($student === null) {
            abort(404);
        }

        $this->authorizeStudentAccess($user, $student);

        if ($plan->status !== StudyPlanStatus::Approved) {
            abort(403, __('academic.errors.pdf_krs_not_approved'));
        }

        $document = $this->documentService->buildStudyPlanDocument($plan);
        $filename = sprintf('KRS-%s-%s.pdf', $student->nim ?: $student->id, $plan->academicPeriod?->code ?? 'period');

        return Pdf::loadView('pdf.study-plan', ['document' => $document])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    /**
     * Render and stream the official Semester Grade Report (KHS) PDF, enforcing EDOM completion for students.
     */
    public function gradeReport(Request $request, int $student, int $period): Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        $studentModel = Student::query()->withoutUnitScope()->findOrFail($student);
        $periodModel = AcademicPeriod::query()->findOrFail($period);

        $this->authorizeStudentAccess($user, $studentModel);

        $hasApprovedPlan = StudyPlan::query()
            ->where('student_id', $studentModel->getKey())
            ->where('academic_period_id', $periodModel->getKey())
            ->where('status', StudyPlanStatus::Approved->value)
            ->exists();

        if (! $hasApprovedPlan) {
            abort(403, __('academic.errors.pdf_no_approved_krs_for_period'));
        }

        if (! $this->isAuthorizedAdmin($user, $studentModel)) {
            if (! $this->evaluationGateService->canAccessGradeReport($studentModel, $periodModel)) {
                $status = $this->evaluationGateService->getEvaluationStatus($studentModel, $periodModel);

                abort(403, __('academic.errors.khs_locked_pending_edom', [
                    'pending' => count($status['pending_class_ids']),
                    'total' => $status['total_classes'],
                ]));
            }
        }

        $document = $this->documentService->buildGradeReportDocument($studentModel, $periodModel);
        $filename = sprintf('KHS-%s-%s.pdf', $studentModel->nim ?: $studentModel->id, $periodModel->code);

        return Pdf::loadView('pdf.grade-report', ['document' => $document])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    /**
     * Render and stream the official Academic Transcript (Transkrip Nilai) PDF.
     */
    public function transcript(Request $request, int $student): Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        $studentModel = Student::query()->withoutUnitScope()->findOrFail($student);

        $this->authorizeStudentAccess($user, $studentModel);

        $document = $this->documentService->buildTranscriptDocument($studentModel);
        $filename = sprintf('Transcript-%s.pdf', $studentModel->nim ?: $studentModel->id);

        return Pdf::loadView('pdf.transcript', ['document' => $document])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    /**
     * Render and stream the official Exam Card (Kartu Ujian) PDF, enforcing financial blocking and minimum attendance.
     */
    public function examCard(Request $request, int $student, int $period): Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        $studentModel = Student::query()->withoutUnitScope()->findOrFail($student);
        $periodModel = AcademicPeriod::query()->findOrFail($period);

        $this->authorizeStudentAccess($user, $studentModel);

        $examType = strtolower(trim((string) $request->query('type', 'all')));
        if (! in_array($examType, ['midterm', 'final', 'all'], true)) {
            $examType = 'all';
        }

        $hasApprovedPlan = StudyPlan::query()
            ->where('student_id', $studentModel->getKey())
            ->where('academic_period_id', $periodModel->getKey())
            ->where('status', StudyPlanStatus::Approved->value)
            ->exists();

        if (! $hasApprovedPlan) {
            abort(403, __('academic.errors.pdf_no_approved_krs_for_period'));
        }

        $blockingStage = match ($examType) {
            'midterm' => FeeBlockingStage::MidtermExam,
            'final' => FeeBlockingStage::FinalExam,
            default => 'exam_card',
        };

        $financialCheck = $this->academicBlockingService->check($studentModel, $blockingStage, $periodModel);

        if (! $financialCheck['eligible']) {
            abort(403, __('academic.errors.pdf_exam_card_financially_blocked', [
                'reason' => (string) ($financialCheck['reason'] ?? ''),
            ]));
        }

        $attendanceSummaries = $this->attendanceService->getStudentPeriodAttendanceSummaries($studentModel, $periodModel);

        if ($attendanceSummaries->isEmpty()) {
            abort(403, __('academic.errors.pdf_exam_card_no_classes'));
        }

        $hasIneligibleClass = $attendanceSummaries->contains(
            static fn (array $entry): bool => ! (bool) $entry['summary']['is_exam_eligible'],
        );

        if ($hasIneligibleClass) {
            abort(403, __('academic.errors.pdf_exam_card_attendance_below_threshold'));
        }

        $document = $this->documentService->buildExamCardDocument($studentModel, $periodModel, $examType);
        $filename = sprintf('ExamCard-%s-%s.pdf', $studentModel->nim ?: $studentModel->id, $periodModel->code);

        return Pdf::loadView('pdf.exam-card', ['document' => $document])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    /**
     * Resolve the authenticated user and apply their preferred UI locale for document labels.
     */
    private function resolveAuthenticatedUser(Request $request): User
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $user;
    }

    /**
     * Authorize access for the student owner, assigned academic advisor, or unit-scoped administrator.
     */
    private function authorizeStudentAccess(User $user, Student $student): void
    {
        if ($this->isAuthorizedAdmin($user, $student)) {
            return;
        }

        if ($student->user_id !== null && (int) $student->user_id === (int) $user->getKey()) {
            return;
        }

        $lecturer = $user->lecturer;
        if ($lecturer !== null && $student->advisor_lecturer_id !== null && (int) $student->advisor_lecturer_id === (int) $lecturer->getKey()) {
            return;
        }

        abort(403, __('academic.errors.pdf_unauthorized_access'));
    }

    /**
     * Check whether the user is a SuperAdmin or an admin role whose unit scope covers the student's study program.
     */
    private function isAuthorizedAdmin(User $user, Student $student): bool
    {
        if ($user->hasRole(UserRole::SuperAdmin->value)) {
            return true;
        }

        return $user->hasAnyRole(UserRole::adminPanelRoles())
            && $user->canAccessStudyProgram((int) $student->study_program_id);
    }
}
