<?php

namespace App\Services\Documents;

use App\Enums\FinalProjectStatus;
use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Models\Academic\FinalProject;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\GradeCalculationService;
use App\Settings\AcademicSettings;
use App\Settings\CampusSettings;
use Illuminate\Support\Facades\File;

/**
 * ViewModel builder preparing fully formatted, print-ready document data arrays for DomPDF Blade templates
 * so that every template stays 100% logic-free with zero @php directives.
 */
class AcademicDocumentService
{
    public function __construct(
        private readonly CampusSettings $campusSettings,
        private readonly AcademicSettings $academicSettings,
        private readonly GradeCalculationService $gradeCalculationService,
        private readonly AttendanceService $attendanceService,
    ) {}

    /**
     * Build shared institutional letterhead and official signatory metadata from CampusSettings.
     *
     * @return array{
     *     institution_name: string,
     *     institution_code: string,
     *     foundation_name: string|null,
     *     letterhead_title: string,
     *     letterhead_subtitle: string|null,
     *     contact_line: string,
     *     address: string|null,
     *     logo_data_uri: string|null,
     *     signatory_name: string,
     *     signatory_title: string,
     *     signatory_id_number: string,
     *     printed_date: string
     * }
     */
    public function buildCampusHeader(): array
    {
        $contactParts = array_filter([
            filled($this->campusSettings->phone) ? __('academic.pdf.labels.phone').': '.$this->campusSettings->phone : null,
            filled($this->campusSettings->email) ? __('academic.pdf.labels.email').': '.$this->campusSettings->email : null,
            filled($this->campusSettings->website) ? $this->campusSettings->website : null,
        ]);

        return [
            'institution_name' => $this->campusSettings->institution_name,
            'institution_code' => $this->campusSettings->institution_code,
            'foundation_name' => filled($this->campusSettings->foundation_name) ? $this->campusSettings->foundation_name : null,
            'letterhead_title' => filled($this->campusSettings->letterhead_title)
                ? (string) $this->campusSettings->letterhead_title
                : $this->campusSettings->institution_name,
            'letterhead_subtitle' => filled($this->campusSettings->letterhead_subtitle)
                ? (string) $this->campusSettings->letterhead_subtitle
                : null,
            'address' => filled($this->campusSettings->address) ? (string) $this->campusSettings->address : null,
            'contact_line' => implode(' | ', $contactParts),
            'logo_data_uri' => $this->resolveLogoDataUri($this->campusSettings->logo_path),
            'signatory_name' => filled($this->campusSettings->signatory_name)
                ? (string) $this->campusSettings->signatory_name
                : '........................................',
            'signatory_title' => filled($this->campusSettings->signatory_title)
                ? (string) $this->campusSettings->signatory_title
                : __('academic.pdf.labels.official_signatory'),
            'signatory_id_number' => filled($this->campusSettings->signatory_id_number)
                ? (string) $this->campusSettings->signatory_id_number
                : '-',
            'printed_date' => now()->translatedFormat('d F Y'),
        ];
    }

