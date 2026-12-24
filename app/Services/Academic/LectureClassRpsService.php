<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseEvaluationComponent;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseLecturer;
use App\Models\Academic\CourseRps;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Settings\CampusSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * View-model builder for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah > RPS
 * (ViewLectureClassRps) and its printable A4 report (LectureClassRpsPrintController / rep-rps).
 *
 * Reuses existing canonical Course (`academic_courses`) and CourseRps (`course_rps`) columns
 * (`objectives`, `learning_materials`, `document_path`, `document_original_filename`,
 * `description_id`, `primary_references`, `secondary_references`, `software_media`,
 * `hardware_media`, `compiled_date`) with zero duplicate schema columns and zero @php in Blade.
 */
class LectureClassRpsService
{
    public function __construct(
        private readonly UniversityProfileSyncService $universityProfileSyncService,
    ) {}

    /**
     * Build the read-only summary payload for ViewLectureClassRps using live CourseRps columns.
     *
     * @return array{
     *     general_instructional_objective_html: ?HtmlString,
     *     learning_materials_html: ?HtmlString,
     *     has_objective: bool,
     *     has_learning_materials: bool,
     *     rps_document_path: ?string,
     *     rps_document_url: ?string,
     *     rps_document_name: ?string
     * }
     */
    public function buildSummaryViewData(LectureClass $class): array
    {
        $class->loadMissing('course.rps');

        $rps = $class->course?->rps;

        $objectiveHtml = $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->objectives : null);
        $materialsHtml = $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->learning_materials : null);
        $documentPath = $rps instanceof CourseRps && filled($rps->document_path)
            ? trim((string) $rps->document_path)
            : null;
        $documentUrl = $rps instanceof CourseRps ? $rps->document_url : null;
        $documentName = $rps instanceof CourseRps ? $rps->document_display_name : null;

        return [
            'general_instructional_objective_html' => $objectiveHtml,
            'learning_materials_html' => $materialsHtml,
            'has_objective' => $objectiveHtml !== null,
            'has_learning_materials' => $materialsHtml !== null,
            'rps_document_path' => $documentPath,
            'rps_document_url' => $documentUrl,
            'rps_document_name' => $documentName,
        ];
    }

    /**
     * Build the complete logic-free A4 printable RPS payload for resources/views/academic/reports/rep_rps.blade.php.
     *
     * @return array<string, mixed>
     */
    public function buildPrintableRpsData(LectureClass $class, ?User $printedBy = null): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram.faculty',
            'course.studyProgram.faculty',
            'course.courseGroup',
            'course.coordinator',
            'course.rps',
            'course.cpls',
            'course.cpmks',
            'course.prerequisites',
            'course.courseLecturers.employee',
            'course.learningPlans.cpmks',
            'course.learningPlans.meetingType',
            'course.evaluationComponents.gradeElement',
            'course.evaluationComponents.children.gradeElement',
            'lecturers.employee',
            'evaluationComponents.gradeElement',
        ]);

        $course = $class->course;
        $rps = $course instanceof Course ? $course->rps : null;
        $studyProgram = $class->studyProgram instanceof StudyProgram
            ? $class->studyProgram
            : ($course instanceof Course ? $course->studyProgram : null);

        if ($studyProgram instanceof StudyProgram) {
            $studyProgram->loadMissing('faculty');
        }

        $faculty = $studyProgram instanceof StudyProgram ? $studyProgram->faculty : null;
        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $campusSettings = app(CampusSettings::class);

        $logoUrl = $this->resolveLogoUrl($university->logo_path ?? $campusSettings->logo_path ?? null);
        $universityName = strtoupper(trim((string) ($university->name ?: $campusSettings->institution_name ?: 'UNIVERSITAS')));
        $facultyName = $faculty instanceof Faculty
            ? strtoupper(trim((string) $faculty->name))
            : strtoupper(__('academic.class_data.class_rps.print.default_faculty'));
        $studyProgramLabel = $studyProgram instanceof StudyProgram
            ? strtoupper(trim(sprintf('%s %s', (string) ($studyProgram->degree_level ?? ''), (string) $studyProgram->name)))
            : '-';

        $curriculumCourse = $this->resolveCurriculumCourse($class);
        $semester = $curriculumCourse instanceof StudyProgramCurriculumCourse
            ? (string) $curriculumCourse->semester
            : ($course instanceof Course && $course->default_semester !== null
                ? (string) $course->default_semester
                : '-');

        $courseGroupName = '-';
        if ($course instanceof Course) {
            if (filled($course->courseGroup?->name)) {
                $courseGroupName = (string) $course->courseGroup->name;
            } elseif (filled($course->course_cluster)) {
                $courseGroupName = (string) $course->course_cluster;
            }
        }

        $creditsDisplay = $this->formatCreditsDisplay($course);
        $compiledDate = $rps instanceof CourseRps && $rps->compiled_date !== null
            ? $rps->compiled_date->copy()->locale('id')->translatedFormat('d F Y')
            : '';

        $coordinatorName = $this->resolveCoordinatorName($class, $course);
        $headOfProgramName = $studyProgram instanceof StudyProgram && filled($studyProgram->head_of_program_name)
            ? trim((string) $studyProgram->head_of_program_name)
            : '';

        $cpls = $this->resolveCpls($class, $course);
        $cpmks = $this->resolveCpmks($course);
        $lecturers = $this->resolveLecturers($class, $course);
        $prerequisites = $this->resolvePrerequisites($curriculumCourse, $course);
        $learningPlans = $this->resolveLearningPlans($course);
        [$evaluationPlans, $evaluationTotalFormatted] = $this->resolveEvaluationPlans($class, $course);

        $actor = $printedBy ?? Auth::user();
        $printedByName = $actor instanceof User && filled($actor->name)
            ? (string) $actor->name
            : __('academic.class_data.class_rps.print.default_printer');
        $printedAt = now()
            ->timezone('Asia/Jakarta')
            ->locale(app()->getLocale())
            ->translatedFormat('d F Y, H:i').' WIB';

        return [
            'document_title' => __('academic.class_data.class_rps.print.page_title'),
            'logo_url' => $logoUrl,
            'faculty_name' => $facultyName,
            'university_name' => $universityName,
            'study_program_label' => $studyProgramLabel,
            'course_name' => $course instanceof Course ? (string) $course->name : '-',
            'course_name_en' => $course instanceof Course && filled($course->name_en) ? (string) $course->name_en : null,
            'course_code' => $course instanceof Course ? (string) $course->code : '-',
            'course_group_name' => $courseGroupName,
            'credits' => $creditsDisplay,
            'semester' => $semester,
            'compiled_date' => $compiledDate,
            'coordinator_name' => $coordinatorName,
            'head_of_program_name' => $headOfProgramName,
            'cpls' => $cpls,
            'cpmks' => $cpmks,
            'short_description' => $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->description_id : null),
            'study_materials' => $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->learning_materials : null),
            'primary_references' => $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->primary_references : null),
            'supporting_references' => $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->secondary_references : null),
            'software_media' => $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->software_media : null),
            'hardware_media' => $this->sanitizeOptionalHtml($rps instanceof CourseRps ? $rps->hardware_media : null),
            'lecturers' => $lecturers,
            'prerequisites' => $prerequisites,
            'learning_plans' => $learningPlans,
            'evaluation_plans' => $evaluationPlans,
            'evaluation_total_formatted' => $evaluationTotalFormatted,
            'printed_by' => $printedByName,
            'printed_at' => $printedAt,
            'printed_footer' => __('academic.class_data.class_rps.print.printed_footer', [
                'user' => $printedByName,
                'time' => $printedAt,
            ]),
        ];
    }

    /**
     * Resolve a safe public-disk logo URL only when the file physically exists.
     */
    public function resolveLogoUrl(?string $logoPath): ?string
    {
        $path = trim((string) ($logoPath ?? ''));

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Sanitize optional HTML content into an HtmlString or return null when visually blank.
     */
    public function sanitizeOptionalHtml(?string $raw): ?HtmlString
    {
        $trimmed = trim((string) ($raw ?? ''));

        if ($trimmed === '' || trim(strip_tags($trimmed)) === '') {
            return null;
        }

        return str($trimmed)->sanitizeHtml()->toHtmlString();
    }

    /**
     * Locate the StudyProgramCurriculumCourse row matching the class's study program, curriculum year, and course.
     */
    public function resolveCurriculumCourse(LectureClass $class): ?StudyProgramCurriculumCourse
    {
        $curriculumId = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', (int) $class->study_program_id)
            ->where('curriculum_year', (string) $class->curriculum_year)
            ->value('id');

        if ($curriculumId === null) {
            return null;
        }

        return StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', (int) $curriculumId)
            ->where('course_id', (int) $class->course_id)
            ->with('prerequisites')
            ->first();
    }

    /**
     * Format course credits with T/P/PL/S breakdown when present.
     */
    public function formatCreditsDisplay(?Course $course): string
    {
        if (! $course instanceof Course) {
            return '-';
        }

        $total = $course->formatted_credits;
        $parts = [];

        if ((float) ($course->sks_face_to_face ?? 0) > 0) {
            $parts[] = 'T: '.Course::formatDecimalNumber($course->sks_face_to_face);
        }

        if ((float) ($course->sks_practicum ?? 0) > 0) {
            $parts[] = 'P: '.Course::formatDecimalNumber($course->sks_practicum);
        }

        if ((float) ($course->sks_field_practice ?? 0) > 0) {
            $parts[] = 'PL: '.Course::formatDecimalNumber($course->sks_field_practice);
        }

        if ((float) ($course->sks_simulation ?? 0) > 0) {
            $parts[] = 'S: '.Course::formatDecimalNumber($course->sks_simulation);
        }

        return $parts !== []
            ? sprintf('%s (%s)', $total, implode(', ', $parts))
            : $total;
    }

    /**
     * Resolve course coordinator name, falling back to the primary class lecturer.
     */
    public function resolveCoordinatorName(LectureClass $class, ?Course $course): string
    {
        if ($course instanceof Course && $course->coordinator instanceof Employee) {
            return trim((string) ($course->coordinator->full_name_with_titles ?: $course->coordinator->full_name));
        }

        $primaryLecturer = $class->lecturers->firstWhere('is_primary', true)
            ?? $class->lecturers->first();

        if ($primaryLecturer instanceof LectureClassLecturer && $primaryLecturer->employee instanceof Employee) {
            return trim((string) ($primaryLecturer->employee->full_name_with_titles ?: $primaryLecturer->employee->full_name));
        }

        return '';
    }

    /**
     * Resolve mapped CPL-PRODI rows for the course, prioritizing matching study program and curriculum year.
     *
     * @return list<array{code: string, description_id: string}>
     */
    public function resolveCpls(LectureClass $class, ?Course $course): array
    {
        if (! $course instanceof Course) {
            return [];
        }

        $matched = $course->cpls->filter(
            static fn (StudyProgramCpl $cpl): bool => (int) $cpl->study_program_id === (int) $class->study_program_id
                && (string) $cpl->curriculum_year === (string) $class->curriculum_year,
        );

        $source = $matched->isNotEmpty() ? $matched : $course->cpls;

        return $source
            ->map(static fn (StudyProgramCpl $cpl): array => [
                'code' => (string) $cpl->code,
                'description_id' => (string) $cpl->description_id,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve Course CPMK rows ordered by sort_order and code.
     *
     * @return list<array{code: string, description_id: string}>
     */
    public function resolveCpmks(?Course $course): array
    {
        if (! $course instanceof Course) {
            return [];
        }

        return $course->cpmks
            ->map(static fn (CourseCpmk $cpmk): array => [
                'code' => (string) $cpmk->code,
                'description_id' => (string) $cpmk->description_id,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve formatted lecturer list ("{nip} - {name}") from class lecturers (fallback course lecturers).
     *
     * @return list<string>
     */
    public function resolveLecturers(LectureClass $class, ?Course $course): array
    {
        $items = $class->lecturers
            ->map(static fn (LectureClassLecturer $assignment): string => $assignment->employee_display_label)
            ->filter(static fn (string $label): bool => $label !== '' && $label !== '-')
            ->values()
            ->all();

        if ($items !== [] || ! $course instanceof Course) {
            return $items;
        }

        return $course->courseLecturers
            ->map(static function (CourseLecturer $assignment): string {
                $employee = $assignment->employee;

                if (! $employee instanceof Employee) {
                    return '';
                }

                $identifier = filled($employee->nip)
                    ? (string) $employee->nip
                    : (filled($employee->nidn) ? (string) $employee->nidn : '-');

                return sprintf('%s - %s', $identifier, $employee->full_name_with_titles ?: $employee->full_name);
            })
            ->filter(static fn (string $label): bool => $label !== '')
            ->values()
            ->all();
    }

    /**
     * Resolve prerequisite course labels ("{code} - {name}") from curriculum prerequisites or course prerequisites.
     *
     * @return list<string>
     */
    public function resolvePrerequisites(?StudyProgramCurriculumCourse $curriculumCourse, ?Course $course): array
    {
        if ($curriculumCourse instanceof StudyProgramCurriculumCourse && $curriculumCourse->prerequisites->isNotEmpty()) {
            return $curriculumCourse->prerequisites
                ->map(static fn (Course $prereq): string => sprintf('%s - %s', $prereq->code, $prereq->name))
                ->values()
                ->all();
        }

        if (! $course instanceof Course) {
            return [];
        }

        return $course->prerequisites
            ->map(static fn (Course $prereq): string => sprintf('%s - %s', $prereq->code, $prereq->name))
            ->values()
            ->all();
    }

    /**
     * Resolve ordered 8-column weekly learning plan rows from course_learning_plans.
     *
     * @return list<array{
     *     week: int,
     *     meeting_type: ?string,
     *     cpmk_sub_cpmk: list<array{code: string, description: string}>,
     *     indicator: ?HtmlString,
     *     criteria_form: ?HtmlString,
     *     offline_method: ?HtmlString,
     *     online_method: ?HtmlString,
     *     materials_references: ?HtmlString,
     *     weight_pct: string
     * }>
     */
    public function resolveLearningPlans(?Course $course): array
    {
        if (! $course instanceof Course) {
            return [];
        }

        return $course->learningPlans
            ->map(fn (CourseLearningPlan $plan): array => [
                'week' => (int) $plan->session_number,
                'meeting_type' => $plan->meetingType?->name,
                'cpmk_sub_cpmk' => $plan->cpmks
                    ->map(static fn (CourseCpmk $cpmk): array => [
                        'code' => (string) $cpmk->code,
                        'description' => (string) $cpmk->description_id,
                    ])
                    ->values()
                    ->all(),
                'indicator' => $this->sanitizeOptionalHtml($plan->assessment_indicator),
                'criteria_form' => $this->sanitizeOptionalHtml($plan->assessment_criteria),
                'offline_method' => $this->sanitizeOptionalHtml($plan->offline_method),
                'online_method' => $this->sanitizeOptionalHtml($plan->online_method),
                'materials_references' => $this->sanitizeOptionalHtml($plan->material_id),
                'weight_pct' => $plan->formatted_weight !== null ? $plan->formatted_weight.'%' : '-',
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve evaluation plan rows from lecture_class_evaluation_components,
     * falling back to course_evaluation_components when the class has none configured.
     *
     * @return array{
     *     0: list<array{element_name: string, method_label: string, weight_formatted: string, is_child: bool}>,
     *     1: string
     * }
     */
    public function resolveEvaluationPlans(LectureClass $class, ?Course $course): array
    {
        $rows = [];
        $total = 0.0;

        if ($class->evaluationComponents->isNotEmpty()) {
            foreach ($class->evaluationComponents as $component) {
                if (! $component instanceof LectureClassEvaluationComponent) {
                    continue;
                }

                $weight = round((float) $component->weight, 2);
                $total = round($total + $weight, 2);

                $rows[] = [
                    'element_name' => (string) ($component->gradeElement?->name ?? '-'),
                    'method_label' => CourseEvaluationService::resolveEvaluationTypeLabel($component->evaluation_type_code),
                    'weight_formatted' => number_format($weight, 2, '.', '').'%',
                    'is_child' => false,
                ];
            }

            return [$rows, number_format($total, 2, '.', '').'%'];
        }

        if ($course instanceof Course && $course->evaluationComponents->isNotEmpty()) {
            foreach ($course->evaluationComponents as $component) {
                if (! $component instanceof CourseEvaluationComponent) {
                    continue;
                }

                $hasChildren = $component->children->isNotEmpty();
                $effectiveWeight = $hasChildren
                    ? round((float) $component->children->sum('weight'), 2)
                    : round((float) $component->weight, 2);

                $total = round($total + $effectiveWeight, 2);

                $rows[] = [
                    'element_name' => $component->display_name,
                    'method_label' => CourseEvaluationService::resolveEvaluationTypeLabel($component->evaluation_type_code),
                    'weight_formatted' => number_format($effectiveWeight, 2, '.', '').'%',
                    'is_child' => false,
                ];

                foreach ($component->children as $child) {
                    $childTypeCode = filled($child->evaluation_type_code)
                        ? (string) $child->evaluation_type_code
                        : $component->evaluation_type_code;

                    $rows[] = [
                        'element_name' => $child->display_name,
                        'method_label' => CourseEvaluationService::resolveEvaluationTypeLabel($childTypeCode),
                        'weight_formatted' => number_format((float) $child->weight, 2, '.', '').'%',
                        'is_child' => true,
                    ];
                }
            }
        }

        return [$rows, number_format($total, 2, '.', '').'%'];
    }
}
