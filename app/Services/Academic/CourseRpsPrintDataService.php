<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseRps;
use App\Models\Academic\Employee;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Illuminate\Support\Facades\Storage;

/**
 * Reusable printable RPS ViewModel builder shared by single-course Laporan RPS Mata Kuliah (rep-rps)
 * and batch curriculum Silabus MK (rep-silabus), ensuring zero duplication and zero @php in Blade.
 */
class CourseRpsPrintDataService
{
    public function __construct(
        private readonly CourseCatalogService $courseCatalogService,
        private readonly UniversityProfileSyncService $universityProfileSyncService,
    ) {}

    /**
     * Build the complete logic-free RPS sheet payload for a single course.
     *
     * @param  list<string>|null  $prerequisiteLabels  Explicit prerequisite labels (e.g. from StudyProgramCurriculumCourse); null falls back to Course::prerequisites.
     * @return array<string, mixed>
     */
    public function buildForCourse(
        Course $course,
        ?int $overrideSemester = null,
        ?array $prerequisiteLabels = null,
        ?StudyProgram $fallbackStudyProgram = null,
    ): array {
        $course->loadMissing([
            'studyProgram.faculty',
            'courseType',
            'courseGroup',
            'coordinator',
            'rpsDevelopers.employee',
            'courseLecturers.employee',
            'cpls',
            'cpmks',
            'rps',
            'prerequisites',
            'learningPlans.cpmks',
            'learningPlans.meetingType',
            'evaluationComponents.gradeElement',
            'evaluationComponents.children.gradeElement',
        ]);

        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $campusSettings = app(CampusSettings::class);
        $studyProgram = $course->studyProgram instanceof StudyProgram
            ? $course->studyProgram
            : $fallbackStudyProgram;

        if ($studyProgram instanceof StudyProgram) {
            $studyProgram->loadMissing('faculty');
        }

        $faculty = $studyProgram instanceof StudyProgram ? $studyProgram->faculty : null;
        $rps = $course->rps;

        $logoUrl = $this->resolveLogoUrl($university->logo_path ?? $campusSettings->logo_path ?? null);

        $universityName = strtoupper(trim((string) ($university->name ?: $campusSettings->institution_name ?: 'UNIVERSITAS')));
        $facultyName = $faculty instanceof Faculty
            ? strtoupper(trim((string) $faculty->name))
            : strtoupper(__('academic.curriculum_management.courses.print.default_faculty'));
        $studyProgramName = $studyProgram instanceof StudyProgram
            ? strtoupper(trim((string) $studyProgram->formatted_name))
            : '-';

        $creditsTotal = $course->formatted_credits;
        $creditsBreakdownParts = [];

        if ((float) ($course->sks_face_to_face ?? 0) > 0) {
            $creditsBreakdownParts[] = __('academic.curriculum_management.courses.print.sks_t_short', [
                'value' => Course::formatDecimalNumber($course->sks_face_to_face),
            ]);
        }

        if ((float) ($course->sks_practicum ?? 0) > 0) {
            $creditsBreakdownParts[] = __('academic.curriculum_management.courses.print.sks_p_short', [
                'value' => Course::formatDecimalNumber($course->sks_practicum),
            ]);
        }

        if ((float) ($course->sks_field_practice ?? 0) > 0) {
            $creditsBreakdownParts[] = __('academic.curriculum_management.courses.print.sks_pl_short', [
                'value' => Course::formatDecimalNumber($course->sks_field_practice),
            ]);
        }

        if ((float) ($course->sks_simulation ?? 0) > 0) {
            $creditsBreakdownParts[] = __('academic.curriculum_management.courses.print.sks_s_short', [
                'value' => Course::formatDecimalNumber($course->sks_simulation),
            ]);
        }

        $creditsDisplay = $creditsBreakdownParts !== []
            ? sprintf('%s SKS (%s)', $creditsTotal, implode(', ', $creditsBreakdownParts))
            : sprintf('%s SKS', $creditsTotal);

        $compiledDate = $rps instanceof CourseRps && $rps->compiled_date !== null
            ? $rps->compiled_date->locale('id')->translatedFormat('d F Y')
            : '-';

        $coordinatorName = $course->coordinator instanceof Employee
            ? trim((string) ($course->coordinator->full_name_with_titles ?: $course->coordinator->full_name))
            : '-';

        $coordinatorNip = $course->coordinator instanceof Employee
            ? trim((string) ($course->coordinator->nip ?: $course->coordinator->nidn ?: ''))
            : '';

        $headOfProgramName = $studyProgram instanceof StudyProgram && filled($studyProgram->head_of_program_name)
            ? trim((string) $studyProgram->head_of_program_name)
            : '-';

        $cpls = $course->cpls
            ->map(static fn (StudyProgramCpl $cpl): array => [
                'code' => (string) $cpl->code,
                'description_id' => (string) $cpl->description_id,
                'description_en' => filled($cpl->description_en) ? (string) $cpl->description_en : null,
            ])
            ->values()
            ->all();

        $cpmks = $course->cpmks
            ->map(static fn (CourseCpmk $cpmk): array => [
                'code' => (string) $cpmk->code,
                'description_id' => (string) $cpmk->description_id,
                'description_en' => filled($cpmk->description_en) ? (string) $cpmk->description_en : null,
            ])
            ->values()
            ->all();

        $prerequisites = $prerequisiteLabels !== null
            ? array_values(array_filter(
                array_map(static fn (string $label): string => trim($label), $prerequisiteLabels),
                static fn (string $label): bool => $label !== '',
            ))
            : $course->prerequisites
                ->map(static fn (Course $prereq): string => sprintf('%s - %s', $prereq->code, $prereq->name))
                ->values()
                ->all();

        $learningPlans = $course->learningPlans
            ->map(static fn (CourseLearningPlan $plan): array => [
                'session_number' => (int) $plan->session_number,
                'meeting_type' => $plan->meetingType?->name,
                'cpmks' => $plan->cpmks
                    ->map(static fn (CourseCpmk $cpmk): array => [
                        'code' => (string) $cpmk->code,
                        'description_id' => (string) $cpmk->description_id,
                    ])
                    ->values()
                    ->all(),
                'assessment_indicator' => filled($plan->assessment_indicator) ? (string) $plan->assessment_indicator : null,
                'assessment_criteria' => filled($plan->assessment_criteria) ? (string) $plan->assessment_criteria : null,
                'offline_method' => filled($plan->offline_method) ? (string) $plan->offline_method : null,
                'online_method' => filled($plan->online_method) ? (string) $plan->online_method : null,
                'material_id' => filled($plan->material_id) ? (string) $plan->material_id : null,
                'material_en' => filled($plan->material_en) ? (string) $plan->material_en : null,
                'assessment_weight' => $plan->formatted_weight,
            ])
            ->values()
            ->all();

        $evaluationRows = [];
        $evaluationTotal = 0.0;

        foreach ($course->evaluationComponents as $component) {
            $hasChildren = $component->children->isNotEmpty();
            $effectiveWeight = $hasChildren
                ? round((float) $component->children->sum('weight'), 2)
                : round((float) $component->weight, 2);

            $evaluationTotal = round($evaluationTotal + $effectiveWeight, 2);

            $evaluationRows[] = [
                'is_child' => false,
                'grade_element' => $component->display_name,
                'evaluation_method' => CourseEvaluationService::resolveEvaluationTypeLabel($component->evaluation_type_code),
                'total' => number_format($effectiveWeight, 2, '.', ''),
            ];

            foreach ($component->children as $child) {
                $childTypeCode = filled($child->evaluation_type_code)
                    ? (string) $child->evaluation_type_code
                    : $component->evaluation_type_code;

                $evaluationRows[] = [
                    'is_child' => true,
                    'grade_element' => $child->display_name,
                    'evaluation_method' => CourseEvaluationService::resolveEvaluationTypeLabel($childTypeCode),
                    'total' => number_format((float) $child->weight, 2, '.', ''),
                ];
            }
        }

        $semesterDisplay = $overrideSemester !== null
            ? (string) $overrideSemester
            : ($course->default_semester !== null ? (string) $course->default_semester : '-');

        return [
            'document_title' => __('academic.curriculum_management.courses.print.page_title', [
                'code' => $course->code,
                'name' => $course->name,
            ]),
            'logo_url' => $logoUrl,
            'university_name' => $universityName,
            'faculty_name' => $facultyName,
            'study_program_name' => $studyProgramName,
            'course_name' => (string) $course->name,
            'course_name_en' => filled($course->name_en) ? (string) $course->name_en : null,
            'course_code' => (string) $course->code,
            'curriculum_year' => $course->curriculum_year_label,
            'course_cluster' => filled($course->course_cluster) ? (string) $course->course_cluster : '-',
            'credits_display' => $creditsDisplay,
            'semester_display' => $semesterDisplay,
            'compiled_date' => $compiledDate,
            'rps_version' => $rps instanceof CourseRps && filled($rps->rps_version) ? (string) $rps->rps_version : null,
            'coordinator_name' => $coordinatorName,
            'coordinator_nip' => $coordinatorNip !== '' ? $coordinatorNip : null,
            'head_of_program_name' => $headOfProgramName,
            'rps_developers' => $this->courseCatalogService->resolveCourseRpsDevelopersDisplay($course),
            'lecturers' => $this->courseCatalogService->resolveCourseLecturersDisplay($course),
            'prerequisites' => $prerequisites,
            'cpls' => $cpls,
            'cpmks' => $cpmks,
            'learning_plans' => $learningPlans,
            'evaluation_rows' => $evaluationRows,
            'evaluation_total' => number_format($evaluationTotal, 2, '.', ''),
            'description_id' => $rps instanceof CourseRps && filled($rps->description_id) ? (string) $rps->description_id : null,
            'description_en' => $rps instanceof CourseRps && filled($rps->description_en) ? (string) $rps->description_en : null,
            'objectives' => $rps instanceof CourseRps && filled($rps->objectives) ? (string) $rps->objectives : null,
            'learning_materials' => $rps instanceof CourseRps && filled($rps->learning_materials) ? (string) $rps->learning_materials : null,
            'primary_references' => $rps instanceof CourseRps && filled($rps->primary_references) ? (string) $rps->primary_references : null,
            'secondary_references' => $rps instanceof CourseRps && filled($rps->secondary_references) ? (string) $rps->secondary_references : null,
            'software_media' => $rps instanceof CourseRps && filled($rps->software_media) ? (string) $rps->software_media : null,
            'hardware_media' => $rps instanceof CourseRps && filled($rps->hardware_media) ? (string) $rps->hardware_media : null,
            'labels' => [
                'print_button' => __('academic.curriculum_management.courses.print.print_button'),
                'rps_heading' => __('academic.curriculum_management.courses.print.rps_heading'),
                'course' => __('academic.curriculum_management.courses.print.course'),
                'code' => __('academic.curriculum_management.courses.print.code'),
                'cluster' => __('academic.curriculum_management.courses.print.cluster'),
                'credits' => __('academic.curriculum_management.courses.print.credits'),
                'semester' => __('academic.curriculum_management.courses.print.semester'),
                'compiled_date' => __('academic.curriculum_management.courses.print.compiled_date'),
                'authorization' => __('academic.curriculum_management.courses.print.authorization'),
                'coordinator' => __('academic.curriculum_management.courses.print.coordinator'),
                'head_of_program' => __('academic.curriculum_management.courses.print.head_of_program'),
                'learning_outcomes' => __('academic.curriculum_management.courses.print.learning_outcomes'),
                'cpl_heading' => __('academic.curriculum_management.courses.print.cpl_heading'),
                'cpmk_heading' => __('academic.curriculum_management.courses.print.cpmk_heading'),
                'short_description' => __('academic.curriculum_management.courses.print.short_description'),
                'objectives' => __('academic.curriculum_management.courses.print.objectives'),
                'study_materials' => __('academic.curriculum_management.courses.print.study_materials'),
                'references' => __('academic.curriculum_management.courses.print.references'),
                'primary_ref' => __('academic.curriculum_management.courses.print.primary_ref'),
                'secondary_ref' => __('academic.curriculum_management.courses.print.secondary_ref'),
                'learning_media' => __('academic.curriculum_management.courses.print.learning_media'),
                'software' => __('academic.curriculum_management.courses.print.software'),
                'hardware' => __('academic.curriculum_management.courses.print.hardware'),
                'lecturers' => __('academic.curriculum_management.courses.print.lecturers'),
                'prerequisites' => __('academic.curriculum_management.courses.print.prerequisites'),
                'learning_plan_heading' => __('academic.curriculum_management.courses.print.learning_plan_heading'),
                'lp_col_1' => __('academic.curriculum_management.courses.print.lp_col_1'),
                'lp_col_2' => __('academic.curriculum_management.courses.print.lp_col_2'),
                'lp_col_3' => __('academic.curriculum_management.courses.print.lp_col_3'),
                'lp_col_4' => __('academic.curriculum_management.courses.print.lp_col_4'),
                'lp_col_5' => __('academic.curriculum_management.courses.print.lp_col_5'),
                'lp_col_6' => __('academic.curriculum_management.courses.print.lp_col_6'),
                'lp_col_7' => __('academic.curriculum_management.courses.print.lp_col_7'),
                'lp_col_8' => __('academic.curriculum_management.courses.print.lp_col_8'),
                'evaluation_plan_heading' => __('academic.curriculum_management.courses.print.evaluation_plan_heading'),
                'eval_component' => __('academic.curriculum_management.courses.print.eval_component'),
                'eval_method' => __('academic.curriculum_management.courses.print.eval_method'),
                'eval_total' => __('academic.curriculum_management.courses.print.eval_total'),
                'eval_total_percentage' => __('academic.curriculum_management.courses.print.eval_total_percentage'),
                'no_data' => __('academic.curriculum_management.courses.print.no_data'),
            ],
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
}