    /**
     * Build the Study Plan Card (KRS) document payload.
     *
     * @return array<string, mixed>
     */
    public function buildStudyPlanDocument(StudyPlan $studyPlan): array
    {
        $studyPlan->loadMissing([
            'student.studyProgram.faculty',
            'student.advisorLecturer',
            'student.entryPeriod',
            'academicPeriod',
            'approver',
            'items.course',
            'items.courseClass.classroom',
            'items.courseClass.lecturers',
        ]);

        /** @var Student $student */
        $student = $studyPlan->student;
        $rows = [];
        $index = 1;

        foreach ($studyPlan->items->sortBy('id') as $item) {
            $lecturerNames = $item->courseClass?->lecturers
                ->map(static fn (Lecturer $lecturer): string => $lecturer->display_name)
                ->implode(', ') ?: '-';

            $rows[] = [
                'number' => $index++,
                'course_code' => $item->course?->code ?? '-',
                'course_name' => $item->course?->name ?? '-',
                'class_name' => $item->courseClass?->name ?? '-',
                'credits' => (int) $item->credits,
                'schedule' => $item->courseClass?->schedule_label ?? '-',
                'room' => $item->courseClass?->classroom?->code ?? '-',
                'lecturers' => $lecturerNames,
            ];
        }

        return [
            'document_title' => __('academic.pdf.krs.title'),
            'document_subtitle' => __('academic.pdf.krs.subtitle'),
            'campus' => $this->buildCampusHeader(),
            'student' => $this->formatStudentProfile($student),
            'period' => [
                'code' => $studyPlan->academicPeriod?->code ?? '-',
                'name' => $studyPlan->academicPeriod?->name ?? '-',
            ],
            'summary' => [
                'total_credits' => (int) $studyPlan->total_credits,
                'max_credits_allowed' => (int) $studyPlan->max_credits_allowed,
                'total_courses' => count($rows),
                'status_label' => $studyPlan->status?->getLabel() ?? '-',
                'approved_at' => $studyPlan->approved_at?->translatedFormat('d F Y') ?? '-',
                'approved_by' => $studyPlan->approver?->name ?? ($student->advisorLecturer?->display_name ?? '-'),
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Build the Semester Grade Report (KHS) document payload.
     *
     * @return array<string, mixed>
     */
    public function buildGradeReportDocument(Student $student, AcademicPeriod $period): array
    {
        $student->loadMissing(['studyProgram.faculty', 'advisorLecturer', 'entryPeriod']);

        $semester = $this->gradeCalculationService->calculateSemesterGpa($student, $period);
        $cumulative = $this->gradeCalculationService->calculateCumulativeGpa($student, $period);

        $rows = [];
        $index = 1;

        /** @var StudyPlanItem $item */
        foreach ($semester['items'] as $item) {
            $gradePoint = $item->grade_point !== null ? (float) $item->grade_point : null;
            $qualityPoints = $gradePoint !== null ? round((int) $item->credits * $gradePoint, 2) : null;

            $rows[] = [
                'number' => $index++,
                'course_code' => $item->course?->code ?? '-',
                'course_name' => $item->course?->name ?? '-',
                'class_name' => $item->courseClass?->name ?? '-',
                'credits' => (int) $item->credits,
                'numeric_score' => $item->numeric_score !== null ? number_format((float) $item->numeric_score, 2) : '-',
                'grade_letter' => $item->grade_letter ?? '-',
                'grade_point' => $gradePoint !== null ? number_format($gradePoint, 2) : '-',
                'quality_points' => $qualityPoints !== null ? number_format($qualityPoints, 2) : '-',
                'passing_label' => $item->grade_point === null
                    ? '-'
                    : ($item->is_passing ? __('academic.pdf.labels.passed') : __('academic.pdf.labels.failed')),
            ];
        }

        return [
            'document_title' => __('academic.pdf.khs.title'),
            'document_subtitle' => __('academic.pdf.khs.subtitle'),
            'campus' => $this->buildCampusHeader(),
            'student' => $this->formatStudentProfile($student),
            'period' => [
                'code' => $period->code,
                'name' => $period->name,
            ],
            'summary' => [
                'semester_credits' => (int) $semester['semester_credits'],
                'earned_credits' => (int) $semester['earned_credits'],
                'total_quality_points' => number_format((float) $semester['total_quality_points'], 2),
                'semester_gpa' => number_format((float) $semester['semester_gpa'], 2),
                'cumulative_gpa' => number_format((float) $cumulative['cumulative_gpa'], 2),
                'cumulative_earned_credits' => (int) $cumulative['earned_credits'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Build the Academic Transcript (Transkrip Nilai) document payload.
     *
     * @return array<string, mixed>
     */
    public function buildTranscriptDocument(Student $student): array
    {
        $student->loadMissing(['studyProgram.faculty', 'advisorLecturer', 'entryPeriod', 'graduation']);

        $cumulative = $this->gradeCalculationService->calculateCumulativeGpa($student);
        $graduation = $student->graduation;

        /** @var FinalProject|null $passingProject */
        $passingProject = FinalProject::query()
            ->where('student_id', $student->getKey())
            ->where('status', FinalProjectStatus::Passed->value)
            ->latest('id')
            ->first();

        $isFinalGraduation = $graduation !== null
            && $graduation->status === GraduationStatus::Approved
            && $graduation->exit_type === GraduationExitType::Graduated;

        $rows = [];
        $index = 1;

        /** @var StudyPlanItem $item */
        foreach ($cumulative['transcript_items'] as $item) {
            $gradePoint = (float) ($item->grade_point ?? 0);
            $qualityPoints = round((int) $item->credits * $gradePoint, 2);

            $rows[] = [
                'number' => $index++,
                'period_code' => $item->studyPlan?->academicPeriod?->code ?? '-',
                'course_code' => $item->course?->code ?? '-',
                'course_name' => $item->course?->name ?? '-',
                'credits' => (int) $item->credits,
                'grade_letter' => $item->grade_letter ?? '-',
                'grade_point' => number_format($gradePoint, 2),
                'quality_points' => number_format($qualityPoints, 2),
            ];
        }

        $gpaValue = round((float) $cumulative['cumulative_gpa'], 2);

        return [
            'document_title' => __('academic.pdf.transcript.title'),
            'document_subtitle' => $isFinalGraduation
                ? __('academic.pdf.transcript.subtitle_final')
                : __('academic.pdf.transcript.subtitle_provisional'),
            'campus' => $this->buildCampusHeader(),
            'student' => $this->formatStudentProfile($student),
            'graduation' => [
                'is_graduated' => $isFinalGraduation,
                'graduation_date' => $graduation?->graduation_date?->translatedFormat('d F Y') ?? '-',
                'decree_number' => $graduation?->decree_number ?? '-',
                'national_diploma_number' => $graduation?->national_diploma_number ?? '-',
                'thesis_title' => $passingProject?->title ?? null,
                'predicate' => $this->resolveGraduationPredicate($gpaValue),
            ],
            'summary' => [
                'total_courses' => count($rows),
                'total_credits' => (int) $cumulative['total_credits'],
                'earned_credits' => (int) $cumulative['earned_credits'],
                'total_quality_points' => number_format((float) $cumulative['total_quality_points'], 2),
                'cumulative_gpa' => number_format($gpaValue, 2),
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Build the Exam Card (Kartu Ujian) document payload.
     *
     * @return array<string, mixed>
     */
    public function buildExamCardDocument(Student $student, AcademicPeriod $period, string $examType = 'all'): array
    {
        $student->loadMissing(['studyProgram.faculty', 'advisorLecturer', 'entryPeriod']);

        $summaries = $this->attendanceService->getStudentPeriodAttendanceSummaries($student, $period);
        $rows = [];
        $index = 1;
        $totalCredits = 0;

        foreach ($summaries as $entry) {
            /** @var StudyPlanItem $item */
            $item = $entry['item'];
            $courseClass = $entry['course_class'];
            $summary = $entry['summary'];

            $totalCredits += (int) $item->credits;

            $rows[] = [
                'number' => $index++,
                'course_code' => $item->course?->code ?? '-',
                'course_name' => $item->course?->name ?? '-',
                'class_name' => $courseClass->name,
                'credits' => (int) $item->credits,
                'schedule' => $courseClass->schedule_label,
                'room' => $courseClass->classroom?->code ?? '-',
                'attendance_ratio' => sprintf('%d / %d', (int) $summary['present_count'], (int) $summary['total_meetings']),
                'attendance_percentage' => number_format((float) $summary['attendance_percentage'], 2).'%',
                'eligibility_label' => $summary['is_exam_eligible']
                    ? __('academic.attendance.eligible')
                    : __('academic.attendance.ineligible'),
            ];
        }

        $examSubtitle = match ($examType) {
            'midterm' => __('academic.pdf.exam_card.subtitle_midterm'),
            'final' => __('academic.pdf.exam_card.subtitle_final'),
            default => __('academic.pdf.exam_card.subtitle_all'),
        };

        return [
            'document_title' => __('academic.pdf.exam_card.title'),
            'document_subtitle' => $examSubtitle,
            'campus' => $this->buildCampusHeader(),
            'student' => $this->formatStudentProfile($student),
            'period' => [
                'code' => $period->code,
                'name' => $period->name,
            ],
            'summary' => [
                'total_courses' => count($rows),
                'total_credits' => $totalCredits,
                'min_attendance_percentage' => number_format((float) $this->academicSettings->min_attendance_percentage, 2).'%',
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Format student identity fields cleanly for PDF headers.
     *
     * @return array<string, string>
     */
    private function formatStudentProfile(Student $student): array
    {
        $birthInfoParts = array_filter([
            filled($student->birth_place) ? (string) $student->birth_place : null,
            $student->birth_date?->translatedFormat('d F Y'),
        ]);

        return [
            'nim' => (string) ($student->nim ?: '-'),
            'full_name' => (string) $student->full_name,
            'faculty' => (string) ($student->studyProgram?->faculty?->name ?? '-'),
            'study_program' => (string) ($student->studyProgram?->name ?? '-'),
            'degree_level' => (string) ($student->studyProgram?->degree_level ?? '-'),
            'entry_period' => (string) ($student->entryPeriod?->name ?? '-'),
            'advisor_name' => (string) ($student->advisorLecturer?->display_name ?? '-'),
            'birth_info' => $birthInfoParts !== [] ? implode(', ', $birthInfoParts) : '-',
            'status_label' => $student->status?->getLabel() ?? '-',
        ];
    }

    /**
     * Resolve institutional graduation predicate text from cumulative GPA.
     */
    private function resolveGraduationPredicate(float $gpa): string
    {
        if ($gpa >= 3.51) {
            return __('academic.pdf.transcript.predicates.cum_laude');
        }

        if ($gpa >= 3.01) {
            return __('academic.pdf.transcript.predicates.very_satisfactory');
        }

        if ($gpa >= 2.76) {
            return __('academic.pdf.transcript.predicates.satisfactory');
        }

        return __('academic.pdf.transcript.predicates.pass');
    }

    /**
     * Convert a configured campus logo path to an inline base64 data URI for reliable DomPDF rendering.
     */
    private function resolveLogoDataUri(?string $logoPath): ?string
    {
        if (blank($logoPath)) {
            return null;
        }

        $relativePath = ltrim((string) $logoPath, '/\\');
        $candidates = [
            storage_path('app/public/'.$relativePath),
            public_path('storage/'.$relativePath),
            public_path($relativePath),
        ];

        foreach ($candidates as $path) {
            if (File::exists($path) && File::isFile($path)) {
                $mime = File::mimeType($path) ?: 'image/png';
                $contents = File::get($path);

                return sprintf('data:%s;base64,%s', $mime, base64_encode($contents));
            }
        }

        return null;
    }
}
