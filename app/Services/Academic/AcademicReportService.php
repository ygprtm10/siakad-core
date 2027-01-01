<?php

namespace App\Services\Academic;

use App\Enums\FinalProjectStatus;
use App\Enums\StudentStatusCode;
use App\Filament\Academic\Pages\CourseReportPage;
use App\Filament\Academic\Pages\Reports\AdvisingJournalReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorDistributionReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorStudentsReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceFillReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\AttendancePercentageReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceRecapReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceSheetReportPage;
use App\Filament\Academic\Pages\Reports\ClassJournalReportPage;
use App\Filament\Academic\Pages\Reports\CollectiveKhsReportPage;
use App\Filament\Academic\Pages\Reports\CoursePeriodGradesReportPage;
use App\Filament\Academic\Pages\Reports\CourseSyllabusReportPage;
use App\Filament\Academic\Pages\Reports\DropoutRiskReportPage;
use App\Filament\Academic\Pages\Reports\EdomRecapReportPage;
use App\Filament\Academic\Pages\Reports\ExamBlockedStudentsReportPage;
use App\Filament\Academic\Pages\Reports\ExamCardReportPage;
use App\Filament\Academic\Pages\Reports\ExamMinutesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisExamGradesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisExamScheduleReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisMinutesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisStudentRecapReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisSupervisionReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisTotalStudentsReportPage;
use App\Filament\Academic\Pages\Reports\GpaRankingReportPage;
use App\Filament\Academic\Pages\Reports\GpaRecapReportPage;
use App\Filament\Academic\Pages\Reports\GradeConversionReportPage;
use App\Filament\Academic\Pages\Reports\GradeDistributionReportPage;
use App\Filament\Academic\Pages\Reports\GradeLockReportPage;
use App\Filament\Academic\Pages\Reports\GraduationBookReportPage;
use App\Filament\Academic\Pages\Reports\GraduationYudisiumListReportPage;
use App\Filament\Academic\Pages\Reports\KhsReportPage;
use App\Filament\Academic\Pages\Reports\KknGradeReportPage;
use App\Filament\Academic\Pages\Reports\KrsDistributionReportPage;
use App\Filament\Academic\Pages\Reports\KrsRecapReportPage;
use App\Filament\Academic\Pages\Reports\KrsReportPage;
use App\Filament\Academic\Pages\Reports\KrsStatusReportPage;
use App\Filament\Academic\Pages\Reports\LectureGradesReportPage;
use App\Filament\Academic\Pages\Reports\LecturerAttendanceFillReportPage;
use App\Filament\Academic\Pages\Reports\LecturerAttendanceRecapReportPage;
use App\Filament\Academic\Pages\Reports\LecturerBiodataCompletenessReportPage;
use App\Filament\Academic\Pages\Reports\LecturerEdomReportPage;
use App\Filament\Academic\Pages\Reports\LecturerHonorariumReportPage;
use App\Filament\Academic\Pages\Reports\LecturerListReportPage;
use App\Filament\Academic\Pages\Reports\LecturerRatioReportPage;
use App\Filament\Academic\Pages\Reports\LecturerScheduleRecapReportPage;
use App\Filament\Academic\Pages\Reports\LecturerSemesterScheduleReportPage;
use App\Filament\Academic\Pages\Reports\LecturerTeachingSkReportPage;
use App\Filament\Academic\Pages\Reports\LecturerTeachingSksRecapReportPage;
use App\Filament\Academic\Pages\Reports\ManualReportPage;
use App\Filament\Academic\Pages\Reports\ProposalExamScoresReportPage;
use App\Filament\Academic\Pages\Reports\ProposalRequirementMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnaireRecapReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnaireReportPage;
use App\Filament\Academic\Pages\Reports\RepeatingCoursesReportPage;
use App\Filament\Academic\Pages\Reports\SemesterScheduleReportPage;
use App\Filament\Academic\Pages\Reports\StudentBlocksReportPage;
use App\Filament\Academic\Pages\Reports\StudentCardReportPage;
use App\Filament\Academic\Pages\Reports\StudentCertificateReportPage;
use App\Filament\Academic\Pages\Reports\StudentCountByStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentCurriculumReportPage;
use App\Filament\Academic\Pages\Reports\StudentDiplomaReportPage;
use App\Filament\Academic\Pages\Reports\StudentGpaReportPage;
use App\Filament\Academic\Pages\Reports\StudentGradesReportPage;
use App\Filament\Academic\Pages\Reports\StudentListReportPage;
use App\Filament\Academic\Pages\Reports\StudentSemesterStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\StudyDurationReportPage;
use App\Filament\Academic\Pages\Reports\StudyProgramCurriculumReportPage;
use App\Filament\Academic\Pages\Reports\TemporaryTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\ThesisAdvisorRecapReportPage;
use App\Filament\Academic\Pages\Reports\ThesisAdvisorSkReportPage;
use App\Filament\Academic\Pages\Reports\ThesisExaminerSkReportPage;
use App\Filament\Academic\Pages\Reports\ThesisLecturerDistributionReportPage;
use App\Filament\Academic\Pages\Reports\ThesisProposalListReportPage;
use App\Filament\Academic\Pages\Reports\ThesisProposalMinutesReportPage;
use App\Filament\Academic\Pages\Reports\ThesisRequirementMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\TransferStudentsReportPage;
use App\Filament\Academic\Pages\Reports\YudisiumListReportPage;
use App\Models\Academic\AcademicAppSetting;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\AdvisorConsultation;
use App\Models\Academic\Course;
use App\Models\Academic\CourseEvaluationComponent;
use App\Models\Academic\CourseEvaluationReport;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseLecturer;
use App\Models\Academic\EdomCategory;
use App\Models\Academic\Employee;
use App\Models\Academic\FinalProject;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisExam;
use App\Models\Academic\FinalThesisExamExaminer;
use App\Models\Academic\FinalThesisExamRequirement;
use App\Models\Academic\FinalThesisMember;
use App\Models\Academic\FinalThesisRequirementCheck;
use App\Models\Academic\FinalThesisStage;
use App\Models\Academic\FinalThesisStageComposition;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Models\Academic\FinalThesisStageScore;
use App\Models\Academic\FinalThesisSupervision;
use App\Models\Academic\GraduationParticipant;
use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassExam;
use App\Models\Academic\LectureClassExamParticipant;
use App\Models\Academic\LectureClassGradeLog;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Academic\Lecturer;
use App\Models\Academic\LectureSession;
use App\Models\Academic\QuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Academic\ReportTemplate;
use App\Models\Academic\Student;
use App\Models\Academic\StudentConsultationNote;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Academic\TeachingSchedule;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalExamRequirement;
use App\Models\Academic\ThesisProposalRequirementCheck;
use App\Models\Academic\ThesisProposalScore;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Models\Academic\ThesisProposalSupervision;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Academic\UniversityProfile;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefCourseGroup;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\RefFunctionalPosition;
use App\Models\Reference\RefHonorRate;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefLecturerPredicate;
use App\Models\Reference\RefRankGrade;
use App\Models\Reference\RefStructuralPosition;
use App\Models\Reference\RefStudyConcentration;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Settings\AcademicSettings;
use App\Settings\CampusSettings;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

/**
 * Unified reusable report service for SIM Akademik Laporan > Laporan Manual
 * and Laporan > Mahasiswa (Daftar Hadir, KHS, KRS, Daftar Mahasiswa).
 *
 * All helper methods are public and return logic-free view models so every
 * Blade print template stays completely free of @php blocks.
 */
class AcademicReportService
{
    public function __construct(
        public readonly LectureClassService $classService,
        public readonly LectureClassBatchService $batchService,
        public readonly StudyProgramSettingService $unitSettingService,
        public readonly StudentTranscriptAndKhsService $transcriptAndKhsService,
        public readonly StudentAcademicProgressService $progressService,
    ) {}

    /**
     * Format options for report filter pages (HTML and PDF).
     *
     * @return array<string, string>
     */
    public static function formatOptions(): array
    {
        return [
            'html' => __('academic_reports.common.formats.html'),
            'pdf' => __('academic_reports.common.formats.pdf'),
        ];
    }

    /**
     * Paper orientation options.
     *
     * @return array<string, string>
     */
    public static function orientationOptions(): array
    {
        return [
            'landscape' => __('academic_reports.common.orientations.landscape'),
            'portrait' => __('academic_reports.common.orientations.portrait'),
        ];
    }

    /**
     * Students-per-page options for Daftar Hadir (5..30 + Semua).
     *
     * @return array<string, string>
     */
    public static function attendancePerPageOptions(): array
    {
        return [
            '5' => '5',
            '10' => '10',
            '15' => '15',
            '20' => '20',
            '25' => '25',
            '30' => '30',
            'all' => __('academic_reports.attendance.per_page_all'),
        ];
    }

    /**
     * Records-per-page options for Daftar Mahasiswa (10, 20, 30, 50, 100).
     *
     * @return array<string, string>
     */
    public static function studentListPerPageOptions(): array
    {
        return [
            '10' => '10',
            '20' => '20',
            '30' => '30',
            '50' => '50',
            '100' => '100',
        ];
    }

    /**
     * Special needs filter options for Daftar Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function specialNeedsFilterOptions(): array
    {
        return [
            'yes' => __('academic_reports.student_list.special_needs_options.yes'),
            'no' => __('academic_reports.student_list.special_needs_options.no'),
        ];
    }

    /**
     * Build shared institution KOP letterhead metadata including logo data URI,
     * contact details, city, signatory metadata, and authenticated print audit info.
     *
     * @return array{
     *     logo_url: ?string,
     *     logo_src: ?string,
     *     name: string,
     *     institution_name: string,
     *     subtitle: string,
     *     address: string,
     *     website: string,
     *     email: string,
     *     phone: string,
     *     contact: string,
     *     city: string,
     *     signatory: array{name: string, title: string, id_number: string},
     *     printed_by: string,
     *     printed_at: string
     * }
     */
    public function buildInstitutionKop(): array
    {
        $institutionName = config('app.name', 'SIAKAD Core');
        $subtitle = '';
        $address = '';
        $website = '';
        $email = '';
        $phone = '';
        $logoUrl = null;
        $logoSrc = null;
        $signatoryName = '';
        $signatoryTitle = '';
        $signatoryId = '';

        try {
            /** @var CampusSettings $campus */
            $campus = app(CampusSettings::class);
            $institutionName = (string) ($campus->letterhead_title ?: $campus->institution_name ?: $institutionName);
            $subtitle = (string) ($campus->letterhead_subtitle ?: $campus->foundation_name ?: '');
            $address = (string) ($campus->address ?: '');
            $website = (string) ($campus->website ?: '');
            $email = (string) ($campus->email ?: '');
            $phone = (string) ($campus->phone ?: '');
            $signatoryName = (string) ($campus->signatory_name ?: '');
            $signatoryTitle = (string) ($campus->signatory_title ?: '');
            $signatoryId = (string) ($campus->signatory_id_number ?: '');

            if (filled($campus->logo_path) && Storage::disk('public')->exists($campus->logo_path)) {
                $logoUrl = Storage::disk('public')->url($campus->logo_path);
                $logoSrc = $this->encodePublicImageDataUri((string) $campus->logo_path);
            }
        } catch (Throwable) {
            // Fall back safely when Spatie settings are unavailable in isolated tests.
        }

        if ($address === '' && Schema::hasTable('university_profiles')) {
            $profile = UniversityProfile::query()->first();
            if ($profile instanceof UniversityProfile) {
                $address = (string) ($profile->address ?: '');
                $website = $website !== '' ? $website : (string) ($profile->website ?: '');
                $email = $email !== '' ? $email : (string) ($profile->email ?: '');
                $phone = $phone !== '' ? $phone : (string) ($profile->phone ?: '');
            }
        }

        $user = Auth::user();
        $printedBy = $user instanceof User ? (string) $user->name : '-';
        $printedAt = now('Asia/Jakarta')
            ->locale(app()->getLocale())
            ->translatedFormat('j F Y, H:i').' WIB';

        return [
            'logo_url' => $logoUrl,
            'logo_src' => $logoSrc,
            'name' => $institutionName,
            'institution_name' => $institutionName,
            'subtitle' => $subtitle,
            'address' => $address,
            'website' => $website,
            'email' => $email,
            'phone' => $phone,
            'contact' => implode(' · ', array_filter([$phone, $email, $website])),
            'city' => $this->resolveInstitutionCity($address),
            'signatory' => [
                'name' => $signatoryName,
                'title' => $signatoryTitle,
                'id_number' => $signatoryId,
            ],
            'printed_by' => $printedBy,
            'printed_at' => $printedAt,
        ];
    }

    /**
     * Return active manual report template options from existing report_templates
     * (or extensible manual_reports / custom_reports tables if present).
     *
     * @return array<string, string>
     */
    public function getManualReportOptions(): array
    {
        if (Schema::hasTable('report_templates')) {
            return ReportTemplate::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(string) $id => (string) $name])
                ->all();
        }

        return [];
    }

    /**
     * Resolve a single manual report template payload for preview or printing.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildManualReportData(array $filters): array
    {
        $templateId = is_numeric($filters['template_id'] ?? null) ? (int) $filters['template_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $template = null;

        if ($templateId !== null && Schema::hasTable('report_templates')) {
            $record = ReportTemplate::query()
                ->where('is_active', true)
                ->find($templateId);

            if ($record instanceof ReportTemplate) {
                $template = [
                    'id' => (int) $record->getKey(),
                    'code' => (string) $record->code,
                    'name' => (string) $record->name,
                    'header_content' => (string) ($record->header_content ?? ''),
                    'opening_sentence' => (string) ($record->opening_sentence ?? ''),
                    'closing_sentence' => (string) ($record->closing_sentence ?? ''),
                ];
            }
        }

        return [
            'title' => $template !== null
                ? (string) $template['name']
                : __('academic_reports.manual_report.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $this->buildInstitutionKop(),
            'template' => $template,
            'back_url' => ManualReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'laporan-manual',
        ];
    }

    /**
     * Resolve root university id and display name without calling private helpers.
     *
     * @return array{id: int, name: string}
     */
    public function resolveUniversityNode(): array
    {
        if (Schema::hasTable('university_profiles')) {
            $profile = UniversityProfile::query()->orderBy('id')->first();
            if ($profile instanceof UniversityProfile) {
                return [
                    'id' => (int) $profile->getKey(),
                    'name' => (string) ($profile->name ?: config('app.name', 'SIAKAD Core')),
                ];
            }
        }

        $name = config('app.name', 'SIAKAD Core');
        try {
            $campusName = app(CampusSettings::class)->institution_name;
            if (filled($campusName)) {
                $name = (string) $campusName;
            }
        } catch (Throwable) {
            // Fall back safely.
        }

        return [
            'id' => 1,
            'name' => $name,
        ];
    }

    /**
     * Build hierarchical Unit/Prodi select options via StudyProgramSettingService unit keys.
     *
     * @return array<string, string>
     */
    public function getHierarchicalUnitOptions(): array
    {
        $options = [];
        $university = $this->resolveUniversityNode();
        $universityKey = StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            $university['id'],
        );
        $options[$universityKey] = $university['name'];

        if (! Schema::hasTable('ref_faculties') || ! Schema::hasTable('ref_study_programs')) {
            return $options;
        }

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->where('is_active', true)
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($faculties as $faculty) {
            $facultyKey = StudyProgramSettingService::buildUnitKey(
                AcademicUnitSetting::UNIT_TYPE_FACULTY,
                (int) $faculty->getKey(),
            );
            $options[$facultyKey] = '— '.(string) $faculty->name;

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $prodiKey = StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    (int) $program->getKey(),
                );
                $label = filled($program->degree_level)
                    ? sprintf('%s - %s', $program->degree_level, $program->name)
                    : (string) $program->name;
                $options[$prodiKey] = '—— '.$label;
            }
        }

        return $options;
    }

    /**
     * Resolve default root university unit key for hierarchical selects.
     */
    public function resolveDefaultUnitKey(): string
    {
        $university = $this->resolveUniversityNode();

        return StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            $university['id'],
        );
    }

    /**
     * Resolve leaf StudyProgram IDs from a StudyProgramSettingService unit key or numeric study program ID.
     *
     * @return list<int>
     */
    public function resolveStudyProgramIdsForUnit(?string $unitKey): array
    {
        if (blank($unitKey)) {
            return [];
        }

        $trimmed = trim((string) $unitKey);

        if (is_numeric($trimmed)) {
            return [(int) $trimmed];
        }

        return $this->batchService->resolveLeafStudyProgramIdsForUnitKey($trimmed);
    }

    /**
     * Resolve human-readable label for a StudyProgramSettingService unit key or study program ID.
     */
    public function resolveUnitDisplayLabel(?string $unitKey): string
    {
        if (blank($unitKey)) {
            return __('academic_reports.common.all_label');
        }

        $trimmed = trim((string) $unitKey);
        if (is_numeric($trimmed)) {
            $program = StudyProgram::query()->withoutUnitScope()->find((int) $trimmed);

            return $program instanceof StudyProgram ? (string) $program->formatted_name : '-';
        }

        $options = $this->getHierarchicalUnitOptions();
        if (isset($options[$trimmed])) {
            return ltrim($options[$trimmed], '— ');
        }

        return '-';
    }

    /**
     * Return all academic periods ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        if (! Schema::hasTable('ref_academic_periods')) {
            return [];
        }

        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->get()
            ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                (int) $period->getKey() => (string) ($period->name ?: $period->code),
            ])
            ->all();
    }

    /**
     * Return default active (or latest) academic period ID.
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        if (! Schema::hasTable('ref_academic_periods')) {
            return null;
        }

        $active = AcademicPeriod::query()->where('is_active', true)->orderByDesc('code')->first();
        if ($active instanceof AcademicPeriod) {
            return (int) $active->getKey();
        }

        $latest = AcademicPeriod::query()->orderByDesc('code')->first();

        return $latest instanceof AcademicPeriod ? (int) $latest->getKey() : null;
    }

    /**
     * Return distinct student entry cohort years ordered descending.
     *
     * @return array<string, string>
     */
    public function getCohortYearOptions(): array
    {
        $years = collect();

        if (Schema::hasTable('academic_students')) {
            if (Schema::hasColumn('academic_students', 'cohort_year')) {
                $years = $years->merge(
                    Student::query()
                        ->withoutUnitScope()
                        ->whereNotNull('cohort_year')
                        ->distinct()
                        ->pluck('cohort_year')
                        ->map(static fn (mixed $v): string => (string) $v),
                );
            }

            if (Schema::hasColumn('academic_students', 'entry_period_code')) {
                $years = $years->merge(
                    Student::query()
                        ->withoutUnitScope()
                        ->whereNotNull('entry_period_code')
                        ->distinct()
                        ->pluck('entry_period_code')
                        ->map(static fn (mixed $code): string => substr((string) $code, 0, 4)),
                );
            }
        }

        if (Schema::hasTable('ref_academic_periods')) {
            $years = $years->merge(
                AcademicPeriod::query()
                    ->pluck('code')
                    ->map(static fn (mixed $code): string => substr((string) $code, 0, 4)),
            );
        }

        return $years
            ->filter(static fn (string $year): bool => preg_match('/^\d{4}$/', $year) === 1)
            ->unique()
            ->sortDesc()
            ->mapWithKeys(static fn (string $year): array => [$year => $year])
            ->all();
    }

    /**
     * Search students by NIM or full name optionally scoped by unit and cohort year.
     *
     * @return array<int, string>
     */
    public function searchStudentOptions(
        string $search = '',
        ?string $unitKey = null,
        ?string $cohortYear = null,
        int $limit = 50,
    ): array {
        if (! Schema::hasTable('academic_students')) {
            return [];
        }

        $query = Student::query()
            ->withoutUnitScope()
            ->with('studyProgram');

        if (filled($unitKey)) {
            $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            }
        }

        if (filled($cohortYear)) {
            $this->applyCohortYearFilter($query, (string) $cohortYear);
        }

        $term = trim($search);
        if ($term !== '') {
            $query->where(static function (Builder $builder) use ($term): void {
                $builder
                    ->where('nim', 'like', '%'.$term.'%')
                    ->orWhere('full_name', 'like', '%'.$term.'%');
            });
        }

        return $query
            ->orderBy('nim')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Student $student): array => [
                (int) $student->getKey() => $this->formatStudentOptionLabel($student),
            ])
            ->all();
    }

    /**
     * Format single student select option label as "NIM - Full Name".
     */
    public function formatStudentOptionLabel(Student $student): string
    {
        return sprintf('%s - %s', (string) ($student->nim ?: '-'), (string) ($student->full_name ?: '-'));
    }

    /**
     * Return study program options (flat study programs or hierarchical unit options).
     *
     * @return array<string, string>
     */
    public function getStudyProgramOptions(): array
    {
        return $this->getHierarchicalUnitOptions();
    }

    /**
     * Return concentration options reactively scoped to a unit/study program.
     *
     * @return array<string, string>
     */
    public function getConcentrationOptionsForUnit(?string $unitKey = null): array
    {
        $programIds = filled($unitKey) ? $this->resolveStudyProgramIdsForUnit($unitKey) : [];
        $options = [];

        if (Schema::hasTable('ref_study_concentrations')) {
            $query = RefStudyConcentration::query()->where('is_active', true);
            if ($programIds !== []) {
                $query->whereIn('ref_study_program_id', $programIds);
            }

            foreach ($query->orderBy('name')->get() as $concentration) {
                $name = trim((string) $concentration->name);
                if ($name !== '') {
                    $options[$name] = $name;
                }
            }
        }

        if (Schema::hasTable('academic_students') && Schema::hasColumn('academic_students', 'concentration')) {
            $studentQuery = Student::query()
                ->withoutUnitScope()
                ->whereNotNull('concentration')
                ->where('concentration', '!=', '');

            if ($programIds !== []) {
                $studentQuery->whereIn('study_program_id', $programIds);
            }

            foreach ($studentQuery->distinct()->orderBy('concentration')->pluck('concentration') as $value) {
                $name = trim((string) $value);
                if ($name !== '' && ! isset($options[$name])) {
                    $options[$name] = $name;
                }
            }
        }

        return $options;
    }

    /**
     * Student status multi-select options (SEVIMA StudentStatusCode).
     *
     * @return array<string, string>
     */
    public function getStudentStatusOptions(): array
    {
        return StudentStatusCode::options();
    }

    /**
     * Semester status select options (SEVIMA per-semester AKM statuses).
     *
     * @return array<string, string>
     */
    public function getSemesterStatusOptions(): array
    {
        return StudentStatusCode::semesterStatusOptions();
    }

    /**
     * Learning system options from ref_learning_systems.
     *
     * @return array<int, string>
     */
    public function getLectureSystemOptions(): array
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return [];
        }

        return RefLearningSystem::query()
            ->orderBy('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Class / group options combining ref_class_sections and distinct academic_students.class_group values.
     *
     * @return array<string, string>
     */
    public function getClassGroupOptions(): array
    {
        $options = [];

        if (Schema::hasTable('ref_class_sections')) {
            foreach (RefClassSection::query()->orderBy('code')->get() as $section) {
                $options['section:'.$section->getKey()] = (string) $section->name;
            }
        }

        if (Schema::hasTable('academic_students') && Schema::hasColumn('academic_students', 'class_group')) {
            $groups = Student::query()
                ->withoutUnitScope()
                ->whereNotNull('class_group')
                ->where('class_group', '!=', '')
                ->distinct()
                ->orderBy('class_group')
                ->pluck('class_group');

            foreach ($groups as $group) {
                $label = trim((string) $group);
                if ($label !== '' && ! in_array($label, $options, true)) {
                    $options['group:'.$label] = $label;
                }
            }
        }

        return $options;
    }

    /**
     * Admission track options from admission_tracks or ref_admission_tracks.
     *
     * @return array<int, string>
     */
    public function getAdmissionTrackOptions(): array
    {
        if (Schema::hasTable('admission_tracks')) {
            $tracks = AdmissionTrack::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();

            if ($tracks !== []) {
                return $tracks;
            }
        }

        if (Schema::hasTable('ref_admission_tracks')) {
            return RefAdmissionTrack::query()
                ->orderBy('code')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();
        }

        return [];
    }

    /**
     * Admission wave options from admission_waves or ref_admission_waves.
     *
     * @return array<int, string>
     */
    public function getAdmissionWaveOptions(): array
    {
        if (Schema::hasTable('admission_waves')) {
            $waves = AdmissionWave::query()
                ->orderBy('wave_number')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();

            if ($waves !== []) {
                return $waves;
            }
        }

        if (Schema::hasTable('ref_admission_waves')) {
            return RefAdmissionWave::query()
                ->orderBy('code')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();
        }

        return [];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Daftar Hadir (GET /academic/rep-absensi).
     *
     * Per matching LectureClass: resolves course/class/room/lecturer/semester/credits/schedule meta,
     * 16 meeting slots with formatted dates (d M Y) from lecture_class_sessions or schedule projection,
     * and chunks enrolled students strictly by students_per_page with page_number / total_pages.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAttendanceSheetData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->resolveDefaultAcademicPeriodId();

        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (is_numeric($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : null);

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;

        $orientation = strtolower((string) ($filters['orientation'] ?? 'landscape')) === 'portrait'
            ? 'portrait'
            : 'landscape';

        $perPageRaw = $filters['students_per_page'] ?? $filters['per_page'] ?? '15';
        $isAllPerPage = strtolower(trim((string) $perPageRaw)) === 'all' || strtolower(trim((string) $perPageRaw)) === 'semua';
        $studentsPerPage = $isAllPerPage ? null : max(5, min(50, (int) $perPageRaw));

        $showSignature = $this->resolveBooleanFilter($filters, 'use_approval', 'show_signature', true);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $printDateRaw = filled($filters['print_date'] ?? null) ? (string) $filters['print_date'] : now()->toDateString();
        try {
            $printDateCarbon = Carbon::parse($printDateRaw);
        } catch (Throwable) {
            $printDateCarbon = now();
        }
        $printDateLabel = $printDateCarbon->locale(app()->getLocale())->translatedFormat('j F Y');

        $kop = $this->buildInstitutionKop();
        $pages = [];

        if (Schema::hasTable('lecture_classes')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with([
                    'academicPeriod',
                    'studyProgram',
                    'course',
                    'lecturers.employee',
                    'weeklySchedules.room',
                    'sessions.room',
                    'enrollments.student',
                ]);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($lecturerId !== null) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            $classes = $query
                ->orderBy('study_program_id')
                ->orderBy('course_id')
                ->orderBy('name')
                ->get();

            $curriculumSemesters = $this->buildCurriculumSemesterLookup($classes);

            foreach ($classes as $class) {
                $meetingSlots = $this->buildAttendanceMeetingSlots($class);
                $roomName = $this->resolveClassRoomName($class);
                $lecturerNames = $class->lecturers
                    ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                    ->filter(static fn (string $name): bool => $name !== '')
                    ->values()
                    ->all();
                $primaryLecturer = $class->lecturers->first()?->employee;

                $semesterKey = sprintf('%d:%s:%d', (int) $class->study_program_id, (string) $class->curriculum_year, (int) $class->course_id);
                $semester = $curriculumSemesters[$semesterKey] ?? ($class->course?->default_semester ?: '-');

                $prodiLabel = (string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-');
                $periodLabel = (string) ($class->academicPeriod?->name ?: '-');
                $sheetHeading = mb_strtoupper(__('academic_reports.attendance.report_title', [
                    'prodi' => $prodiLabel,
                    'period' => $periodLabel,
                ]));

                $enrollments = $class->enrollments
                    ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->student?->nim ?: $e->student_nim ?: ''))
                    ->values();

                $studentRows = [];
                $rowNo = 1;
                foreach ($enrollments as $enrollment) {
                    $studentRows[] = [
                        'no' => $rowNo++,
                        'nim' => (string) ($enrollment->student?->nim ?: $enrollment->student_nim ?: '-'),
                        'name' => (string) ($enrollment->student?->full_name ?: $enrollment->student_name ?: '-'),
                    ];
                }

                if ($studentRows === []) {
                    $blankCount = $studentsPerPage ?? 15;
                    for ($i = 1; $i <= $blankCount; $i++) {
                        $studentRows[] = [
                            'no' => $i,
                            'nim' => '',
                            'name' => '',
                        ];
                    }
                }

                $chunks = $studentsPerPage !== null
                    ? array_chunk($studentRows, $studentsPerPage)
                    : [$studentRows];
                $totalPages = max(1, count($chunks));

                foreach ($chunks as $chunkIndex => $chunkRows) {
                    $pageNumber = $chunkIndex + 1;

                    $pages[] = [
                        'heading' => $sheetHeading,
                        'period_name' => $periodLabel,
                        'study_program_name' => $prodiLabel,
                        'course_code' => (string) ($class->course?->code ?? '-'),
                        'course_name' => (string) ($class->course?->name ?? '-'),
                        'curriculum_year' => (string) ($class->curriculum_year ?: '-'),
                        'class_name' => (string) $class->name,
                        'room' => $roomName,
                        'lecturer_name' => $lecturerNames !== [] ? implode(', ', $lecturerNames) : '-',
                        'primary_lecturer_name' => (string) ($primaryLecturer?->full_name_with_titles ?? '-'),
                        'primary_lecturer_nip' => (string) ($primaryLecturer?->nip ?: $primaryLecturer?->nidn ?: '-'),
                        'semester' => (string) $semester,
                        'credits' => LectureClassService::formatSksNumber($class->effective_credits),
                        'schedule_label' => str_replace("\n", '; ', $this->classService->formatWeeklySchedules($class)),
                        'meetings' => $meetingSlots,
                        'rows' => $chunkRows,
                        'page_number' => $pageNumber,
                        'total_pages' => $totalPages,
                        'page_label' => __('academic_reports.attendance.page_counter', [
                            'current' => $pageNumber,
                            'total' => $totalPages,
                        ]),
                    ];
                }
            }
        }

        $periodName = $this->resolvePeriodName($periodId);
        $unitName = $this->resolveUnitDisplayLabel($unitKey);

        return [
            'title' => __('academic_reports.attendance.toolbar_title'),
            'fallback_heading' => mb_strtoupper(__('academic_reports.attendance.report_title', [
                'prodi' => $unitName,
                'period' => $periodName,
            ])),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'show_signature' => $showSignature,
            'use_approval' => $showSignature,
            'print_date_label' => $kop['city'] !== '' ? $kop['city'].', '.$printDateLabel : $printDateLabel,
            'students_per_page' => $studentsPerPage ?? 'all',
            'kop' => $kop,
            'pages' => $pages,
            'back_url' => AttendanceSheetReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'daftar-hadir-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > KHS (GET /academic/rep-khsmahasiswa).
     *
     * Per matching student: computes HM, NM (2 decimals), KN = sks * nm (2 decimals),
     * ket (LULUS / TIDAK LULUS / blank), total_sks, total_kn, ips, ipk, max_next_sks,
     * advisor_name, study_program_head_name, and optional signature data URI.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildKhsReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null;
        $cohortYear = filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'show_signature', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $periodName = (string) ($period?->name ?: '-');

        $students = $this->queryPeriodStudents($periodId, $unitKey, $cohortYear, $studentId);
        $formattedStudents = [];

        foreach ($students as $student) {
            $khsData = $this->transcriptAndKhsService->buildKhsViewData($student, $periodId);
            $akm = $periodId !== null
                ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                : null;

            $advisor = $this->resolveAdvisorForStudent($student, $akm);
            $kaprodi = $this->transcriptAndKhsService->resolveKaprodiSignatory($student->studyProgram);
            $kaprodiSigSrc = $useSignature
                ? $this->lookupEmployeeSignatureDataUri((string) ($kaprodi['name'] ?? ''))
                : null;

            $rows = [];
            foreach ($khsData['rows'] as $row) {
                $hasGrade = filled($row['grade_letter_raw'] ?? null) && ($row['grade_point'] ?? null) !== null;
                $nm = $hasGrade ? number_format((float) $row['grade_point'], 2, ',', '.') : '';
                $kn = $hasGrade && ($row['bobot'] ?? null) !== null
                    ? number_format((float) $row['bobot'], 2, ',', '.')
                    : '';

                $ket = '';
                if ($hasGrade) {
                    $ket = ($row['is_passed'] ?? false)
                        ? __('academic_reports.khs.status.passed')
                        : __('academic_reports.khs.status.failed');
                }

                $rows[] = [
                    'no' => (int) $row['no'],
                    'course_name' => (string) $row['course_name'],
                    'course_code' => (string) $row['course_code'],
                    'sks' => (int) $row['credits'],
                    'hm' => $hasGrade ? (string) $row['grade_letter_raw'] : '',
                    'nm' => $nm,
                    'kn' => $kn,
                    'ket' => $ket,
                ];
            }

            $dateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
            $cityDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$dateLabel : $dateLabel;

            $formattedStudents[] = [
                'nim' => (string) ($student->nim ?: '-'),
                'full_name' => (string) ($student->full_name ?: '-'),
                'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                'period_name' => $periodName,
                'semester' => (int) ($khsData['semester_number'] ?? 1),
                'advisor_name' => $advisor['name'],
                'rows' => $rows,
                'total_sks' => (int) ($khsData['total_sks'] ?? 0),
                'total_kn' => number_format((float) ($khsData['total_bobot'] ?? 0.0), 2, ',', '.'),
                'ips' => number_format((float) ($khsData['ips'] ?? 0.0), 2, ',', '.'),
                'ipk' => number_format((float) ($khsData['ipk'] ?? 0.0), 2, ',', '.'),
                'max_next_sks' => (int) ($khsData['next_max_sks'] ?? 24),
                'sign_date_label' => $cityDateLabel,
                'study_program_head_title' => __('academic_reports.khs.kaprodi_title', [
                    'program' => (string) ($student->studyProgram?->name ?: '-'),
                ]),
                'study_program_head_name' => (string) ($kaprodi['name'] ?? '-'),
                'study_program_head_id_label' => (string) ($kaprodi['id_label'] ?? ''),
                'study_program_head_signature_url' => $kaprodiSigSrc,
            ];
        }

        return [
            'is_batch_report' => true,
            'title' => __('academic_reports.khs.toolbar_title'),
            'heading' => __('academic_reports.khs.report_title'),
            'period_name' => $periodName,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'use_signature' => $useSignature,
            'kop' => $kop,
            'students' => $formattedStudents,
            'back_url' => KhsReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'khs-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > KRS (GET /academic/rep-krsmahasiswa).
     *
     * Per matching student: collects enrolled courses (course_code, course_name, sks,
     * class_name, lecturer_name), total_sks, semester, ipk, advisor_name, advisor_nip,
     * and optional advisor signature image (no QR code since no QR package is installed).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildKrsReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null;
        $cohortYear = filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'show_signature', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $periodName = (string) ($period?->name ?: '-');

        $students = $this->queryPeriodStudents($periodId, $unitKey, $cohortYear, $studentId);
        $formattedStudents = [];

        $dateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
        $cityDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$dateLabel : $dateLabel;

        foreach ($students as $student) {
            /** @var StudentSemesterStatus|null $akm */
            $akm = $periodId !== null
                ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                : null;

            $enrollments = $periodId !== null
                ? $this->progressService->queryStudentEnrollments($student)
                    ->whereHas('lectureClass', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                    ->with(['lectureClass.course', 'lectureClass.lecturers.employee'])
                    ->get()
                    ->sortBy(static fn (LectureClassEnrollment $e): string => sprintf(
                        '%s-%s',
                        (string) ($e->lectureClass?->course?->code ?? ''),
                        (string) ($e->lectureClass?->name ?? ''),
                    ))
                    ->values()
                : collect();

            $courses = [];
            $totalSks = 0;
            $rowNo = 1;

            foreach ($enrollments as $enrollment) {
                $class = $enrollment->lectureClass;
                $course = $class?->course;
                $sks = $this->progressService->resolveEnrollmentCredits($enrollment);
                $totalSks += $sks;

                $lecturerList = $class !== null
                    ? $class->lecturers
                        ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                        ->filter(static fn (string $name): bool => $name !== '')
                        ->values()
                        ->all()
                    : [];

                $courses[] = [
                    'no' => $rowNo++,
                    'course_code' => (string) ($course?->code ?? '-'),
                    'course_name' => (string) ($course?->name ?? '-'),
                    'sks' => $sks,
                    'class_name' => (string) ($class?->name ?? '-'),
                    'lecturer_name' => $lecturerList !== [] ? implode(', ', $lecturerList) : '-',
                ];
            }

            $latestAkm = $student->resolveLatestSemesterStatus();
            $ipkValue = $akm instanceof StudentSemesterStatus && (float) ($akm->ipk ?: $akm->total_ipk) > 0
                ? (float) ($akm->ipk ?: $akm->total_ipk)
                : (float) ($latestAkm?->ipk ?: $latestAkm?->total_ipk ?: $student->gpa ?: 0.00);
            $semester = (int) ($akm?->semester_number ?: $student->current_semester ?: 1);

            $advisor = $this->resolveAdvisorForStudent($student, $akm);
            $advisorSigSrc = $useSignature && filled($advisor['signature_path'])
                ? $this->encodePublicImageDataUri((string) $advisor['signature_path'])
                : null;

            $formattedStudents[] = [
                'full_name' => (string) ($student->full_name ?: '-'),
                'nim' => (string) ($student->nim ?: '-'),
                'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                'period_name' => mb_strtoupper($periodName),
                'semester' => $semester,
                'ipk' => number_format($ipkValue, 2, ',', '.'),
                'total_sks' => $totalSks,
                'courses' => $courses,
                'sign_date_label' => $cityDateLabel,
                'advisor_name' => $advisor['name'],
                'advisor_nip' => $advisor['nip'],
                'advisor_signature_url' => $advisorSigSrc,
            ];
        }

        return [
            'title' => __('academic_reports.krs.toolbar_title'),
            'heading' => __('academic_reports.krs.report_title'),
            'period_name' => mb_strtoupper($periodName),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'use_signature' => $useSignature,
            'kop' => $kop,
            'students' => $formattedStudents,
            'back_url' => KrsReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'krs-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Daftar Mahasiswa (GET /academic/rep-daftarmhs).
     *
     * Validates max 2 entry_period_ids, scopes by all supplied filters with SQLite+MySQL
     * Schema::hasColumn guards, formats all 17 columns, returns 10-field metadata summary,
     * optional chunking by per_page, and signatory footer.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function buildStudentListReportData(array $filters): array
    {
        $entryPeriodIds = $this->normalizeIdArray($filters['entry_period_ids'] ?? []);
        if (count($entryPeriodIds) > 2) {
            throw ValidationException::withMessages([
                'entry_period_ids' => __('academic_reports.student_list.helpers.entry_periods_max'),
            ]);
        }

        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (is_numeric($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : null);
        $concentration = filled($filters['concentration'] ?? null) ? trim((string) $filters['concentration']) : null;
        $studentStatuses = $this->normalizeStringArray($filters['student_statuses'] ?? []);
        $lectureSystemIds = $this->normalizeIdArray($filters['lecture_system_ids'] ?? []);
        $classGroups = $this->normalizeStringArray($filters['class_groups'] ?? []);
        $admissionTrackIds = $this->normalizeIdArray($filters['admission_track_ids'] ?? []);
        $admissionWaveIds = $this->normalizeIdArray($filters['admission_wave_ids'] ?? []);
        $specialNeeds = filled($filters['special_needs'] ?? null) ? trim((string) $filters['special_needs']) : null;
        $perPageRaw = $filters['per_page'] ?? null;
        $perPage = is_numeric($perPageRaw) && (int) $perPageRaw > 0 ? (int) $perPageRaw : null;
        $semesterPeriodId = is_numeric($filters['semester_period_id'] ?? null) ? (int) $filters['semester_period_id'] : null;
        $semesterStatus = filled($filters['semester_status'] ?? null) ? trim((string) $filters['semester_status']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'use_approval', false);

        $kop = $this->buildInstitutionKop();
        $rows = [];

        if (Schema::hasTable('academic_students')) {
            $hasConcentrationCol = Schema::hasColumn('academic_students', 'concentration');
            $hasClassGroupCol = Schema::hasColumn('academic_students', 'class_group');
            $hasStudentClassIdCol = Schema::hasColumn('academic_students', 'student_class_id');
            $hasLectureSystemIdCol = Schema::hasColumn('academic_students', 'lecture_system_id');
            $hasAdmissionTrackIdCol = Schema::hasColumn('academic_students', 'admission_track_id');
            $hasAdmissionWaveIdCol = Schema::hasColumn('academic_students', 'admission_wave_id');
            $hasSpecialNeedsCol = Schema::hasColumn('academic_students', 'special_needs');
            $hasEDiplomaBirthDateCol = Schema::hasColumn('academic_students', 'e_diploma_birth_date');
            $hasStatusCodeCol = Schema::hasColumn('academic_students', 'status_code');

            $query = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'religion', 'refReligion', 'studentClass', 'lectureSystem', 'entryPeriod']);

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($concentration !== null && $hasConcentrationCol) {
                $query->where('concentration', $concentration);
            }

            if ($entryPeriodIds !== [] && Schema::hasColumn('academic_students', 'entry_period_id')) {
                $periodCodes = Schema::hasTable('ref_academic_periods')
                    ? AcademicPeriod::query()->whereIn('id', $entryPeriodIds)->pluck('code')->filter()->all()
                    : [];

                $query->where(static function (Builder $builder) use ($entryPeriodIds, $periodCodes): void {
                    $builder->whereIn('entry_period_id', $entryPeriodIds);
                    if ($periodCodes !== [] && Schema::hasColumn('academic_students', 'entry_period_code')) {
                        $builder->orWhereIn('entry_period_code', $periodCodes);
                    }
                });
            }

            if ($studentStatuses !== []) {
                $legacyStatuses = collect($studentStatuses)
                    ->map(static fn (string $code): ?string => StudentStatusCode::tryFrom($code)?->toLegacyStudentStatus()->value)
                    ->filter()
                    ->values()
                    ->all();

                $query->where(static function (Builder $builder) use ($studentStatuses, $legacyStatuses, $hasStatusCodeCol): void {
                    if ($hasStatusCodeCol) {
                        $builder->whereIn('status_code', $studentStatuses);
                        if ($legacyStatuses !== []) {
                            $builder->orWhereIn('status', $legacyStatuses);
                        }
                    } else {
                        $builder->whereIn('status', $legacyStatuses !== [] ? $legacyStatuses : $studentStatuses);
                    }
                });
            }

            if ($lectureSystemIds !== [] && $hasLectureSystemIdCol) {
                $query->whereIn('lecture_system_id', $lectureSystemIds);
            }

            if ($classGroups !== [] && ($hasStudentClassIdCol || $hasClassGroupCol)) {
                $sectionIds = [];
                $groupLabels = [];
                foreach ($classGroups as $item) {
                    if (str_starts_with($item, 'section:')) {
                        $sectionIds[] = (int) substr($item, 8);
                    } elseif (str_starts_with($item, 'group:')) {
                        $groupLabels[] = substr($item, 6);
                    } else {
                        $groupLabels[] = $item;
                    }
                }

                $query->where(static function (Builder $builder) use ($sectionIds, $groupLabels, $hasStudentClassIdCol, $hasClassGroupCol): void {
                    $applied = false;
                    if ($sectionIds !== [] && $hasStudentClassIdCol) {
                        $builder->whereIn('student_class_id', $sectionIds);
                        $applied = true;
                    }
                    if ($groupLabels !== [] && $hasClassGroupCol) {
                        if ($applied) {
                            $builder->orWhereIn('class_group', $groupLabels);
                        } else {
                            $builder->whereIn('class_group', $groupLabels);
                        }
                    }
                });
            }

            if ($admissionTrackIds !== [] && $hasAdmissionTrackIdCol) {
                $query->whereIn('admission_track_id', $admissionTrackIds);
            }

            if ($admissionWaveIds !== [] && $hasAdmissionWaveIdCol) {
                $query->whereIn('admission_wave_id', $admissionWaveIds);
            }

            if ($specialNeeds !== null && $hasSpecialNeedsCol) {
                if ($specialNeeds === 'yes') {
                    $query->whereNotNull('special_needs')
                        ->where('special_needs', '!=', '')
                        ->whereRaw('LOWER(TRIM(special_needs)) NOT IN (?, ?, ?)', ['tidak', 'tidak ada', '-']);
                } elseif ($specialNeeds === 'no') {
                    $query->where(static function (Builder $builder): void {
                        $builder->whereNull('special_needs')
                            ->orWhere('special_needs', '')
                            ->orWhereRaw('LOWER(TRIM(special_needs)) IN (?, ?, ?)', ['tidak', 'tidak ada', '-']);
                    });
                } else {
                    $query->where('special_needs', $specialNeeds);
                }
            }

            if (($semesterPeriodId !== null || $semesterStatus !== null) && Schema::hasTable('student_semester_statuses')) {
                $query->whereHas('semesterStatuses', static function (Builder $builder) use ($semesterPeriodId, $semesterStatus): void {
                    if ($semesterPeriodId !== null) {
                        $builder->where('ref_academic_period_id', $semesterPeriodId);
                    }
                    if ($semesterStatus !== null) {
                        $slug = StudentSemesterStatus::statusCodeToSlug($semesterStatus);
                        $builder->where(static function (Builder $q) use ($semesterStatus, $slug): void {
                            $q->where('status_code', $semesterStatus)
                                ->orWhere('status', $slug);
                        });
                    }
                });
            }

            $students = $query->orderBy('nim')->get();
            $rowNo = 1;

            foreach ($students as $student) {
                $genderRaw = $this->stringifyEnumOrScalar($student->gender);
                $genderShort = match (strtoupper($genderRaw)) {
                    'L', 'M', 'MALE', 'LAKI-LAKI' => 'L',
                    'P', 'F', 'FEMALE', 'PEREMPUAN' => 'P',
                    default => $genderRaw !== '' ? $genderRaw : '-',
                };

                $birthDateFormatted = $student->birth_date !== null
                    ? $student->birth_date->format('d-m-Y')
                    : '-';

                $eDiplomaBirthDate = '-';
                if ($hasEDiplomaBirthDateCol && filled($student->getAttribute('e_diploma_birth_date'))) {
                    try {
                        $eDiplomaBirthDate = Carbon::parse((string) $student->getAttribute('e_diploma_birth_date'))->format('d-m-Y');
                    } catch (Throwable) {
                        $eDiplomaBirthDate = (string) $student->getAttribute('e_diploma_birth_date');
                    }
                } elseif ($student->birth_date !== null) {
                    $eDiplomaBirthDate = $birthDateFormatted;
                }

                $address = (string) ($student->address ?: $student->domicile_address ?: $student->ktp_address ?: $student->street_address ?: '-');
                $phone = (string) ($student->mobile_phone ?: $student->phone ?: '-');
                $campusEmail = (string) ($student->campus_email ?: '-');
                $personalEmail = (string) ($student->personal_email ?: ($student->email && $student->email !== $student->campus_email ? $student->email : '-'));
                $religionName = (string) ($student->religion?->name ?: $student->refReligion?->name ?: '-');
                $classGroupName = (string) ($student->studentClass?->name ?: $student->class_group ?: '-');
                $concentrationName = $hasConcentrationCol && filled($student->concentration)
                    ? (string) $student->concentration
                    : '-';
                $specialNeedsLabel = $hasSpecialNeedsCol && filled($student->special_needs)
                    ? (string) $student->special_needs
                    : '-';

                $rows[] = [
                    'no' => $rowNo++,
                    'nim' => (string) ($student->nim ?: '-'),
                    'full_name' => (string) ($student->full_name ?: '-'),
                    'nik' => (string) ($student->nik ?: $student->national_id_number ?: '-'),
                    'gender' => $genderShort,
                    'mother_name' => (string) ($student->mother_name ?: '-'),
                    'religion' => $religionName,
                    'class_group' => $classGroupName,
                    'concentration' => $concentrationName,
                    'birth_place' => (string) ($student->birth_place ?: '-'),
                    'birth_date' => $birthDateFormatted,
                    'address' => $address,
                    'phone' => $phone,
                    'campus_email' => $campusEmail,
                    'personal_email' => $personalEmail,
                    'special_needs' => $specialNeedsLabel,
                    'e_diploma_birth_date' => $eDiplomaBirthDate,
                ];
            }
        }

        $pages = $perPage !== null && $rows !== []
            ? array_chunk($rows, $perPage)
            : [$rows];

        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $dateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
        $footerDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$dateLabel : $dateLabel;

        $meta = [
            'study_program' => $unitLabel,
            'student_status' => $this->resolveSelectedLabels($studentStatuses, $this->getStudentStatusOptions()),
            'class_group' => $this->resolveSelectedLabels($classGroups, $this->getClassGroupOptions()),
            'admission_wave' => $this->resolveSelectedLabels($admissionWaveIds, $this->getAdmissionWaveOptions()),
            'semester_period' => $semesterPeriodId !== null ? $this->resolvePeriodName($semesterPeriodId) : __('academic_reports.common.all_label'),
            'entry_period' => $this->resolveSelectedLabels($entryPeriodIds, $this->getAcademicPeriodOptions()),
            'lecture_system' => $this->resolveSelectedLabels($lectureSystemIds, $this->getLectureSystemOptions()),
            'admission_track' => $this->resolveSelectedLabels($admissionTrackIds, $this->getAdmissionTrackOptions()),
            'concentration' => $concentration !== null ? $concentration : __('academic_reports.common.all_label'),
            'semester_status' => $semesterStatus !== null
                ? ($this->getSemesterStatusOptions()[$semesterStatus] ?? $semesterStatus)
                : __('academic_reports.common.all_label'),
        ];

        return [
            'title' => __('academic_reports.student_list.toolbar_title'),
            'heading' => __('academic_reports.student_list.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'use_signature' => $useSignature,
            'kop' => $kop,
            'meta' => $meta,
            'rows' => $rows,
            'pages' => $pages,
            'total_students' => count($rows),
            'footer_date_label' => $footerDateLabel,
            'footer_study_program' => $unitLabel,
            'back_url' => StudentListReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'daftar-mahasiswa',
        ];
    }

    /**
     * Build 16 meeting slots with scheduled dates (d M Y) from lecture_class_sessions
     * or projected from class start_date / period lecture_start_date + weekly schedule day.
     *
     * @return list<array{number: int, date_label: string}>
     */
    public function buildAttendanceMeetingSlots(LectureClass $class): array
    {
        $sessionDates = [];
        foreach ($class->sessions as $session) {
            if ($session instanceof LectureClassSession && $session->session_date !== null) {
                $num = (int) $session->session_number;
                if ($num >= 1 && $num <= 16 && ! isset($sessionDates[$num])) {
                    $sessionDates[$num] = $session->session_date->locale(app()->getLocale())->translatedFormat('d M Y');
                }
            }
        }

        $projectedStart = null;
        $baseStart = $class->start_date ?? $class->academicPeriod?->lecture_start_date;
        if ($baseStart !== null) {
            $projectedStart = Carbon::parse($baseStart);
            $firstSchedule = $class->weeklySchedules->first();
            if ($firstSchedule !== null && (int) $firstSchedule->day_of_week >= 1 && (int) $firstSchedule->day_of_week <= 7) {
                $targetIsoDay = (int) $firstSchedule->day_of_week;
                $diff = ($targetIsoDay - $projectedStart->dayOfWeekIso + 7) % 7;
                $projectedStart = $projectedStart->copy()->addDays($diff);
            }
        }

        $slots = [];
        for ($i = 1; $i <= 16; $i++) {
            $dateLabel = $sessionDates[$i] ?? '';
            if ($dateLabel === '' && $projectedStart !== null) {
                $dateLabel = $projectedStart->copy()->addWeeks($i - 1)->locale(app()->getLocale())->translatedFormat('d M Y');
            }

            $slots[] = [
                'number' => $i,
                'date_label' => $dateLabel,
            ];
        }

        return $slots;
    }

    /**
     * Resolve room label from first weekly schedule or first dated session.
     */
    public function resolveClassRoomName(LectureClass $class): string
    {
        $weeklyRoom = $class->weeklySchedules->first()?->room?->name;
        if (filled($weeklyRoom)) {
            return (string) $weeklyRoom;
        }

        $sessionRoom = $class->sessions->first()?->room?->name;
        if (filled($sessionRoom)) {
            return (string) $sessionRoom;
        }

        return '-';
    }

    /**
     * Build a lookup map of "studyProgramId:curriculumYear:courseId" => semester number.
     *
     * @param  Collection<int, LectureClass>  $classes
     * @return array<string, int>
     */
    public function buildCurriculumSemesterLookup(Collection $classes): array
    {
        if (
            $classes->isEmpty()
            || ! Schema::hasTable('study_program_curricula')
            || ! Schema::hasTable('study_program_curriculum_courses')
        ) {
            return [];
        }

        $programIds = $classes->pluck('study_program_id')->filter()->unique()->values()->all();
        $courseIds = $classes->pluck('course_id')->filter()->unique()->values()->all();
        if ($programIds === [] || $courseIds === []) {
            return [];
        }

        $curricula = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->whereIn('study_program_id', $programIds)
            ->get()
            ->keyBy('id');

        if ($curricula->isEmpty()) {
            return [];
        }

        $map = [];
        $items = StudyProgramCurriculumCourse::query()
            ->whereIn('study_program_curriculum_id', $curricula->keys()->all())
            ->whereIn('course_id', $courseIds)
            ->get();

        foreach ($items as $item) {
            $curriculum = $curricula->get($item->study_program_curriculum_id);
            if ($curriculum instanceof StudyProgramCurriculum) {
                $key = sprintf('%d:%s:%d', (int) $curriculum->study_program_id, (string) $curriculum->curriculum_year, (int) $item->course_id);
                $map[$key] = (int) ($item->semester ?: 1);
            }
        }

        return $map;
    }

    /**
     * Query matching students for period-based KHS / KRS reports.
     *
     * @return Collection<int, Student>
     */
    public function queryPeriodStudents(
        ?int $periodId,
        ?string $unitKey,
        ?string $cohortYear,
        ?int $studentId,
    ): Collection {
        if (! Schema::hasTable('academic_students')) {
            return collect();
        }

        $query = Student::query()
            ->withoutUnitScope()
            ->with([
                'studyProgram.faculty',
                'academicAdvisor',
                'advisorLecturer',
                'semesterStatuses.academicPeriod',
            ]);

        if ($studentId !== null) {
            $query->whereKey($studentId);
        } else {
            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    return collect();
                }
                $query->whereIn('study_program_id', $programIds);
            }

            if (filled($cohortYear)) {
                $this->applyCohortYearFilter($query, (string) $cohortYear);
            }

            if ($periodId !== null) {
                $query->where(static function (Builder $builder) use ($periodId): void {
                    $applied = false;
                    if (Schema::hasTable('lecture_class_enrollments') && Schema::hasTable('lecture_classes')) {
                        $builder->whereHas('enrollments.lectureClass', static function (Builder $q) use ($periodId): void {
                            $q->withoutUnitScope()->where('ref_academic_period_id', $periodId);
                        });
                        $applied = true;
                    }

                    if (Schema::hasTable('student_semester_statuses')) {
                        if ($applied) {
                            $builder->orWhereHas('semesterStatuses', static function (Builder $q) use ($periodId): void {
                                $q->where('ref_academic_period_id', $periodId);
                            });
                        } else {
                            $builder->whereHas('semesterStatuses', static function (Builder $q) use ($periodId): void {
                                $q->where('ref_academic_period_id', $periodId);
                            });
                        }
                    }
                });
            }
        }

        return $query->orderBy('nim')->get();
    }

    /**
     * Resolve advisor name, NIP, and optional signature path for a student and optional AKM snapshot.
     *
     * @return array{name: string, nip: string, signature_path: ?string}
     */
    public function resolveAdvisorForStudent(Student $student, ?StudentSemesterStatus $akm): array
    {
        $advisorEmployee = null;

        if ($akm instanceof StudentSemesterStatus && Schema::hasTable('academic_lecturers')) {
            $advisorId = $akm->advisor_employee_id ?: $akm->academic_advisor_id;
            if (is_numeric($advisorId) && (int) $advisorId > 0) {
                $advisorEmployee = Employee::query()->withoutUnitScope()->find((int) $advisorId);
            }
        }

        if (! $advisorEmployee instanceof Employee) {
            $advisorEmployee = $student->academicAdvisor ?? $student->advisorLecturer;
        }

        if ($advisorEmployee !== null) {
            return [
                'name' => (string) ($advisorEmployee->full_name_with_titles ?: $advisorEmployee->full_name ?: '-'),
                'nip' => (string) ($advisorEmployee->nip ?: $advisorEmployee->nidn ?: '-'),
                'signature_path' => filled($advisorEmployee->signature_path) ? (string) $advisorEmployee->signature_path : null,
            ];
        }

        return [
            'name' => '-',
            'nip' => '-',
            'signature_path' => null,
        ];
    }

    /**
     * Apply cohort year scoping cleanly across cohort_year and entry_period_code columns.
     *
     * @param  Builder<Student>  $query
     */
    public function applyCohortYearFilter(Builder $query, string $cohortYear): void
    {
        $clean = trim($cohortYear);
        if ($clean === '') {
            return;
        }

        $hasCohortCol = Schema::hasColumn('academic_students', 'cohort_year');
        $hasEntryPeriodCodeCol = Schema::hasColumn('academic_students', 'entry_period_code');

        $query->where(static function (Builder $builder) use ($clean, $hasCohortCol, $hasEntryPeriodCodeCol): void {
            $applied = false;
            if ($hasCohortCol && is_numeric($clean)) {
                $builder->where('cohort_year', (int) $clean);
                $applied = true;
            }
            if ($hasEntryPeriodCodeCol) {
                if ($applied) {
                    $builder->orWhere('entry_period_code', 'like', $clean.'%');
                } else {
                    $builder->where('entry_period_code', 'like', $clean.'%');
                }
            }
        });
    }

    /**
     * Look up an employee's signature image as a base64 data URI by display name.
     */
    public function lookupEmployeeSignatureDataUri(string $name): ?string
    {
        $clean = trim($name);
        if ($clean === '' || str_starts_with($clean, '.') || ! Schema::hasTable('academic_lecturers')) {
            return null;
        }

        $employee = Employee::query()
            ->withoutUnitScope()
            ->where('full_name', $clean)
            ->first()
            ?? Employee::query()
                ->withoutUnitScope()
                ->where('full_name', 'like', '%'.Str::limit($clean, 40, '').'%')
                ->first();

        if (! $employee instanceof Employee || blank($employee->signature_path)) {
            return null;
        }

        return $this->encodePublicImageDataUri((string) $employee->signature_path);
    }

    /**
     * Read an image file from the public storage disk and return a base64 data URI.
     */
    public function encodePublicImageDataUri(string $relativePath): ?string
    {
        if ($relativePath === '' || ! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        $absolute = Storage::disk('public')->path($relativePath);
        if (! is_readable($absolute)) {
            return null;
        }

        $mime = mime_content_type($absolute) ?: 'image/png';
        $raw = file_get_contents($absolute);

        return is_string($raw) && $raw !== ''
            ? 'data:'.$mime.';base64,'.base64_encode($raw)
            : null;
    }

    /**
     * Resolve human-readable period name from ref_academic_periods.
     */
    public function resolvePeriodName(?int $periodId): string
    {
        if ($periodId === null || ! Schema::hasTable('ref_academic_periods')) {
            return '-';
        }

        $period = AcademicPeriod::query()->find($periodId);

        return $period instanceof AcademicPeriod ? (string) ($period->name ?: $period->code) : '-';
    }

    /**
     * Extract a clean city name from campus address for signature dates.
     */
    public function resolveInstitutionCity(string $address): string
    {
        $clean = trim($address);
        if ($clean === '') {
            return '';
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $clean))));
        if ($parts === []) {
            return '';
        }

        for ($i = count($parts) - 1; $i >= 0; $i--) {
            $candidate = preg_replace('/\b\d{5}\b/', '', $parts[$i]);
            $candidate = trim((string) $candidate);
            if ($candidate !== '' && ! in_array(mb_strtolower($candidate), ['indonesia'], true)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Resolve boolean filter honoring a primary key and an optional alias key.
     *
     * @param  array<string, mixed>  $filters
     */
    public function resolveBooleanFilter(array $filters, string $primaryKey, string $aliasKey, bool $default): bool
    {
        if (array_key_exists($primaryKey, $filters) && $filters[$primaryKey] !== null && $filters[$primaryKey] !== '') {
            return filter_var($filters[$primaryKey], FILTER_VALIDATE_BOOLEAN);
        }

        if (array_key_exists($aliasKey, $filters) && $filters[$aliasKey] !== null && $filters[$aliasKey] !== '') {
            return filter_var($filters[$aliasKey], FILTER_VALIDATE_BOOLEAN);
        }

        return $default;
    }

    /**
     * Normalize an array or comma-separated query parameter into positive integer IDs.
     *
     * @return list<int>
     */
    public function normalizeIdArray(mixed $value): array
    {
        if (is_string($value)) {
            $value = array_filter(array_map('trim', explode(',', $value)));
        }

        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->filter(static fn (mixed $v): bool => is_numeric($v) && (int) $v > 0)
            ->map(static fn (mixed $v): int => (int) $v)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Normalize an array or comma-separated query parameter into trimmed non-empty strings.
     *
     * @return list<string>
     */
    public function normalizeStringArray(mixed $value): array
    {
        if (is_string($value)) {
            $value = array_filter(array_map('trim', explode(',', $value)));
        }

        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->map(static fn (mixed $v): string => trim((string) $v))
            ->filter(static fn (string $v): bool => $v !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Resolve display labels for selected keys against an options map.
     *
     * @param  list<int|string>  $selected
     * @param  array<int|string, string>  $options
     */
    public function resolveSelectedLabels(array $selected, array $options): string
    {
        if ($selected === []) {
            return __('academic_reports.common.all_label');
        }

        $labels = [];
        foreach ($selected as $key) {
            $labels[] = $options[$key] ?? (string) $key;
        }

        return implode(', ', $labels);
    }

    /**
     * Failed courses display mode options for Transkrip Sementara.
     *
     * @return array<string, string>
     */
    public static function failedCoursesModeOptions(): array
    {
        return [
            'hide' => __('academic_reports.temporary_transcript.failed_modes.hide'),
            'show' => __('academic_reports.temporary_transcript.failed_modes.show'),
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Mahasiswa Terancam DO (GET /academic/rep-terancamdo).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDropoutRiskReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $checkLeave = $this->resolveBooleanFilter($filters, 'check_leave', 'cek_cuti', false);
        $checkStudyDuration = $this->resolveBooleanFilter($filters, 'check_study_duration', 'cek_masastudi', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $thresholdsByDegree = $this->resolveEducationLevelThresholdsMap();
        $rows = [];

        if (Schema::hasTable('academic_students')) {
            $query = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'semesterStatuses.academicPeriod']);

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($entryYear !== null) {
                $this->applyCohortYearFilter($query, $entryYear);
            }

            if (Schema::hasColumn('academic_students', 'status_code')) {
                $query->whereIn('status_code', ['A', 'C', 'N', 'KM', 'G', 'U']);
            } elseif (Schema::hasColumn('academic_students', 'status')) {
                $query->whereIn('status', ['active', 'leave', 'inactive']);
            }

            $students = $query->orderBy('study_program_id')->orderBy('nim')->get();
            $rowNo = 1;

            foreach ($students as $student) {
                $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
                $threshold = $thresholdsByDegree[$degreeCode] ?? $this->defaultThresholdsForDegree($degreeCode);
                $maxLeave = (int) $threshold['max_leave'];
                $maxStudy = (int) $threshold['max_study'];

                $statuses = $student->semesterStatuses;
                $periodAkm = $periodId !== null
                    ? $statuses->firstWhere('ref_academic_period_id', $periodId)
                    : null;
                $latestAkm = $periodAkm ?? $statuses->sortByDesc(static fn (StudentSemesterStatus $s): string => sprintf(
                    '%s-%05d',
                    (string) ($s->academicPeriod?->code ?? '00000'),
                    (int) $s->getKey(),
                ))->first();

                $leaveCount = $statuses->filter(static function (StudentSemesterStatus $s): bool {
                    $code = $s->status_code instanceof BackedEnum ? (string) $s->status_code->value : (string) $s->status_code;

                    return strtoupper($code) === 'C' || strtolower((string) $s->status) === StudentSemesterStatus::STATUS_LEAVE;
                })->count();

                $currentSemester = (int) ($latestAkm?->semester_number ?: $student->current_semester ?: 1);
                $passedSks = (int) ($latestAkm?->passed_credits ?: $student->total_credits ?: 0);
                $ipkValue = (float) ($latestAkm?->ipk ?: $latestAkm?->total_ipk ?: $student->gpa ?: 0.00);
                $exceedsLeave = $leaveCount > $maxLeave;
                $exceedsStudy = $currentSemester > $maxStudy || (bool) ($latestAkm?->is_exceeding_study_limit ?? false);
                $lowIpk = $currentSemester >= 2 && $ipkValue > 0 && $ipkValue < 2.00;

                $reasons = [];
                if ($exceedsLeave) {
                    $reasons[] = __('academic_reports.dropout_risk.reasons.exceed_leave', [
                        'count' => $leaveCount,
                        'max' => $maxLeave,
                    ]);
                }
                if ($exceedsStudy) {
                    $reasons[] = __('academic_reports.dropout_risk.reasons.exceed_study', [
                        'current' => $currentSemester,
                        'max' => $maxStudy,
                    ]);
                }
                if (! $checkLeave && ! $checkStudyDuration && $lowIpk) {
                    $reasons[] = __('academic_reports.dropout_risk.reasons.low_ipk', [
                        'ipk' => number_format($ipkValue, 2, ',', '.'),
                    ]);
                }

                $matches = match (true) {
                    $checkLeave && $checkStudyDuration => $exceedsLeave || $exceedsStudy,
                    $checkLeave => $exceedsLeave,
                    $checkStudyDuration => $exceedsStudy,
                    default => $exceedsLeave || $exceedsStudy || $lowIpk,
                };

                if (! $matches) {
                    continue;
                }

                $statusCodeRaw = $latestAkm instanceof StudentSemesterStatus
                    ? $this->stringifyEnumOrScalar($latestAkm->status_code)
                    : $this->stringifyEnumOrScalar($student->status_code);
                $statusEnum = StudentStatusCode::tryFrom($statusCodeRaw);
                $statusLabel = $statusEnum instanceof StudentStatusCode
                    ? $statusEnum->getLabel()
                    : ucfirst($this->stringifyEnumOrScalar($student->status, '-'));

                $cohortLabel = filled($student->cohort_year)
                    ? (string) $student->cohort_year
                    : (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-');

                $rows[] = [
                    'no' => $rowNo++,
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'study_program' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                    'entry_year' => $cohortLabel,
                    'semester' => $currentSemester,
                    'status' => $statusLabel,
                    'leave_count' => $leaveCount,
                    'study_duration_label' => sprintf('%d / %d Smt', $currentSemester, $maxStudy),
                    'max_duration_label' => sprintf('%d Smt', $maxStudy),
                    'passed_sks' => $passedSks,
                    'ipk' => number_format($ipkValue, 2, ',', '.'),
                    'reason' => implode('; ', $reasons),
                ];
            }
        }

        $criteriaParts = [];
        if ($checkLeave) {
            $criteriaParts[] = __('academic_reports.dropout_risk.criteria.leave');
        }
        if ($checkStudyDuration) {
            $criteriaParts[] = __('academic_reports.dropout_risk.criteria.study_duration');
        }
        $criteriaLabel = $criteriaParts !== []
            ? implode(' & ', $criteriaParts)
            : __('academic_reports.dropout_risk.criteria.default_all');

        $dateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
        $footerDate = $kop['city'] !== '' ? $kop['city'].', '.$dateLabel : $dateLabel;

        return [
            'title' => __('academic_reports.dropout_risk.toolbar_title'),
            'heading' => __('academic_reports.dropout_risk.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'unit' => $this->resolveUnitDisplayLabel($unitKey),
                'period' => $this->resolvePeriodName($periodId),
                'entry_year' => $entryYear ?? __('academic_reports.common.all_label'),
                'criteria' => $criteriaLabel,
            ],
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
            ],
            'footer_date_label' => $footerDate,
            'back_url' => DropoutRiskReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'mahasiswa-terancam-do',
        ];
    }

    /**
     * Build multi-student payload for Laporan > Mahasiswa > Transkrip Mahasiswa (GET /academic/rep-transkrip).
     *
     * Supports single student OR full filtered cohort (1 A4 portrait page per student) with
     * dual side-by-side course tables, comma-decimal IPK, thesis title, and Vice Rector I + Rector signers.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAcademicTranscriptData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $yudisiumPeriodId = is_numeric($filters['yudisium_period_id'] ?? null) ? (int) $filters['yudisium_period_id'] : null;
        $studentStatus = filled($filters['status'] ?? null)
            ? trim((string) $filters['status'])
            : (filled($filters['student_status'] ?? null) ? trim((string) $filters['student_status']) : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', false);

        $kop = $this->buildInstitutionKop();
        $leadership = $this->resolveUniversityLeadership();
        $students = $this->queryTranscriptStudents($unitKey, $entryYear, $studentStatus, $studentId, $yudisiumPeriodId);

        $formattedStudents = [];
        foreach ($students as $student) {
            $courseData = $this->resolveStudentTranscriptCourses($student, includeFailed: false);
            $allRows = $courseData['rows'];
            $count = count($allRows);
            $half = (int) ceil($count / 2);

            $leftRows = [];
            $rightRows = [];
            foreach ($allRows as $idx => $courseRow) {
                $item = [
                    'no' => $idx + 1,
                    'code' => $courseRow['code'],
                    'name' => $courseRow['name'],
                    'sks' => $courseRow['sks'],
                    'hm' => $courseRow['hm'],
                    'am' => number_format($courseRow['am'], 2, '.', ''),
                    'm' => $this->formatCleanNumber($courseRow['m']),
                ];

                if ($idx < $half) {
                    $leftRows[] = $item;
                } else {
                    $rightRows[] = $item;
                }
            }

            $transcriptNumber = $this->resolveStudentTranscriptNumber($student, $yudisiumPeriodId);
            $thesisTitle = mb_strtoupper($this->resolveStudentThesisTitle($student));
            $birthDateLabel = $student->birth_date !== null
                ? $student->birth_date->locale(app()->getLocale())->translatedFormat('j F Y')
                : '-';
            $cohortLabel = filled($student->cohort_year)
                ? (string) $student->cohort_year
                : (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-');

            $formattedStudents[] = [
                'transcript_number' => $transcriptNumber,
                'study_program' => (string) ($student->studyProgram?->name ?: '-'),
                'education_level' => $this->transcriptAndKhsService->resolveEducationLevelLabel($student->studyProgram),
                'birth_place' => (string) ($student->birth_place ?: '-'),
                'birth_date' => $birthDateLabel,
                'nim' => (string) ($student->nim ?: '-'),
                'full_name' => (string) ($student->full_name ?: '-'),
                'entry_year' => $cohortLabel,
                'left_rows' => $leftRows,
                'right_rows' => $rightRows,
                'total_sks_taken' => $courseData['total_sks_taken'],
                'total_sks_passed' => $courseData['total_sks_passed'],
                'total_quality_points' => $this->formatCleanNumber($courseData['total_quality_points']),
                'ipk' => number_format($courseData['ipk'], 2, ',', '.'),
                'thesis_title' => $thesisTitle,
                'vice_rector_1_label' => __('academic_reports.transcript.signers.vice_rector_1'),
                'vice_rector_1_name' => $leadership['vice_rector_1_name'],
                'rector_label' => __('academic_reports.transcript.signers.rector'),
                'rector_name' => $leadership['rector_name'],
                'institution_name' => $kop['institution_name'],
                'city' => $kop['city'],
                'city_date_prefix' => $kop['city'] !== '' ? $kop['city'].',' : '',
            ];
        }

        return [
            'title' => __('academic_reports.transcript.toolbar_title'),
            'heading' => __('academic_reports.transcript.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'students' => $formattedStudents,
            'back_url' => StudentTranscriptReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'transkrip-akademik',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Mahasiswa Transfer (GET /academic/rep-daftarmhstransfer).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildTransferStudentsReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $registrationType = filled($filters['registration_type'] ?? null) ? trim((string) $filters['registration_type']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $rows = [];
        $excelRows = [];

        if (Schema::hasTable('academic_students')) {
            $hasTransferTypeCol = Schema::hasColumn('academic_students', 'transfer_type');
            $hasTransferStatusCol = Schema::hasColumn('academic_students', 'transfer_status');
            $hasOriginUnivCol = Schema::hasColumn('academic_students', 'origin_university');
            $hasOriginProdiCol = Schema::hasColumn('academic_students', 'origin_study_program');
            $hasOriginIpkCol = Schema::hasColumn('academic_students', 'origin_ipk');
            $hasOriginGpaCol = Schema::hasColumn('academic_students', 'origin_gpa');
            $hasRecCreditsCol = Schema::hasColumn('academic_students', 'recognized_transfer_credits');
            $hasRecCreditsAltCol = Schema::hasColumn('academic_students', 'recognized_credits');

            $query = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'entryPeriod', 'registrationType', 'refRegistrationType']);

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($entryYear !== null) {
                $this->applyCohortYearFilter($query, $entryYear);
            }

            if ($registrationType !== null && $registrationType !== 'all') {
                if ($registrationType === 'new') {
                    if ($hasTransferTypeCol) {
                        $query->where(static function (Builder $builder) use ($hasTransferStatusCol): void {
                            $builder->whereNull('transfer_type')->orWhere('transfer_type', '');
                            if ($hasTransferStatusCol) {
                                $builder->where(static fn (Builder $q): Builder => $q->whereNull('transfer_status')->orWhere('transfer_status', ''));
                            }
                        });
                    }
                } elseif ($hasTransferTypeCol) {
                    $query->where('transfer_type', $registrationType);
                }
            }

            $students = $query->orderBy('nim')->get();
            $rowNo = 1;

            foreach ($students as $student) {
                $typeLabel = $hasTransferTypeCol && filled($student->transfer_type)
                    ? TransferStudentService::transferTypeLabel((string) $student->transfer_type)
                    : (string) ($student->registrationType?->name ?: $student->refRegistrationType?->name ?: TransferStudentService::transferTypeLabel(null));

                $originGpaRaw = $hasOriginIpkCol
                    ? $student->origin_ipk
                    : ($hasOriginGpaCol ? $student->getAttribute('origin_gpa') : null);
                $originGpaLabel = $originGpaRaw !== null && is_numeric($originGpaRaw)
                    ? number_format((float) $originGpaRaw, 2, '.', '')
                    : '-';

                $recognizedCredits = $hasRecCreditsCol
                    ? (int) ($student->recognized_transfer_credits ?? 0)
                    : ($hasRecCreditsAltCol ? (int) ($student->getAttribute('recognized_credits') ?? 0) : 0);

                $entryPeriodCode = (string) ($student->entry_period_code ?: $student->entryPeriod?->code ?: '-');
                $eduLevel = (string) ($student->studyProgram?->degree_level ?: '-');
                $prodiName = (string) ($student->studyProgram?->name ?: '-');
                $originUniv = $hasOriginUnivCol && filled($student->origin_university) ? (string) $student->origin_university : '-';
                $originProdi = $hasOriginProdiCol && filled($student->origin_study_program) ? (string) $student->origin_study_program : '-';

                $rows[] = [
                    'no' => $rowNo++,
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'entry_period_code' => $entryPeriodCode,
                    'education_level' => $eduLevel,
                    'study_program' => $prodiName,
                    'registration_type' => $typeLabel,
                    'origin_university' => $originUniv,
                    'origin_study_program' => $originProdi,
                    'origin_gpa' => $originGpaLabel,
                    'recognized_credits' => $recognizedCredits,
                ];

                $excelRows[] = [
                    (string) ($rowNo - 1),
                    (string) ($student->nim ?: '-'),
                    (string) ($student->full_name ?: '-'),
                    $entryPeriodCode,
                    $eduLevel,
                    $prodiName,
                    $typeLabel,
                    $originUniv,
                    $originProdi,
                    $originGpaLabel,
                    (string) $recognizedCredits,
                ];
            }
        }

        $regOptions = TransferStudentService::registrationTypeOptions();
        $regHeading = ($registrationType !== null && $registrationType !== 'all')
            ? mb_strtoupper($regOptions[$registrationType] ?? $registrationType)
            : __('academic_reports.transfer_students.all_registration_types');
        $unitHeading = mb_strtoupper($this->resolveUnitDisplayLabel($unitKey));
        $cohortHeading = $entryYear !== null
            ? __('academic_reports.transfer_students.cohort_prefix', ['year' => $entryYear])
            : __('academic_reports.transfer_students.all_cohorts');

        return [
            'title' => __('academic_reports.transfer_students.toolbar_title'),
            'heading' => __('academic_reports.transfer_students.report_title'),
            'subheading_registration' => $regHeading,
            'subheading_unit' => $unitHeading,
            'subheading_cohort' => $cohortHeading,
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'rows' => $rows,
            'excel_headers' => [
                __('academic_reports.transfer_students.columns.no'),
                __('academic_reports.transfer_students.columns.nim'),
                __('academic_reports.transfer_students.columns.name'),
                __('academic_reports.transfer_students.columns.entry_period'),
                __('academic_reports.transfer_students.columns.education_level'),
                __('academic_reports.transfer_students.columns.study_program'),
                __('academic_reports.transfer_students.columns.registration_type'),
                __('academic_reports.transfer_students.columns.origin_university'),
                __('academic_reports.transfer_students.columns.origin_study_program'),
                __('academic_reports.transfer_students.columns.origin_gpa'),
                __('academic_reports.transfer_students.columns.recognized_credits'),
            ],
            'excel_rows' => $excelRows,
            'back_url' => TransferStudentsReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'daftar-mahasiswa-pindahan',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Daftar Cekal (GET /academic/rep-cekalmhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentBlocksReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (is_numeric($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $rows = [];

        if (Schema::hasTable('student_semester_statuses')) {
            $hasAcademic = Schema::hasColumn('student_semester_statuses', 'is_held_academic');
            $hasStudentAffairs = Schema::hasColumn('student_semester_statuses', 'is_held_student_affairs');
            $hasFinance = Schema::hasColumn('student_semester_statuses', 'is_held_finance');
            $hasLibrary = Schema::hasColumn('student_semester_statuses', 'is_held_library');

            if ($hasAcademic || $hasStudentAffairs || $hasFinance || $hasLibrary) {
                $query = StudentSemesterStatus::query()
                    ->with(['student.studyProgram', 'academicPeriod']);

                if ($periodId !== null) {
                    $query->where('ref_academic_period_id', $periodId);
                }

                if (filled($unitKey)) {
                    $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                    if ($programIds === []) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereHas('student', static function (Builder $builder) use ($programIds): void {
                            $builder->withoutUnitScope()->whereIn('study_program_id', $programIds);
                        });
                    }
                }

                $query->where(static function (Builder $builder) use ($hasAcademic, $hasStudentAffairs, $hasFinance, $hasLibrary): void {
                    $first = true;
                    foreach ([
                        'is_held_academic' => $hasAcademic,
                        'is_held_student_affairs' => $hasStudentAffairs,
                        'is_held_finance' => $hasFinance,
                        'is_held_library' => $hasLibrary,
                    ] as $col => $exists) {
                        if (! $exists) {
                            continue;
                        }
                        if ($first) {
                            $builder->where($col, true);
                            $first = false;
                        } else {
                            $builder->orWhere($col, true);
                        }
                    }
                });

                $records = $query->get()->sortBy(static fn (StudentSemesterStatus $s): string => (string) ($s->student?->nim ?? ''))->values();
                $blockedText = __('academic_reports.student_blocks.blocked_label');
                $rowNo = 1;

                foreach ($records as $record) {
                    $student = $record->student;
                    if (! $student instanceof Student) {
                        continue;
                    }

                    $bAcademic = $hasAcademic && (bool) $record->is_held_academic;
                    $bAffairs = $hasStudentAffairs && (bool) $record->is_held_student_affairs;
                    $bFinance = $hasFinance && (bool) $record->is_held_finance;
                    $bLibrary = $hasLibrary && (bool) $record->is_held_library;

                    $rows[] = [
                        'no' => $rowNo++,
                        'name' => (string) ($student->full_name ?: '-'),
                        'nim' => (string) ($student->nim ?: '-'),
                        'blocked_academic' => $bAcademic,
                        'blocked_student_affairs' => $bAffairs,
                        'blocked_finance' => $bFinance,
                        'blocked_library' => $bLibrary,
                        'academic_label' => $bAcademic ? $blockedText : '',
                        'student_affairs_label' => $bAffairs ? $blockedText : '',
                        'finance_label' => $bFinance ? $blockedText : '',
                        'library_label' => $bLibrary ? $blockedText : '',
                    ];
                }
            }
        }

        $prodiLabel = mb_strtoupper($this->resolveUnitDisplayLabel($unitKey));
        $periodLabel = mb_strtoupper($this->resolvePeriodName($periodId));

        return [
            'title' => __('academic_reports.student_blocks.toolbar_title'),
            'heading' => __('academic_reports.student_blocks.report_title'),
            'subheading_program' => __('academic_reports.student_blocks.program_prefix', ['program' => $prodiLabel]),
            'subheading_period' => __('academic_reports.student_blocks.period_prefix', ['period' => $periodLabel]),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'rows' => $rows,
            'back_url' => StudentBlocksReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'daftar-cekal-mahasiswa',
        ];
    }

    /**
     * Build multi-student payload for Laporan > Mahasiswa > Transkrip Sementara (GET /academic/rep-transkripsmt).
     *
     * Supports single student OR batch cohort (1 page per student), failed courses hide/show toggle,
     * dot-decimal IPK (e.g. 3.78), and dual Dean & Head of Study Program signer blocks.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildTemporaryTranscriptData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentStatus = filled($filters['student_status'] ?? null)
            ? trim((string) $filters['student_status'])
            : (filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null);
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $failedMode = strtolower(trim((string) ($filters['failed_courses_mode'] ?? 'hide'))) === 'show' ? 'show' : 'hide';
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'show_signature', true);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $students = $this->queryTranscriptStudents($unitKey, $entryYear, $studentStatus, $studentId, null);
        $dateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
        $cityDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$dateLabel : $dateLabel;

        $formattedStudents = [];
        foreach ($students as $student) {
            $courseData = $this->resolveStudentTranscriptCourses($student, includeFailed: $failedMode === 'show');
            $rows = [];
            foreach ($courseData['rows'] as $idx => $item) {
                $rows[] = [
                    'no' => $idx + 1,
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'hm' => $item['hm'],
                    'am' => number_format($item['am'], 2, '.', ''),
                    'sks' => $item['sks'],
                    'bobot' => $this->formatCleanNumber($item['m']),
                ];
            }

            $dean = $this->resolveSignerDetails(
                filled($student->studyProgram?->faculty?->dean_name)
                    ? (string) $student->studyProgram->faculty->dean_name
                    : '',
                $useSignature,
            );
            $kaprodi = $this->resolveSignerDetails(
                filled($student->studyProgram?->head_of_program_name)
                    ? (string) $student->studyProgram->head_of_program_name
                    : '',
                $useSignature,
            );

            $birthDateLabel = $student->birth_date !== null
                ? $student->birth_date->locale(app()->getLocale())->translatedFormat('j F Y')
                : '-';
            $cohortLabel = filled($student->cohort_year)
                ? (string) $student->cohort_year
                : (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-');

            $formattedStudents[] = [
                'study_program' => (string) ($student->studyProgram?->name ?: '-'),
                'education_level' => $this->transcriptAndKhsService->resolveEducationLevelLabel($student->studyProgram),
                'nim' => (string) ($student->nim ?: '-'),
                'full_name' => (string) ($student->full_name ?: '-'),
                'birth_place' => (string) ($student->birth_place ?: '-'),
                'birth_date' => $birthDateLabel,
                'entry_year' => $cohortLabel,
                'rows' => $rows,
                'thesis_title' => $this->resolveStudentThesisTitle($student),
                'total_sks_taken' => $courseData['total_sks_taken'],
                'total_sks_passed' => $courseData['total_sks_passed'],
                'total_quality_points' => $this->formatCleanNumber($courseData['total_quality_points']),
                'ipk' => number_format($courseData['ipk'], 2, '.', ''),
                'city_date_label' => $cityDateLabel,
                'dean' => [
                    'title' => __('academic_reports.temporary_transcript.signers.dean'),
                    'name' => $dean['name'],
                    'id_label' => $dean['id_label'],
                    'signature_url' => $dean['signature_url'],
                ],
                'kaprodi' => [
                    'title' => __('academic_reports.temporary_transcript.signers.kaprodi'),
                    'name' => $kaprodi['name'],
                    'id_label' => $kaprodi['id_label'],
                    'signature_url' => $kaprodi['signature_url'],
                ],
            ];
        }

        return [
            'is_batch_report' => true,
            'title' => __('academic_reports.temporary_transcript.toolbar_title'),
            'heading' => __('academic_reports.temporary_transcript.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'use_signature' => $useSignature,
            'failed_courses_mode' => $failedMode,
            'kop' => $kop,
            'students' => $formattedStudents,
            'back_url' => TemporaryTranscriptReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'transkrip-sementara',
        ];
    }

    /**
     * Resolve max leave and max study semesters by degree code from ref_university_education_levels.
     *
     * @return array<string, array{max_leave: int, max_study: int}>
     */
    public function resolveEducationLevelThresholdsMap(): array
    {
        $map = [];

        if (Schema::hasTable('ref_university_education_levels')) {
            foreach (RefUniversityEducationLevel::query()->get() as $level) {
                $code = strtoupper(trim((string) $level->degree_code));
                if ($code !== '') {
                    $map[$code] = [
                        'max_leave' => max(1, (int) ($level->max_leave_semesters ?: 2)),
                        'max_study' => max(2, (int) ($level->max_study_semesters ?: 14)),
                    ];
                }
            }
        }

        return $map;
    }

    /**
     * Default max leave & study semester thresholds by degree level code.
     *
     * @return array{max_leave: int, max_study: int}
     */
    public function defaultThresholdsForDegree(string $degreeCode): array
    {
        $upper = strtoupper(trim($degreeCode));

        return [
            'max_leave' => 2,
            'max_study' => match ($upper) {
                'D3' => 10,
                'S2', 'PROFESI' => 4,
                'S3' => 12,
                default => 14,
            },
        ];
    }

    /**
     * Query matching students for Official or Temporary Transcript generation (single or batch).
     *
     * @return Collection<int, Student>
     */
    public function queryTranscriptStudents(
        ?string $unitKey,
        ?string $entryYear,
        ?string $studentStatus,
        ?int $studentId,
        ?int $yudisiumPeriodId,
    ): Collection {
        if (! Schema::hasTable('academic_students')) {
            return collect();
        }

        $query = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram.faculty', 'entryPeriod']);

        if ($studentId !== null) {
            $query->whereKey($studentId);

            return $query->get();
        }

        if ($yudisiumPeriodId !== null && Schema::hasTable('yudisium_applications')) {
            $yudisiumStudentIds = YudisiumApplication::query()
                ->where('yudisium_period_id', $yudisiumPeriodId)
                ->pluck('student_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($yudisiumStudentIds === []) {
                return collect();
            }

            $query->whereIn('id', $yudisiumStudentIds);
        }

        if (filled($unitKey)) {
            $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
            if ($programIds === []) {
                return collect();
            }
            $query->whereIn('study_program_id', $programIds);
        }

        if (filled($entryYear)) {
            $this->applyCohortYearFilter($query, (string) $entryYear);
        }

        if (filled($studentStatus)) {
            $statusCode = trim((string) $studentStatus);
            $legacy = StudentStatusCode::tryFrom($statusCode)?->toLegacyStudentStatus()->value;
            $hasStatusCode = Schema::hasColumn('academic_students', 'status_code');

            $query->where(static function (Builder $builder) use ($statusCode, $legacy, $hasStatusCode): void {
                if ($hasStatusCode) {
                    $builder->where('status_code', $statusCode);
                    if ($legacy !== null) {
                        $builder->orWhere('status', $legacy);
                    }
                } else {
                    $builder->where('status', $legacy ?? $statusCode);
                }
            });
        }

        return $query->orderBy('nim')->limit(200)->get();
    }

    /**
     * Collect deduplicated transcript course rows (enrollments + recognized grade conversions)
     * with totals and GPA for a student.
     *
     * @return array{
     *     rows: list<array{code: string, name: string, sks: int, hm: string, am: float, m: float, is_passed: bool}>,
     *     total_sks_taken: int,
     *     total_sks_passed: int,
     *     total_quality_points: float,
     *     ipk: float
     * }
     */
    public function resolveStudentTranscriptCourses(Student $student, bool $includeFailed = false): array
    {
        $byCourseKey = [];

        if (Schema::hasTable('lecture_class_enrollments')) {
            $enrollments = $this->progressService->queryStudentEnrollments($student)
                ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
                ->get();

            foreach ($enrollments as $enrollment) {
                if (! filled($enrollment->grade_letter) || $enrollment->grade_point === null) {
                    continue;
                }

                $course = $enrollment->lectureClass?->course;
                $code = (string) ($course?->code ?? '-');
                $name = (string) ($course?->name ?? '-');
                $key = $course !== null ? 'course:'.$course->getKey() : 'code:'.$code;

                $sks = $this->progressService->resolveEnrollmentCredits($enrollment);
                $am = (float) $enrollment->grade_point;
                $isPassed = $this->transcriptAndKhsService->isEnrollmentPassed($enrollment);

                if (! isset($byCourseKey[$key]) || $am >= $byCourseKey[$key]['am']) {
                    $byCourseKey[$key] = [
                        'code' => $code,
                        'name' => $name,
                        'sks' => $sks,
                        'hm' => (string) $enrollment->grade_letter,
                        'am' => $am,
                        'm' => round($sks * $am, 2),
                        'is_passed' => $isPassed,
                    ];
                }
            }
        }

        if (Schema::hasTable('student_grade_conversions')) {
            $conversions = StudentGradeConversion::query()
                ->where('student_id', $student->getKey())
                ->with('course')
                ->get();

            foreach ($conversions as $conversion) {
                if (! filled($conversion->grade_letter)) {
                    continue;
                }

                $code = (string) ($conversion->target_course_code ?: $conversion->course?->code ?: $conversion->origin_course_code ?: '-');
                $name = (string) ($conversion->target_course_name ?: $conversion->course?->name ?: $conversion->origin_course_name ?: '-');
                $key = $conversion->course_id !== null ? 'course:'.$conversion->course_id : 'conv:'.$code;
                $sks = max(1, (int) ($conversion->target_credits ?: $conversion->origin_credits ?: 2));
                $am = (float) ($conversion->grade_point ?? 0.0);
                $isPassed = (bool) ($conversion->is_passed ?? ($am > 0));

                if (! isset($byCourseKey[$key]) || $am >= $byCourseKey[$key]['am']) {
                    $byCourseKey[$key] = [
                        'code' => $code,
                        'name' => $name,
                        'sks' => $sks,
                        'hm' => (string) $conversion->grade_letter,
                        'am' => $am,
                        'm' => round($sks * $am, 2),
                        'is_passed' => $isPassed,
                    ];
                }
            }
        }

        $allItems = array_values($byCourseKey);
        usort($allItems, static fn (array $a, array $b): int => strcmp($a['code'], $b['code']));

        $totalSksTaken = 0;
        $totalSksPassed = 0;
        $totalQualityPoints = 0.0;
        $visibleRows = [];

        foreach ($allItems as $item) {
            $totalSksTaken += $item['sks'];
            if ($item['is_passed']) {
                $totalSksPassed += $item['sks'];
            }

            if ($includeFailed || $item['is_passed']) {
                $visibleRows[] = $item;
                $totalQualityPoints += $item['m'];
            }
        }

        $denomSks = $includeFailed ? $totalSksTaken : $totalSksPassed;
        $ipk = $denomSks > 0
            ? round(min(4.00, $totalQualityPoints / $denomSks), 2)
            : 0.00;

        return [
            'rows' => $visibleRows,
            'total_sks_taken' => $totalSksTaken,
            'total_sks_passed' => $totalSksPassed,
            'total_quality_points' => round($totalQualityPoints, 2),
            'ipk' => $ipk,
        ];
    }

    /**
     * Resolve student's thesis title from final_theses or academic_final_projects.
     */
    public function resolveStudentThesisTitle(Student $student): string
    {
        if (Schema::hasTable('final_theses')) {
            $title = FinalThesis::query()
                ->where('student_id', $student->getKey())
                ->orderByDesc('id')
                ->value('title');

            if (filled($title)) {
                return trim((string) $title);
            }
        }

        if (Schema::hasTable('academic_final_projects')) {
            $title = FinalProject::query()
                ->where('student_id', $student->getKey())
                ->orderByDesc('id')
                ->value('title');

            if (filled($title)) {
                return trim((string) $title);
            }
        }

        return '';
    }

    /**
     * Resolve official transcript number from yudisium_applications if present.
     */
    public function resolveStudentTranscriptNumber(Student $student, ?int $yudisiumPeriodId = null): string
    {
        if (! Schema::hasTable('yudisium_applications') || ! Schema::hasColumn('yudisium_applications', 'transcript_number')) {
            return '';
        }

        $query = YudisiumApplication::query()->where('student_id', $student->getKey());
        if ($yudisiumPeriodId !== null) {
            $query->where('yudisium_period_id', $yudisiumPeriodId);
        }

        $number = $query->orderByDesc('id')->value('transcript_number');

        return filled($number) ? trim((string) $number) : '';
    }

    /**
     * Resolve university Rector and Vice Rector I names from university_profiles (nullable safe).
     *
     * @return array{rector_name: string, vice_rector_1_name: string}
     */
    public function resolveUniversityLeadership(): array
    {
        if (Schema::hasTable('university_profiles')) {
            $profile = UniversityProfile::query()->orderBy('id')->first();
            if ($profile instanceof UniversityProfile) {
                return [
                    'rector_name' => trim((string) ($profile->rector_name ?? '')),
                    'vice_rector_1_name' => trim((string) ($profile->vice_rector_1_name ?? '')),
                ];
            }
        }

        return [
            'rector_name' => '',
            'vice_rector_1_name' => '',
        ];
    }

    /**
     * Resolve signer name, NUPTK/NIP label, and optional signature image data URI for Dean / Kaprodi.
     *
     * @return array{name: string, id_label: string, signature_url: ?string}
     */
    public function resolveSignerDetails(string $name, bool $useSignature): array
    {
        $clean = trim($name);
        $employee = null;

        if ($clean !== '' && Schema::hasTable('academic_lecturers')) {
            $employee = Employee::query()
                ->withoutUnitScope()
                ->where('full_name', $clean)
                ->first()
                ?? Employee::query()
                    ->withoutUnitScope()
                    ->where('full_name', 'like', '%'.Str::limit($clean, 40, '').'%')
                    ->first();
        }

        $idLabel = '';
        if ($employee instanceof Employee) {
            if (filled($employee->nuptk)) {
                $idLabel = __('academic_reports.temporary_transcript.signers.nuptk_prefix', ['number' => (string) $employee->nuptk]);
            } elseif (filled($employee->nip)) {
                $idLabel = __('academic_reports.temporary_transcript.signers.nip_prefix', ['number' => (string) $employee->nip]);
            } elseif (filled($employee->nidn)) {
                $idLabel = __('academic_reports.temporary_transcript.signers.nip_prefix', ['number' => (string) $employee->nidn]);
            }
        }

        $signatureUrl = ($useSignature && $employee instanceof Employee && filled($employee->signature_path))
            ? $this->encodePublicImageDataUri((string) $employee->signature_path)
            : null;

        return [
            'name' => $clean !== '' ? $clean : '........................................',
            'id_label' => $idLabel,
            'signature_url' => $signatureUrl,
        ];
    }

    /**
     * KRS status filter options for Status KRS Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function krsStatusFilterOptions(): array
    {
        return [
            'not_taken' => __('academic_reports.krs_status.statuses.not_taken'),
            'taken' => __('academic_reports.krs_status.statuses.taken'),
        ];
    }

    /**
     * KRS validation filter options for Status KRS Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function krsValidationFilterOptions(): array
    {
        return [
            'unvalidated' => __('academic_reports.krs_status.validations.unvalidated'),
            'validated' => __('academic_reports.krs_status.validations.validated'),
        ];
    }

    /**
     * Check whether an active KTM front background image has been uploaded in academic_app_settings.
     */
    public function hasKtmBackgroundImage(): bool
    {
        return $this->resolveKtmBackgroundDataUri() !== null;
    }

    /**
     * Resolve uploaded KTM front background image from academic_app_settings.ktm_front_bg_path
     * as a base64 data URI for reliable offline DomPDF rendering.
     */
    public function resolveKtmBackgroundDataUri(): ?string
    {
        if (
            ! Schema::hasTable('academic_app_settings')
            || ! Schema::hasColumn('academic_app_settings', 'ktm_front_bg_path')
        ) {
            return null;
        }

        $path = AcademicAppSetting::query()->orderBy('id')->value('ktm_front_bg_path');

        return filled($path) ? $this->encodePublicImageDataUri((string) $path) : null;
    }

    /**
     * Build multi-student formal diploma payload for Laporan > Mahasiswa > Ijazah Mahasiswa
     * (GET /academic/rep-ijazah, streaming DomPDF A4 landscape by default).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDiplomaPdfData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $yudisiumPeriodId = is_numeric($filters['yudisium_period_id'] ?? null) ? (int) $filters['yudisium_period_id'] : null;
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;

        $kop = $this->buildInstitutionKop();
        $leadership = $this->resolveUniversityLeadership();
        $students = $this->queryTranscriptStudents($unitKey, $entryYear, null, $studentId, $yudisiumPeriodId);

        $yudisiumByStudent = collect();
        if ($students->isNotEmpty() && Schema::hasTable('yudisium_applications')) {
            $appQuery = YudisiumApplication::query()
                ->whereIn('student_id', $students->pluck('id')->all())
                ->orderByDesc('id');
            if ($yudisiumPeriodId !== null) {
                $appQuery->where('yudisium_period_id', $yudisiumPeriodId);
            }
            $yudisiumByStudent = $appQuery->get()->unique('student_id')->keyBy('student_id');
        }

        $locale = app()->getLocale();
        $defaultIssueDate = now()->locale($locale)->translatedFormat('j F Y');
        $issueCity = $kop['city'] !== '' ? $kop['city'] : $kop['institution_name'];

        $formattedStudents = [];
        foreach ($students as $student) {
            /** @var YudisiumApplication|null $yudisium */
            $yudisium = $yudisiumByStudent->get($student->getKey());
            $program = $student->studyProgram;

            $diplomaNumber = (string) (
                $yudisium?->diploma_number
                ?: $yudisium?->pisn_number
                ?: (Schema::hasColumn('academic_students', 'diploma_number') ? $student->diploma_number : '')
                ?: '-'
            );

            $birthDateLabel = $student->birth_date !== null
                ? $student->birth_date->locale($locale)->translatedFormat('j F Y')
                : '-';

            $accreditationRaw = trim((string) ($program?->accreditation_rank ?: $program?->accreditation ?: ''));
            $accreditationStatus = $accreditationRaw !== ''
                ? __('academic_reports.diploma.accreditation_default').' '.mb_strtoupper($accreditationRaw)
                : __('academic_reports.diploma.accreditation_default');

            $accreditationSk = trim((string) ($program?->accreditation_decree_number ?: ''));
            $accreditationDateLabel = $program?->accreditation_decree_date !== null
                ? $program->accreditation_decree_date->locale($locale)->translatedFormat('j F Y')
                : '';

            $degreeTitle = trim((string) ($program?->degree_title ?: ''));
            if ($degreeTitle === '') {
                $degreeTitle = match (strtoupper(trim((string) ($program?->degree_level ?? 'S1')))) {
                    'D3' => 'Ahli Madya',
                    'D4' => 'Sarjana Terapan',
                    'S2' => 'Magister',
                    'S3' => 'Doktor',
                    default => 'Sarjana',
                };
            }
            $degreeAbbr = trim((string) ($program?->degree_short_title ?: ''));

            $issueDateCarbon = $yudisium?->diploma_date ?? $yudisium?->graduation_date;
            $issueDateLabel = $issueDateCarbon !== null
                ? $issueDateCarbon->locale($locale)->translatedFormat('j F Y')
                : $defaultIssueDate;

            $deanName = trim((string) ($program?->faculty?->dean_name ?: ''));
            $rectorName = $leadership['rector_name'];

            $formattedStudents[] = [
                'diploma_number' => $diplomaNumber,
                'name' => (string) ($student->full_name ?: '-'),
                'nim' => (string) ($student->nim ?: '-'),
                'birth_date_label' => $birthDateLabel,
                'birth_place' => (string) ($student->birth_place ?: '-'),
                'study_program_name' => (string) ($program?->name ?: '-'),
                'accreditation_status' => $accreditationStatus,
                'accreditation_sk' => $accreditationSk,
                'accreditation_date_label' => $accreditationDateLabel,
                'faculty_name' => (string) ($program?->faculty?->name ?: '-'),
                'degree_title_upper' => mb_strtoupper($degreeTitle),
                'degree_abbr' => $degreeAbbr,
                'issue_city' => $issueCity,
                'issue_date_label' => $issueDateLabel,
                'dean_name' => $deanName !== '' ? $deanName : '........................................',
                'rector_name' => $rectorName !== '' ? $rectorName : '........................................',
                'institution_name' => $kop['institution_name'],
            ];
        }

        return [
            'title' => __('academic_reports.diploma.toolbar_title'),
            'heading' => __('academic_reports.diploma.heading'),
            'orientation' => 'landscape',
            'use_kop' => false,
            'show_kop' => false,
            'kop' => $kop,
            'students' => $formattedStudents,
            'back_url' => StudentDiplomaReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'ijazah-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Status KRS Mahasiswa (GET /academic/rep-krsmhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildKrsStatusReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $lectureSystemId = is_numeric($filters['lecture_system_id'] ?? null)
            ? (int) $filters['lecture_system_id']
            : (is_numeric($filters['study_system'] ?? null) ? (int) $filters['study_system'] : null);
        $krsStatus = strtolower(trim((string) ($filters['krs_status'] ?? 'not_taken'))) === 'taken' ? 'taken' : 'not_taken';
        $krsValidation = strtolower(trim((string) ($filters['krs_validation'] ?? 'unvalidated'))) === 'validated' ? 'validated' : 'unvalidated';
        $belowSksLimit = $this->resolveBooleanFilter($filters, 'below_sks_limit', 'under_sks', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $rows = [];

        if (Schema::hasTable('academic_students')) {
            $query = Student::query()
                ->withoutUnitScope()
                ->with([
                    'studyProgram',
                    'academicAdvisor',
                    'advisorLecturer',
                    'semesterStatuses',
                ]);

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($entryYear !== null) {
                $this->applyCohortYearFilter($query, $entryYear);
            }

            if ($lectureSystemId !== null && Schema::hasColumn('academic_students', 'lecture_system_id')) {
                $query->where('lecture_system_id', $lectureSystemId);
            }

            $students = $query->orderBy('study_program_id')->orderBy('nim')->get();

            $enrolledSksByStudent = [];
            if ($periodId !== null && $students->isNotEmpty() && Schema::hasTable('lecture_class_enrollments')) {
                $enrollments = LectureClassEnrollment::query()
                    ->whereIn('student_id', $students->pluck('id')->all())
                    ->whereHas('lectureClass', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                    ->with('lectureClass.course')
                    ->get();

                foreach ($enrollments as $enrollment) {
                    $sid = (int) $enrollment->student_id;
                    $enrolledSksByStudent[$sid] = ($enrolledSksByStudent[$sid] ?? 0)
                        + $this->progressService->resolveEnrollmentCredits($enrollment);
                }
            }

            $rowNo = 1;
            foreach ($students as $student) {
                $sid = (int) $student->getKey();
                /** @var StudentSemesterStatus|null $akm */
                $akm = $periodId !== null
                    ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                    : null;

                $enrolledSks = $enrolledSksByStudent[$sid] ?? 0;
                $totalSks = $enrolledSks > 0 ? $enrolledSks : (int) ($akm?->semester_credits ?? 0);
                $maxSks = (int) ($akm?->max_credit_limit ?: 24);

                $hasTakenKrs = $enrolledSks > 0
                    || $totalSks > 0
                    || (bool) ($akm?->is_krs_submitted ?? false)
                    || (bool) ($akm?->is_krs_approved ?? false);

                $isValidated = (bool) ($akm?->is_krs_approved ?? false)
                    || ($akm instanceof StudentSemesterStatus && $akm->krs_status === StudentSemesterStatus::KRS_APPROVED);

                if ($krsStatus === 'not_taken' && $hasTakenKrs) {
                    continue;
                }

                if ($krsStatus === 'taken') {
                    if (! $hasTakenKrs) {
                        continue;
                    }
                    if ($krsValidation === 'validated' && ! $isValidated) {
                        continue;
                    }
                    if ($krsValidation === 'unvalidated' && $isValidated) {
                        continue;
                    }
                }

                if ($belowSksLimit && $totalSks >= $maxSks) {
                    continue;
                }

                $advisor = $this->resolveAdvisorForStudent($student, $akm);
                $studentStatusCode = $this->stringifyEnumOrScalar($student->status_code, 'A');
                $semesterStatusCode = $akm instanceof StudentSemesterStatus
                    ? $this->stringifyEnumOrScalar($akm->status_code, 'N')
                    : 'N';

                $rows[] = [
                    'no' => $rowNo++,
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'study_program' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                    'advisor_name' => $advisor['name'],
                    'student_status_code' => $studentStatusCode,
                    'semester_status_code' => $semesterStatusCode,
                    'total_sks' => $totalSks,
                    'max_sks' => $maxSks,
                ];
            }
        }

        $statusSuffix = $krsStatus === 'taken'
            ? __('academic_reports.krs_status.status_suffix_taken')
            : __('academic_reports.krs_status.status_suffix_not_taken');
        $lectureSystems = $this->getLectureSystemOptions();
        $systemLabel = $lectureSystemId !== null
            ? ($lectureSystems[$lectureSystemId] ?? __('academic_reports.common.all_label'))
            : __('academic_reports.common.all_label');

        return [
            'title' => __('academic_reports.krs_status.toolbar_title'),
            'heading' => __('academic_reports.krs_status.report_title_prefix').' - '.$statusSuffix,
            'subheading_period' => mb_strtoupper($this->resolvePeriodName($periodId)),
            'subheading_unit' => mb_strtoupper($this->resolveUnitDisplayLabel($unitKey)),
            'subheading_cohort' => $entryYear !== null
                ? __('academic_reports.krs_status.cohort_prefix', ['year' => $entryYear])
                : __('academic_reports.krs_status.all_cohorts'),
            'subheading_system' => mb_strtoupper($systemLabel),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'rows' => $rows,
            'back_url' => KrsStatusReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'status-krs-mahasiswa',
        ];
    }

    /**
     * Build multi-student CR80 KTM card PDF payload for Laporan > Mahasiswa > KTM Per Mahasiswa
     * (GET /academic/rep-ktm, 3 cards per A4 portrait page via DomPDF).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentCardPdfData(array $filters): array
    {
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $entryPeriodId = is_numeric($filters['entry_period_id'] ?? null) ? (int) $filters['entry_period_id'] : null;
        $validUntilRaw = filled($filters['valid_until'] ?? null) ? trim((string) $filters['valid_until']) : null;

        $kop = $this->buildInstitutionKop();
        $backgroundUri = $this->resolveKtmBackgroundDataUri();
        $locale = app()->getLocale();

        $validityLabel = __('academic_reports.student_card.valid_default');
        if ($validUntilRaw !== null) {
            try {
                $parsed = Carbon::parse($validUntilRaw);
                $validityLabel = __('academic_reports.student_card.valid_until_prefix', [
                    'date' => $parsed->locale($locale)->translatedFormat('j F Y'),
                ]);
            } catch (Throwable) {
                $validityLabel = __('academic_reports.student_card.valid_until_prefix', ['date' => $validUntilRaw]);
            }
        }

        $cards = [];
        if (Schema::hasTable('academic_students')) {
            $query = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty', 'entryPeriod']);

            if ($studentId !== null) {
                $query->whereKey($studentId);
            } else {
                if (filled($unitKey)) {
                    $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                    if ($programIds === []) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereIn('study_program_id', $programIds);
                    }
                }

                if ($entryPeriodId !== null && Schema::hasColumn('academic_students', 'entry_period_id')) {
                    $periodCode = Schema::hasTable('ref_academic_periods')
                        ? AcademicPeriod::query()->whereKey($entryPeriodId)->value('code')
                        : null;

                    $query->where(static function (Builder $builder) use ($entryPeriodId, $periodCode): void {
                        $builder->where('entry_period_id', $entryPeriodId);
                        if (filled($periodCode) && Schema::hasColumn('academic_students', 'entry_period_code')) {
                            $builder->orWhere('entry_period_code', (string) $periodCode);
                        }
                    });
                }
            }

            $students = $query->orderBy('nim')->limit(150)->get();
            foreach ($students as $student) {
                $photoUri = filled($student->photo_path)
                    ? $this->encodePublicImageDataUri((string) $student->photo_path)
                    : null;

                $birthPlace = trim((string) ($student->birth_place ?: ''));
                $birthDate = $student->birth_date !== null
                    ? $student->birth_date->locale($locale)->translatedFormat('d M Y')
                    : '';
                $birthInfo = implode(' / ', array_filter([$birthPlace, $birthDate])) ?: '-';

                $facultyName = trim((string) ($student->studyProgram?->faculty?->name ?: ''));
                $prodiName = trim((string) ($student->studyProgram?->name ?: ''));
                $facultyProgram = implode(' / ', array_filter([$facultyName, $prodiName])) ?: '-';

                $entryPeriodLabel = (string) (
                    $student->entryPeriod?->name
                    ?: $student->entry_period_code
                    ?: $student->cohort_year
                    ?: '-'
                );

                $cards[] = [
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'birth_info' => $birthInfo,
                    'faculty_program' => $facultyProgram,
                    'entry_period_label' => $entryPeriodLabel,
                    'validity_label' => $validityLabel,
                    'photo_data_uri' => $photoUri,
                ];
            }
        }

        return [
            'title' => __('academic_reports.student_card.toolbar_title'),
            'heading' => __('academic_reports.student_card.heading'),
            'orientation' => 'portrait',
            'use_kop' => false,
            'show_kop' => false,
            'kop' => $kop,
            'background_data_uri' => $backgroundUri,
            'has_background' => $backgroundUri !== null,
            'cards' => $cards,
            'card_pages' => $cards !== [] ? array_chunk($cards, 3) : [],
            'back_url' => StudentCardReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'ktm-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Rekap Absensi Mahasiswa (GET /academic/rep-rekapabsenmhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAttendanceRecapReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (is_numeric($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : null);
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $classesPayload = [];

        if (Schema::hasTable('lecture_classes')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with([
                    'academicPeriod',
                    'studyProgram',
                    'course',
                    'lecturers.employee',
                    'sessions',
                    'enrollments.student',
                ]);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($lecturerId !== null) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
            $curriculumSemesters = $this->buildCurriculumSemesterLookup($classes);

            $hasAttendanceTable = Schema::hasTable('lecture_class_session_student_attendances');
            $hasValidCol = $hasAttendanceTable && Schema::hasColumn('lecture_class_session_student_attendances', 'is_valid');

            $allSessionIds = $classes->flatMap(static fn (LectureClass $c) => $c->sessions->pluck('id'))->unique()->values()->all();
            $attendancesBySession = collect();
            if ($hasAttendanceTable && $allSessionIds !== []) {
                $attendancesBySession = LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $allSessionIds)
                    ->get()
                    ->groupBy('lecture_class_session_id');
            }

            foreach ($classes as $class) {
                $sessionIds = $class->sessions->pluck('id')->all();
                $meetingTotal = $class->sessions->count() > 0
                    ? $class->sessions->count()
                    : max(1, (int) ($class->meeting_count ?: 16));

                // Aggregate attendance counters per student_id / student_nim
                $countsByKey = [];
                foreach ($sessionIds as $sessionId) {
                    foreach ($attendancesBySession->get($sessionId, collect()) as $att) {
                        $studentKey = $att->student_id !== null
                            ? 'id:'.(int) $att->student_id
                            : 'nim:'.trim((string) $att->student_nim);

                        if (! isset($countsByKey[$studentKey])) {
                            $countsByKey[$studentKey] = [
                                'valid_a' => 0, 'valid_h' => 0, 'valid_i' => 0, 'valid_s' => 0,
                                'invalid_a' => 0, 'invalid_h' => 0, 'invalid_i' => 0, 'invalid_s' => 0,
                            ];
                        }

                        $bucket = ($hasValidCol && $att->is_valid === false) ? 'invalid_' : 'valid_';
                        $code = match (strtolower(trim((string) $att->status))) {
                            'present', 'h', 'hadir' => 'h',
                            'excused', 'i', 'izin' => 'i',
                            'sick', 's', 'sakit' => 's',
                            default => 'a',
                        };

                        $countsByKey[$studentKey][$bucket.$code]++;
                    }
                }

                $enrollments = $class->enrollments
                    ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->student?->nim ?: $e->student_nim ?: ''))
                    ->values();

                $studentRows = [];
                $rowNo = 1;
                foreach ($enrollments as $enrollment) {
                    $keyById = $enrollment->student_id !== null ? 'id:'.(int) $enrollment->student_id : null;
                    $keyByNim = 'nim:'.trim((string) ($enrollment->student?->nim ?: $enrollment->student_nim ?: ''));
                    $c = ($keyById !== null && isset($countsByKey[$keyById]))
                        ? $countsByKey[$keyById]
                        : ($countsByKey[$keyByNim] ?? [
                            'valid_a' => 0, 'valid_h' => 0, 'valid_i' => 0, 'valid_s' => 0,
                            'invalid_a' => 0, 'invalid_h' => 0, 'invalid_i' => 0, 'invalid_s' => 0,
                        ]);

                    $pctRaw = round(($c['valid_h'] / max(1, $meetingTotal)) * 100, 2);

                    $cohort = filled($enrollment->student?->cohort_year)
                        ? (string) $enrollment->student->cohort_year
                        : (filled($enrollment->entry_year) ? (string) $enrollment->entry_year : '-');

                    $studentRows[] = [
                        'no' => $rowNo++,
                        'nim' => (string) ($enrollment->student?->nim ?: $enrollment->student_nim ?: '-'),
                        'name' => (string) ($enrollment->student?->full_name ?: $enrollment->student_name ?: '-'),
                        'cohort' => $cohort,
                        'meeting_total' => $meetingTotal,
                        'valid_a' => $c['valid_a'],
                        'valid_h' => $c['valid_h'],
                        'valid_i' => $c['valid_i'],
                        'valid_s' => $c['valid_s'],
                        'invalid_a' => $c['invalid_a'],
                        'invalid_h' => $c['invalid_h'],
                        'invalid_i' => $c['invalid_i'],
                        'invalid_s' => $c['invalid_s'],
                        'attendance_pct' => $this->formatCleanNumber($pctRaw),
                    ];
                }

                $lecturerNames = $class->lecturers
                    ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                    ->filter(static fn (string $name): bool => $name !== '')
                    ->values()
                    ->all();

                $semesterKey = sprintf('%d:%s:%d', (int) $class->study_program_id, (string) $class->curriculum_year, (int) $class->course_id);
                $semester = $curriculumSemesters[$semesterKey] ?? ($class->course?->default_semester ?: '-');

                $classesPayload[] = [
                    'period_label' => (string) ($class->academicPeriod?->name ?: '-'),
                    'course_code' => (string) ($class->course?->code ?: '-'),
                    'course_name' => (string) ($class->course?->name ?: '-'),
                    'class_name' => (string) $class->name,
                    'lecturer_name' => $lecturerNames !== [] ? implode(', ', $lecturerNames) : '-',
                    'study_program_name' => (string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-'),
                    'sks' => LectureClassService::formatSksNumber($class->effective_credits),
                    'semester' => (string) $semester,
                    'meeting_total' => $meetingTotal,
                    'rows' => $studentRows,
                ];
            }
        }

        return [
            'title' => __('academic_reports.attendance_recap.toolbar_title'),
            'heading' => __('academic_reports.attendance_recap.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'back_url' => AttendanceRecapReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rekap-presensi-mahasiswa',
        ];
    }

    /**
     * Build multi-student, multi-semester payload for Laporan > Mahasiswa > KHS Mahasiswa Kolektif
     * (GET /academic/rep-khsmhskolektif).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildCollectiveKhsReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (is_numeric($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'show_signature', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $students = $this->queryTranscriptStudents($unitKey, $entryYear, null, $studentId, null);
        $printDateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
        $cityDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$printDateLabel : $printDateLabel;

        $formattedStudents = [];
        foreach ($students as $student) {
            $student->loadMissing(['studyProgram.faculty', 'academicAdvisor', 'advisorLecturer']);
            $collective = $this->transcriptAndKhsService->buildCollectiveKhsData($student);
            $advisor = $this->resolveAdvisorForStudent($student, $student->resolveLatestSemesterStatus());

            $kaprodiName = trim((string) ($student->studyProgram?->head_of_program_name ?: ''));
            $kaprodiEmployee = null;
            if ($kaprodiName !== '' && Schema::hasTable('academic_lecturers')) {
                $kaprodiEmployee = Employee::query()
                    ->withoutUnitScope()
                    ->where('full_name', $kaprodiName)
                    ->first()
                    ?? Employee::query()
                        ->withoutUnitScope()
                        ->where('full_name', 'like', '%'.Str::limit($kaprodiName, 40, '').'%')
                        ->first();
            }

            $idLabel = '';
            $idNumber = '';
            if ($kaprodiEmployee instanceof Employee) {
                if (filled($kaprodiEmployee->nidn)) {
                    $idLabel = 'NIDN.';
                    $idNumber = (string) $kaprodiEmployee->nidn;
                } elseif (filled($kaprodiEmployee->nip)) {
                    $idLabel = 'NIP.';
                    $idNumber = (string) $kaprodiEmployee->nip;
                }
            }

            $sigUri = ($useSignature && $kaprodiEmployee instanceof Employee && filled($kaprodiEmployee->signature_path))
                ? $this->encodePublicImageDataUri((string) $kaprodiEmployee->signature_path)
                : null;

            $semesters = [];
            foreach ($collective['semesters'] ?? [] as $sem) {
                $rows = [];
                foreach ($sem['rows'] ?? [] as $row) {
                    $rows[] = [
                        'no' => (int) $row['no'],
                        'course_name' => (string) $row['course_name'],
                        'course_code' => (string) $row['course_code'],
                        'sks' => (int) $row['credits'],
                        'hm' => (string) ($row['grade_letter'] ?? ''),
                        'nm' => (string) ($row['grade_point_id'] ?? ''),
                        'kn' => (string) ($row['bobot_id'] ?? ''),
                        'ket' => (string) ($row['notes'] ?? ''),
                    ];
                }

                $semesters[] = [
                    'heading' => __('academic_reports.collective_khs.semester_heading', [
                        'semester' => (int) ($sem['semester_number'] ?? 1),
                        'period' => (string) ($sem['period_name'] ?? '-'),
                    ]),
                    'rows' => $rows,
                    'total_sks' => (int) ($sem['total_sks'] ?? 0),
                    'total_kn' => (string) ($sem['total_bobot_id'] ?? '0,00'),
                    'ips' => (string) ($sem['ips_id'] ?? '0,00'),
                    'ipk' => (string) ($sem['ipk_id'] ?? '0,00'),
                ];
            }

            $formattedStudents[] = [
                'nim' => (string) ($student->nim ?: '-'),
                'full_name' => (string) ($student->full_name ?: '-'),
                'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                'advisor_name' => $advisor['name'],
                'semesters' => $semesters,
                'city' => $kop['city'],
                'print_date_label' => $printDateLabel,
                'city_date_label' => $cityDateLabel,
                'study_program_head_title' => __('academic_reports.khs.kaprodi_title', [
                    'program' => (string) ($student->studyProgram?->name ?: '-'),
                ]),
                'study_program_head_name' => $kaprodiName !== '' ? $kaprodiName : '........................................',
                'study_program_head_id_label' => $idLabel,
                'study_program_head_id_number' => $idNumber,
                'study_program_head_id_full' => $idNumber !== '' ? trim($idLabel.' '.$idNumber) : '',
                'signature_data_uri' => $sigUri,
            ];
        }

        return [
            'is_batch_report' => true,
            'title' => __('academic_reports.collective_khs.toolbar_title'),
            'heading' => __('academic_reports.collective_khs.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'use_signature' => $useSignature,
            'kop' => $kop,
            'students' => $formattedStudents,
            'back_url' => CollectiveKhsReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'khs-mahasiswa-kolektif',
        ];
    }

    /**
     * Meeting count options (1..16) for Monitoring Absensi Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function meetingNumberOptions(): array
    {
        $options = [];
        for ($i = 1; $i <= 16; $i++) {
            $options[(string) $i] = (string) $i;
        }

        return $options;
    }

    /**
     * Extensible student certificate type options for Surat Keterangan Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function studentCertificateTypeOptions(): array
    {
        return [
            'active' => __('academic_reports.student_certificate.types.active'),
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Monitoring Absensi Mahasiswa (GET /academic/rep-absensimhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAttendanceMonitoringReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $upToMeeting = max(1, min(16, (int) ($filters['up_to_meeting'] ?? 1)));
        $absentCount = is_numeric($filters['absent_count'] ?? null) && (int) $filters['absent_count'] > 0
            ? (int) $filters['absent_count']
            : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $rows = [];

        if (Schema::hasTable('lecture_classes')) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with(['sessions', 'enrollments.student.semesterStatuses']);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $classQuery->whereRaw('1 = 0');
                } else {
                    $classQuery->whereIn('study_program_id', $programIds);
                }
            }

            if ($lectureClassId !== null) {
                $classQuery->whereKey($lectureClassId);
            }

            if ($lecturerId !== null) {
                $classQuery->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $classQuery->get();

            $eligibleSessionIds = $classes
                ->flatMap(static fn (LectureClass $class) => $class->sessions
                    ->filter(static fn (LectureClassSession $s): bool => (int) $s->session_number <= $upToMeeting)
                    ->pluck('id'))
                ->unique()
                ->values()
                ->all();

            $studentBuckets = [];
            foreach ($classes as $class) {
                foreach ($class->enrollments as $enrollment) {
                    $student = $enrollment->student;
                    $key = $enrollment->student_id !== null
                        ? 'id:'.(int) $enrollment->student_id
                        : 'nim:'.trim((string) $enrollment->student_nim);

                    if (! isset($studentBuckets[$key])) {
                        $akm = $student !== null && $periodId !== null
                            ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                            : null;

                        $studentBuckets[$key] = [
                            'nim' => (string) ($student?->nim ?: $enrollment->student_nim ?: '-'),
                            'name' => (string) ($student?->full_name ?: $enrollment->student_name ?: '-'),
                            'email' => (string) ($student?->campus_email ?: $student?->personal_email ?: $student?->email ?: '-'),
                            'phone' => (string) ($student?->mobile_phone ?: $student?->phone ?: '-'),
                            'semester' => (int) ($akm?->semester_number ?: $student?->current_semester ?: 1),
                            'alfa_num' => 0,
                            'hadir_num' => 0,
                            'ijin_num' => 0,
                            'sakit_num' => 0,
                        ];
                    }
                }
            }

            if ($eligibleSessionIds !== [] && Schema::hasTable('lecture_class_session_student_attendances')) {
                $attendances = LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $eligibleSessionIds)
                    ->get();

                foreach ($attendances as $att) {
                    $keyById = $att->student_id !== null ? 'id:'.(int) $att->student_id : null;
                    $keyByNim = 'nim:'.trim((string) $att->student_nim);
                    $targetKey = ($keyById !== null && isset($studentBuckets[$keyById]))
                        ? $keyById
                        : (isset($studentBuckets[$keyByNim]) ? $keyByNim : null);

                    if ($targetKey === null) {
                        continue;
                    }

                    $code = match (strtolower(trim((string) $att->status))) {
                        'present', 'h', 'hadir' => 'hadir_num',
                        'excused', 'i', 'izin' => 'ijin_num',
                        'sick', 's', 'sakit' => 'sakit_num',
                        default => 'alfa_num',
                    };

                    $studentBuckets[$targetKey][$code]++;
                }
            }

            uasort($studentBuckets, static fn (array $a, array $b): int => strcmp($a['nim'], $b['nim']));

            $rowNo = 1;
            foreach ($studentBuckets as $bucket) {
                $totalAbsent = $bucket['alfa_num'] + $bucket['ijin_num'] + $bucket['sakit_num'];
                if ($absentCount !== null && $totalAbsent < $absentCount) {
                    continue;
                }

                $rows[] = [
                    'no' => $rowNo++,
                    'nim' => $bucket['nim'],
                    'name' => $bucket['name'],
                    'email' => $bucket['email'],
                    'phone' => $bucket['phone'],
                    'semester' => $bucket['semester'],
                    'alfa' => $bucket['alfa_num'] > 0 ? (string) $bucket['alfa_num'] : '',
                    'hadir' => $bucket['hadir_num'] > 0 ? (string) $bucket['hadir_num'] : '',
                    'ijin' => $bucket['ijin_num'] > 0 ? (string) $bucket['ijin_num'] : '',
                    'sakit' => $bucket['sakit_num'] > 0 ? (string) $bucket['sakit_num'] : '',
                ];
            }
        }

        return [
            'title' => __('academic_reports.attendance_monitoring.toolbar_title'),
            'heading' => __('academic_reports.attendance_monitoring.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'period' => $this->resolvePeriodName($periodId),
                'unit' => $this->resolveUnitDisplayLabel($unitKey),
                'up_to_meeting' => (string) $upToMeeting,
            ],
            'rows' => $rows,
            'back_url' => AttendanceMonitoringReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'monitoring-absensi-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Masa Studi (GET /academic/rep-masastudi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudyDurationReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentStatus = filled($filters['student_status'] ?? null) ? trim((string) $filters['student_status']) : null;
        $semesterStatus = filled($filters['semester_status'] ?? null) ? trim((string) $filters['semester_status']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $rows = [];
        $locale = app()->getLocale();

        if (Schema::hasTable('academic_students')) {
            $relations = ['studyProgram', 'entryPeriod', 'semesterStatuses.academicPeriod'];
            if (Schema::hasTable('student_exits')) {
                $relations[] = 'exitRecord';
            }

            $query = Student::query()
                ->withoutUnitScope()
                ->with($relations);

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($entryYear !== null) {
                $this->applyCohortYearFilter($query, $entryYear);
            }

            if ($studentStatus !== null) {
                $legacy = StudentStatusCode::tryFrom($studentStatus)?->toLegacyStudentStatus()->value;
                $hasStatusCode = Schema::hasColumn('academic_students', 'status_code');
                $query->where(static function (Builder $builder) use ($studentStatus, $legacy, $hasStatusCode): void {
                    if ($hasStatusCode) {
                        $builder->where('status_code', $studentStatus);
                        if ($legacy !== null) {
                            $builder->orWhere('status', $legacy);
                        }
                    } else {
                        $builder->where('status', $legacy ?? $studentStatus);
                    }
                });
            }

            if ($semesterStatus !== null && Schema::hasTable('student_semester_statuses')) {
                $query->whereHas('semesterStatuses', static function (Builder $builder) use ($periodId, $semesterStatus): void {
                    if ($periodId !== null) {
                        $builder->where('ref_academic_period_id', $periodId);
                    }
                    $slug = StudentSemesterStatus::statusCodeToSlug($semesterStatus);
                    $builder->where(static function (Builder $q) use ($semesterStatus, $slug): void {
                        $q->where('status_code', $semesterStatus)
                            ->orWhere('status', $slug);
                    });
                });
            }

            $students = $query->orderBy('nim')->get();

            $yudisiumGradDates = [];
            if ($students->isNotEmpty() && Schema::hasTable('yudisium_applications') && Schema::hasColumn('yudisium_applications', 'graduation_date')) {
                $yudisiumGradDates = YudisiumApplication::query()
                    ->whereIn('student_id', $students->pluck('id')->all())
                    ->whereNotNull('graduation_date')
                    ->orderByDesc('id')
                    ->pluck('graduation_date', 'student_id')
                    ->all();
            }

            $rowNo = 1;
            foreach ($students as $student) {
                $statuses = $student->semesterStatuses;
                $latestAkm = $statuses->sortByDesc(static fn (StudentSemesterStatus $s): string => sprintf(
                    '%s-%05d',
                    (string) ($s->academicPeriod?->code ?? '00000'),
                    (int) $s->getKey(),
                ))->first();
                $periodAkm = $periodId !== null
                    ? ($statuses->firstWhere('ref_academic_period_id', $periodId) ?? $latestAkm)
                    : $latestAkm;

                $studentCodeRaw = $this->stringifyEnumOrScalar($student->status_code);
                $studentStatusEnum = StudentStatusCode::tryFrom($studentCodeRaw);
                $studentStatusLabel = $studentStatusEnum instanceof StudentStatusCode
                    ? $studentStatusEnum->getLabel()
                    : ucfirst($this->stringifyEnumOrScalar($student->status, '-'));

                $semStatusLabel = '-';
                if ($periodAkm instanceof StudentSemesterStatus) {
                    $semCodeRaw = $this->stringifyEnumOrScalar($periodAkm->status_code);
                    $semEnum = StudentStatusCode::tryFrom($semCodeRaw);
                    $semStatusLabel = $semEnum instanceof StudentStatusCode
                        ? $semEnum->getLabel()
                        : ucfirst((string) $periodAkm->status);
                }

                $entryDate = $student->entry_date
                    ?? $student->entryPeriod?->start_date
                    ?? (filled($student->cohort_year) ? Carbon::create((int) $student->cohort_year, 9, 1) : null);

                $exitDateRaw = (Schema::hasTable('student_exits') ? $student->exitRecord?->exit_date : null)
                    ?? ($yudisiumGradDates[$student->getKey()] ?? null);
                $exitDate = $exitDateRaw !== null ? Carbon::parse($exitDateRaw) : null;

                $durationLabel = '-';
                if ($entryDate !== null) {
                    $endDate = $exitDate ?? now();
                    $startCarbon = Carbon::parse($entryDate);
                    $diff = $startCarbon->lessThanOrEqualTo($endDate)
                        ? $startCarbon->diff($endDate)
                        : $endDate->diff($endDate);

                    $durationLabel = __('academic_reports.study_duration.duration_format', [
                        'years' => (int) $diff->y,
                        'months' => (int) $diff->m,
                        'days' => (int) $diff->d,
                    ]);
                }

                $ipkValue = (float) ($latestAkm?->ipk ?: $latestAkm?->total_ipk ?: $student->gpa ?: 0.00);
                $semesterNum = (int) ($periodAkm?->semester_number ?: $student->current_semester ?: 1);

                $rows[] = [
                    'no' => $rowNo++,
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'student_status_label' => $studentStatusLabel,
                    'semester_status_label' => $semStatusLabel,
                    'entry_period_label' => (string) ($student->entryPeriod?->name ?: $student->entry_period_code ?: '-'),
                    'latest_period_label' => (string) ($latestAkm?->academicPeriod?->name ?: '-'),
                    'entry_date_label' => $entryDate !== null ? Carbon::parse($entryDate)->locale($locale)->translatedFormat('d M Y') : '-',
                    'exit_date_label' => $exitDate !== null ? $exitDate->locale($locale)->translatedFormat('d M Y') : '',
                    'semester' => $semesterNum,
                    'ipk' => number_format($ipkValue, 2, ',', '.'),
                    'study_duration_label' => $durationLabel,
                ];
            }
        }

        $studentStatusOptions = $this->getStudentStatusOptions();
        $semesterStatusOptions = $this->getSemesterStatusOptions();

        return [
            'title' => __('academic_reports.study_duration.toolbar_title'),
            'heading' => __('academic_reports.study_duration.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'period' => $this->resolvePeriodName($periodId),
                'unit' => $this->resolveUnitDisplayLabel($unitKey),
                'entry_year' => $entryYear ?? __('academic_reports.common.all_label'),
                'student_status' => $studentStatus !== null ? ($studentStatusOptions[$studentStatus] ?? $studentStatus) : __('academic_reports.common.all_label'),
                'semester_status' => $semesterStatus !== null ? ($semesterStatusOptions[$semesterStatus] ?? $semesterStatus) : __('academic_reports.common.all_label'),
            ],
            'rows' => $rows,
            'back_url' => StudyDurationReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'masa-studi-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Nilai Konversi (GET /academic/rep-nilaikonversi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGradeConversionReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'show_signature', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $dateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
        $cityDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$dateLabel : $dateLabel;
        $formattedStudents = [];

        if (Schema::hasTable('student_grade_conversions') && Schema::hasTable('academic_students')) {
            $conversionQuery = StudentGradeConversion::query()
                ->with(['student.studyProgram', 'course']);

            if ($studentId !== null) {
                $conversionQuery->where('student_id', $studentId);
            } else {
                $conversionQuery->whereHas('student', function (Builder $builder) use ($unitKey, $entryYear): void {
                    $builder->withoutUnitScope();
                    if (filled($unitKey)) {
                        $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                        if ($programIds === []) {
                            $builder->whereRaw('1 = 0');
                        } else {
                            $builder->whereIn('study_program_id', $programIds);
                        }
                    }
                    if ($entryYear !== null) {
                        $this->applyCohortYearFilter($builder, $entryYear);
                    }
                });
            }

            $grouped = $conversionQuery->orderBy('student_id')->orderBy('id')->get()->groupBy('student_id');

            foreach ($grouped as $items) {
                /** @var Student|null $student */
                $student = $items->first()?->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $rows = [];
                $totalOriginSks = 0;
                $totalTargetSks = 0;
                $totalMutu = 0.0;
                $no = 1;

                foreach ($items as $conv) {
                    $originSks = (int) ($conv->origin_credits ?? 0);
                    $targetSks = (int) ($conv->target_credits ?? 0);
                    $am = (float) ($conv->grade_point ?? 0.0);
                    $mutu = round($targetSks * $am, 2);

                    $totalOriginSks += $originSks;
                    $totalTargetSks += $targetSks;
                    $totalMutu += $mutu;

                    $rows[] = [
                        'no' => $no++,
                        'origin_code' => (string) ($conv->origin_course_code ?: '-'),
                        'origin_name' => (string) ($conv->origin_course_name ?: '-'),
                        'origin_sks' => $originSks,
                        'origin_grade' => (string) ($conv->origin_grade ?: '-'),
                        'target_code' => (string) ($conv->target_course_code ?: $conv->course?->code ?: '-'),
                        'target_name' => (string) ($conv->target_course_name ?: $conv->course?->name ?: '-'),
                        'target_sks' => $targetSks,
                        'target_hm' => (string) ($conv->grade_letter ?: '-'),
                        'target_am' => number_format($am, 2, '.', ''),
                        'target_mutu' => $this->formatCleanNumber($mutu),
                    ];
                }

                $kaprodiName = trim((string) ($student->studyProgram?->head_of_program_name ?: ''));
                $kaprodi = $this->resolveSignerDetails($kaprodiName, $useSignature);

                $formattedStudents[] = [
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'study_program' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                    'entry_year' => filled($student->cohort_year) ? (string) $student->cohort_year : '-',
                    'origin_university' => (string) ($student->origin_university ?: '-'),
                    'origin_study_program' => (string) ($student->origin_study_program ?: '-'),
                    'rows' => $rows,
                    'total_origin_sks' => $totalOriginSks,
                    'total_target_sks' => $totalTargetSks,
                    'total_mutu' => $this->formatCleanNumber($totalMutu),
                    'city_date_label' => $cityDateLabel,
                    'head_title' => __('academic_reports.khs.kaprodi_title', [
                        'program' => (string) ($student->studyProgram?->name ?: '-'),
                    ]),
                    'head_name' => $kaprodi['name'],
                    'head_id_full' => $kaprodi['id_label'],
                    'signature_data_uri' => $kaprodi['signature_url'],
                ];
            }
        }

        return [
            'title' => __('academic_reports.grade_conversion.toolbar_title'),
            'heading' => __('academic_reports.grade_conversion.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'use_signature' => $useSignature,
            'kop' => $kop,
            'meta' => [
                'unit' => $this->resolveUnitDisplayLabel($unitKey),
                'entry_year' => $entryYear ?? __('academic_reports.common.all_label'),
            ],
            'students' => $formattedStudents,
            'back_url' => GradeConversionReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'nilai-konversi-mahasiswa',
        ];
    }

    /**
     * Build multi-student payload for Laporan > Mahasiswa > Kurikulum Mahasiswa (GET /academic/rep-kurikulummhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentCurriculumReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (is_numeric($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $students = $this->queryTranscriptStudents($unitKey, $entryYear, null, $studentId, null);
        $printDateLabel = now()->locale(app()->getLocale())->translatedFormat('j F Y');
        $cityDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$printDateLabel : $printDateLabel;

        $formattedStudents = [];
        foreach ($students as $student) {
            $student->loadMissing(['studyProgram', 'curriculum', 'academicAdvisor', 'advisorLecturer']);
            $advisor = $this->resolveAdvisorForStudent($student, $student->resolveLatestSemesterStatus());

            $curriculumYear = trim((string) ($student->curriculum_year ?: '2026'));
            $curriculumItemsByCourse = [];

            if (
                Schema::hasTable('study_program_curricula')
                && Schema::hasTable('study_program_curriculum_courses')
                && $student->study_program_id !== null
            ) {
                $currQuery = StudyProgramCurriculum::query()
                    ->withoutUnitScope()
                    ->where('study_program_id', (int) $student->study_program_id);
                $spCurr = (clone $currQuery)->where('curriculum_year', $curriculumYear)->first()
                    ?? $currQuery->orderByDesc('curriculum_year')->first();

                if ($spCurr instanceof StudyProgramCurriculum) {
                    $curriculumYear = (string) $spCurr->curriculum_year;
                    $currCourses = StudyProgramCurriculumCourse::query()
                        ->where('study_program_curriculum_id', $spCurr->getKey())
                        ->with('course')
                        ->orderBy('semester')
                        ->orderBy('id')
                        ->get();

                    foreach ($currCourses as $cc) {
                        if ($cc->course === null) {
                            continue;
                        }
                        $cid = (int) $cc->course_id;
                        $curriculumItemsByCourse[$cid] = [
                            'course_id' => $cid,
                            'code' => (string) ($cc->course->code ?: '-'),
                            'name' => (string) ($cc->course->name ?: '-'),
                            'semester' => max(1, (int) ($cc->semester ?: 1)),
                            'is_mandatory' => (bool) $cc->is_mandatory,
                            'sks' => max(1, (int) round((float) ($cc->course->credits ?: $cc->course->total_credits ?: 2))),
                        ];
                    }
                }
            }

            $historyByCourse = [];
            if (Schema::hasTable('lecture_class_enrollments')) {
                $enrollments = $this->progressService->queryStudentEnrollments($student)
                    ->with(['lectureClass.course'])
                    ->get();

                foreach ($enrollments as $enrollment) {
                    $course = $enrollment->lectureClass?->course;
                    $cid = $course?->getKey();
                    $key = $cid !== null ? 'course:'.$cid : 'enr:'.$enrollment->getKey();
                    $sks = $this->progressService->resolveEnrollmentCredits($enrollment);
                    $isPassed = filled($enrollment->grade_letter) && $this->transcriptAndKhsService->isEnrollmentPassed($enrollment);
                    $semester = $cid !== null && isset($curriculumItemsByCourse[$cid])
                        ? $curriculumItemsByCourse[$cid]['semester']
                        : max(1, (int) ($course?->default_semester ?: 1));

                    $historyByCourse[$key] = [
                        'course_id' => $cid,
                        'curriculum_year' => (string) ($enrollment->lectureClass?->curriculum_year ?: $curriculumYear),
                        'course_code_name' => sprintf('%s - %s', (string) ($course?->code ?: '-'), (string) ($course?->name ?: '-')),
                        'is_locked' => (bool) $enrollment->effective_grade_locked,
                        'semester' => $semester,
                        'sks' => $sks,
                        'grade_letter' => (string) ($enrollment->grade_letter ?: '-'),
                        'grade_source' => __('academic_reports.student_curriculum.source_krs'),
                        'is_passed' => $isPassed,
                    ];
                }
            }

            if (Schema::hasTable('student_grade_conversions')) {
                $conversions = StudentGradeConversion::query()
                    ->where('student_id', $student->getKey())
                    ->with('course')
                    ->get();

                foreach ($conversions as $conv) {
                    $cid = $conv->course_id;
                    $key = $cid !== null ? 'course:'.$cid : 'conv:'.$conv->getKey();
                    $code = (string) ($conv->target_course_code ?: $conv->course?->code ?: '-');
                    $name = (string) ($conv->target_course_name ?: $conv->course?->name ?: '-');
                    $semester = $cid !== null && isset($curriculumItemsByCourse[$cid])
                        ? $curriculumItemsByCourse[$cid]['semester']
                        : max(1, (int) ($conv->course?->default_semester ?: 1));

                    $historyByCourse[$key] = [
                        'course_id' => $cid,
                        'curriculum_year' => $curriculumYear,
                        'course_code_name' => sprintf('%s - %s', $code, $name),
                        'is_locked' => true,
                        'semester' => $semester,
                        'sks' => max(1, (int) ($conv->target_credits ?: 2)),
                        'grade_letter' => (string) ($conv->grade_letter ?: '-'),
                        'grade_source' => __('academic_reports.student_curriculum.source_conversion'),
                        'is_passed' => (bool) ($conv->is_passed ?? true),
                    ];
                }
            }

            $allSemesterNumbers = collect(array_column($curriculumItemsByCourse, 'semester'))
                ->merge(array_column($historyByCourse, 'semester'))
                ->unique()
                ->sort()
                ->values()
                ->all();

            $semestersPayload = [];
            $totalCurriculumSks = 0;
            $passedSks = 0;
            $rowNo = 1;

            foreach ($allSemesterNumbers as $semNum) {
                $semRows = [];
                $handledCourseIds = [];

                foreach ($curriculumItemsByCourse as $cid => $currItem) {
                    if ($currItem['semester'] !== $semNum) {
                        continue;
                    }
                    $handledCourseIds[$cid] = true;
                    $totalCurriculumSks += $currItem['sks'];
                    $hist = $historyByCourse['course:'.$cid] ?? null;

                    if ($hist !== null && $hist['is_passed']) {
                        $passedSks += $hist['sks'];
                    }

                    $semRows[] = [
                        'no' => $rowNo++,
                        'left_curriculum' => $hist !== null ? $hist['curriculum_year'] : '',
                        'left_course' => $hist !== null ? $hist['course_code_name'] : '',
                        'left_unlocked' => $hist !== null && ! $hist['is_locked'],
                        'left_semester' => $hist !== null ? (string) $hist['semester'] : '',
                        'left_sks' => $hist !== null ? (string) $hist['sks'] : '',
                        'left_grade' => $hist !== null ? $hist['grade_letter'] : '',
                        'left_source' => $hist !== null ? $hist['grade_source'] : '',
                        'right_course' => sprintf('%s - %s', $currItem['code'], $currItem['name']),
                        'right_is_mandatory' => $currItem['is_mandatory'],
                        'right_type_label' => $currItem['is_mandatory']
                            ? __('academic_reports.student_curriculum.mandatory_badge')
                            : __('academic_reports.student_curriculum.elective_badge'),
                        'right_sks' => (string) $currItem['sks'],
                        'right_passed_label' => ($hist !== null && $hist['is_passed'])
                            ? __('academic_reports.student_curriculum.passed_label')
                            : '',
                    ];
                }

                // Append history courses in this semester not explicitly in curriculum table
                foreach ($historyByCourse as $hist) {
                    if ($hist['semester'] !== $semNum) {
                        continue;
                    }
                    if ($hist['course_id'] !== null && isset($handledCourseIds[$hist['course_id']])) {
                        continue;
                    }

                    if ($hist['is_passed']) {
                        $passedSks += $hist['sks'];
                    }

                    $semRows[] = [
                        'no' => $rowNo++,
                        'left_curriculum' => $hist['curriculum_year'],
                        'left_course' => $hist['course_code_name'],
                        'left_unlocked' => ! $hist['is_locked'],
                        'left_semester' => (string) $hist['semester'],
                        'left_sks' => (string) $hist['sks'],
                        'left_grade' => $hist['grade_letter'],
                        'left_source' => $hist['grade_source'],
                        'right_course' => '',
                        'right_is_mandatory' => false,
                        'right_type_label' => '',
                        'right_sks' => '',
                        'right_passed_label' => $hist['is_passed'] ? __('academic_reports.student_curriculum.passed_label') : '',
                    ];
                }

                if ($semRows !== []) {
                    $semestersPayload[] = [
                        'semester_label' => __('academic_reports.student_curriculum.semester_divider', ['semester' => $semNum]),
                        'rows' => $semRows,
                    ];
                }
            }

            $minRequiredSks = (int) (
                $student->studyProgram?->min_graduation_credits
                ?: $student->curriculum?->total_credits_required
                ?: 144
            );
            $remainingSks = max(0, $minRequiredSks - $passedSks);

            $kaprodiName = trim((string) ($student->studyProgram?->head_of_program_name ?: ''));
            $kaprodiEmployee = null;
            if ($kaprodiName !== '' && Schema::hasTable('academic_lecturers')) {
                $kaprodiEmployee = Employee::query()->withoutUnitScope()->where('full_name', $kaprodiName)->first()
                    ?? Employee::query()->withoutUnitScope()->where('full_name', 'like', '%'.Str::limit($kaprodiName, 40, '').'%')->first();
            }
            $idFull = '';
            if ($kaprodiEmployee instanceof Employee) {
                if (filled($kaprodiEmployee->nidn)) {
                    $idFull = 'NIDN. '.$kaprodiEmployee->nidn;
                } elseif (filled($kaprodiEmployee->nip)) {
                    $idFull = 'NIP. '.$kaprodiEmployee->nip;
                }
            }

            $formattedStudents[] = [
                'nim' => (string) ($student->nim ?: '-'),
                'full_name' => (string) ($student->full_name ?: '-'),
                'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                'advisor_name' => $advisor['name'],
                'curriculum_year' => $curriculumYear,
                'right_heading' => __('academic_reports.student_curriculum.right_heading', ['year' => $curriculumYear]),
                'summary_heading' => __('academic_reports.student_curriculum.summary_heading', ['year' => $curriculumYear]),
                'semesters' => $semestersPayload,
                'total_curriculum_sks' => $totalCurriculumSks,
                'min_required_sks' => $minRequiredSks,
                'passed_sks' => $passedSks,
                'remaining_sks' => $remainingSks,
                'city_date_label' => $cityDateLabel,
                'study_program_head_title' => __('academic_reports.khs.kaprodi_title', [
                    'program' => (string) ($student->studyProgram?->name ?: '-'),
                ]),
                'study_program_head_name' => $kaprodiName !== '' ? $kaprodiName : '........................................',
                'study_program_head_id_full' => $idFull,
            ];
        }

        return [
            'title' => __('academic_reports.student_curriculum.toolbar_title'),
            'heading' => __('academic_reports.student_curriculum.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'students' => $formattedStudents,
            'back_url' => StudentCurriculumReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'kurikulum-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Surat Keterangan Mahasiswa (GET /academic/rep-surataktif).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentCertificateData(array $filters): array
    {
        $certificateType = trim((string) ($filters['certificate_type'] ?? 'active')) ?: 'active';
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null);
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'show_signature', true);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $academicYearLabel = $this->formatAcademicYearLabel($period);
        $locale = app()->getLocale();
        $printDateLabel = now()->locale($locale)->translatedFormat('j F Y');
        $cityDateLabel = $kop['city'] !== '' ? $kop['city'].', '.$printDateLabel : $printDateLabel;

        $students = $this->queryPeriodStudents($periodId, $unitKey, null, $studentId);
        if ($students->isEmpty() && $studentId === null) {
            $students = $this->queryTranscriptStudents($unitKey, null, null, null, null);
        }

        $signatoryName = trim((string) ($kop['signatory']['name'] ?? ''));
        $signatoryNip = trim((string) ($kop['signatory']['id_number'] ?? ''));
        $signatorySigUri = ($useSignature && $signatoryName !== '')
            ? $this->lookupEmployeeSignatureDataUri($signatoryName)
            : null;

        $formattedStudents = [];
        foreach ($students as $student) {
            $student->loadMissing(['studyProgram', 'fatherOccupation', 'motherOccupation', 'semesterStatuses']);
            $akm = $periodId !== null
                ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                : $student->resolveLatestSemesterStatus();

            $semesterNum = max(1, (int) ($akm?->semester_number ?: $student->current_semester ?: 1));

            $birthPlace = trim((string) ($student->birth_place ?: ''));
            $birthDate = $student->birth_date !== null
                ? $student->birth_date->locale($locale)->translatedFormat('j F Y')
                : '';
            $birthPlaceDate = implode(', ', array_filter([$birthPlace, $birthDate])) ?: '-';

            $address = (string) ($student->address ?: $student->domicile_address ?: $student->ktp_address ?: $student->street_address ?: '-');

            $formattedStudents[] = [
                'name' => (string) ($student->full_name ?: '-'),
                'nim' => (string) ($student->nim ?: '-'),
                'address' => $address,
                'birth_place_date' => $birthPlaceDate,
                'institution_name' => $kop['institution_name'],
                'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                'semester_roman_words' => $this->formatSemesterRomanWords($semesterNum),
                'semester_year_label' => $academicYearLabel,
                'father_name' => (string) ($student->father_name ?: '-'),
                'father_occupation' => (string) ($student->fatherOccupation?->name ?: '-'),
                'father_address' => (string) ($student->father_address ?: '-'),
                'mother_name' => (string) ($student->mother_name ?: '-'),
                'mother_occupation' => (string) ($student->motherOccupation?->name ?: '-'),
                'mother_address' => (string) ($student->mother_address ?: '-'),
            ];
        }

        return [
            'certificate_type' => $certificateType,
            'title' => __('academic_reports.student_certificate.toolbar_title'),
            'heading' => __('academic_reports.student_certificate.heading_active'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'use_signature' => $useSignature,
            'kop' => $kop,
            'students' => $formattedStudents,
            'signatory' => [
                'city_date_label' => $cityDateLabel,
                'title' => __('academic_reports.student_certificate.baak_title'),
                'name' => $signatoryName,
                'nip_label' => __('academic_reports.student_certificate.nip_prefix', [
                    'nip' => $signatoryNip !== '' ? $signatoryNip : '................................',
                ]),
                'signature_data_uri' => $signatorySigUri,
            ],
            'back_url' => StudentCertificateReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'surat-keterangan-aktif',
        ];
    }

    /**
     * Format a semester integer into Roman numeral + Indonesian words (e.g., 3 => "III (Tiga)").
     */
    public function formatSemesterRomanWords(int $semester): string
    {
        $map = [
            1 => 'I (Satu)',
            2 => 'II (Dua)',
            3 => 'III (Tiga)',
            4 => 'IV (Empat)',
            5 => 'V (Lima)',
            6 => 'VI (Enam)',
            7 => 'VII (Tujuh)',
            8 => 'VIII (Delapan)',
            9 => 'IX (Sembilan)',
            10 => 'X (Sepuluh)',
            11 => 'XI (Sebelas)',
            12 => 'XII (Dua Belas)',
            13 => 'XIII (Tiga Belas)',
            14 => 'XIV (Empat Belas)',
        ];

        if (isset($map[$semester])) {
            return $map[$semester];
        }

        return sprintf('%d (%d)', $semester, $semester);
    }

    /**
     * Format an AcademicPeriod model into "Ganjil 2026/2027" / "Genap 2025/2026" style label.
     */
    public function formatAcademicYearLabel(?AcademicPeriod $period): string
    {
        if (! $period instanceof AcademicPeriod) {
            return '-';
        }

        $typeVal = $period->semester_type instanceof BackedEnum
            ? (int) $period->semester_type->value
            : (int) $period->semester_type;

        $typeLabel = match ($typeVal) {
            1 => __('academic_reports.student_certificate.semester_types.odd'),
            2 => __('academic_reports.student_certificate.semester_types.even'),
            3 => __('academic_reports.student_certificate.semester_types.short'),
            default => '',
        };

        $academicYear = trim((string) ($period->academic_year ?: ''));
        if ($academicYear === '' && preg_match('/^(\d{4})/', (string) $period->code, $m) === 1) {
            $yr = (int) $m[1];
            $academicYear = sprintf('%d/%d', $yr, $yr + 1);
        }

        if ($typeLabel !== '' && $academicYear !== '') {
            return $typeLabel.' '.$academicYear;
        }

        return (string) ($period->name ?: $period->code ?: '-');
    }

    /**
     * Format a quality point number cleanly as integer when whole, otherwise trimmed 2 decimals.
     */
    public function formatCleanNumber(float $value): string
    {
        $rounded = round($value, 2);
        if (abs($rounded - round($rounded)) < 0.001) {
            return (string) (int) round($rounded);
        }

        return rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');
    }

    /**
     * Safely unwrap BackedEnum, UnitEnum, or scalar values to string.
     */
    public function stringifyEnumOrScalar(mixed $value, string $default = ''): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value === null) {
            return $default;
        }

        $str = trim((string) $value);

        return $str !== '' ? $str : $default;
    }

    /**
     * Return flat StudyProgram select options [id => formatted_name] from ref_study_programs.
     *
     * @return array<int, string>
     */
    public function getFlatStudyProgramOptions(): array
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return [];
        }

        return StudyProgram::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                (int) $program->getKey() => (string) ($program->formatted_name ?: $program->name),
            ])
            ->all();
    }

    /**
     * Resolve the default StudyProgram ID for filters that require a study program.
     */
    public function resolveDefaultStudyProgramId(): ?int
    {
        $options = $this->getFlatStudyProgramOptions();
        $firstKey = array_key_first($options);

        return $firstKey !== null ? (int) $firstKey : null;
    }

    /**
     * Resolve the default "Reguler" learning system ID if present in ref_learning_systems.
     */
    public function resolveDefaultRegulerSystemId(): ?int
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return null;
        }

        $match = RefLearningSystem::query()
            ->where(static function (Builder $q): void {
                $q->whereRaw('LOWER(name) = ?', ['reguler'])
                    ->orWhereRaw('LOWER(code) = ?', ['reg'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%reguler%']);
            })
            ->orderBy('id')
            ->first();

        return $match instanceof RefLearningSystem ? (int) $match->getKey() : null;
    }

    /**
     * Return searchable lecture class options scoped by period, study program/unit, learning system, and spread prodi.
     *
     * @return array<int, string>
     */
    public function getLectureClassOptionsForFilters(
        ?int $periodId = null,
        int|string|null $studyProgramOrUnit = null,
        ?int $lectureSystemId = null,
        ?int $spreadStudyProgramId = null,
    ): array {
        if (! Schema::hasTable('lecture_classes')) {
            return [];
        }

        $query = LectureClass::query()
            ->withoutUnitScope()
            ->with('course');

        if ($periodId !== null) {
            $query->where('ref_academic_period_id', $periodId);
        }

        if ($studyProgramOrUnit !== null && $studyProgramOrUnit !== '') {
            $programIds = $this->resolveStudyProgramIdsForUnit((string) $studyProgramOrUnit);
            if ($programIds === []) {
                return [];
            }
            $query->whereIn('study_program_id', $programIds);
        }

        if ($lectureSystemId !== null) {
            $query->where('lecture_system_id', $lectureSystemId);
        }

        if ($spreadStudyProgramId !== null) {
            $this->applySpreadStudyProgramFilter($query, $spreadStudyProgramId);
        }

        return $query
            ->orderBy('course_id')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (LectureClass $class): array => [
                (int) $class->getKey() => sprintf(
                    '%s - %s (%s)',
                    (string) ($class->course?->code ?: '-'),
                    (string) ($class->course?->name ?: '-'),
                    (string) $class->name,
                ),
            ])
            ->all();
    }

    /**
     * Apply optional Sebaran Prodi Kelas filter using lecture_class_study_programs pivot when present.
     *
     * @param  Builder<LectureClass>  $query
     */
    public function applySpreadStudyProgramFilter(Builder $query, int $spreadStudyProgramId): void
    {
        if (Schema::hasTable('lecture_class_study_programs')) {
            $query->where(static function (Builder $sub) use ($spreadStudyProgramId): void {
                $sub->where('lecture_classes.study_program_id', $spreadStudyProgramId)
                    ->orWhereHas(
                        'distributedStudyPrograms',
                        static fn (Builder $pivot): Builder => $pivot->where('ref_study_programs.id', $spreadStudyProgramId),
                    );
            });

            return;
        }

        $query->where('lecture_classes.study_program_id', $spreadStudyProgramId);
    }

    /**
     * Format an ISO day-of-week integer (1=Mon..7=Sun) into Indonesian day name.
     */
    public function formatIndonesianDayName(int $isoDayOfWeek): string
    {
        return match ($isoDayOfWeek) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => '-',
        };
    }

    /**
     * Format a date as Indonesian long day-date (e.g., "Jumat, 18 September 2026").
     */
    public function formatIndonesianLongDate(?Carbon $date): string
    {
        if (! $date instanceof Carbon) {
            return '-';
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $dayName = $this->formatIndonesianDayName($date->dayOfWeekIso);
        $monthName = $months[$date->month] ?? $date->format('F');

        return sprintf('%s, %d %s %d', $dayName, $date->day, $monthName, $date->year);
    }

    /**
     * Format a short 3-letter Indonesian/English month abbreviation for stacked attendance headers.
     */
    public function formatShortMonthLabel(int $month): string
    {
        return match ($month) {
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
            default => '-',
        };
    }

    /**
     * Format learning method value cleanly into Offline / Online / Hybrid.
     */
    public function formatLearningMethodLabel(mixed $method): string
    {
        $raw = strtolower(trim($this->stringifyEnumOrScalar($method, 'offline')));

        return match ($raw) {
            'online', 'daring' => 'Online',
            'hybrid', 'campuran', 'blended' => 'Hybrid',
            default => 'Offline',
        };
    }

    /**
     * Format LectureClassSession status into clean Indonesian status label.
     */
    public function formatSessionStatusLabel(mixed $status): string
    {
        $raw = strtolower(trim($this->stringifyEnumOrScalar($status, LectureClassSession::STATUS_SCHEDULED)));

        return match ($raw) {
            LectureClassSession::STATUS_COMPLETED, 'selesai' => __('academic_reports.lecture_execution.statuses.completed'),
            LectureClassSession::STATUS_STARTED, 'dimulai' => __('academic_reports.lecture_execution.statuses.started'),
            LectureClassSession::STATUS_RESCHEDULED, 'diganti' => __('academic_reports.lecture_execution.statuses.rescheduled'),
            default => __('academic_reports.lecture_execution.statuses.scheduled'),
        };
    }

    /**
     * Resolve Head of Study Program (Ketua Prodi) signatory details and base64 signature URI.
     *
     * @param  array<string, mixed>  $kop
     * @return array{
     *     city: string,
     *     print_date_label: string,
     *     city_date_label: string,
     *     head_title: string,
     *     head_name: string,
     *     head_id_label: string,
     *     head_id_number: string,
     *     signature_data_uri: ?string
     * }
     */
    public function resolveProgramHeadSignatory(?StudyProgram $program, array $kop): array
    {
        $locale = app()->getLocale();
        $printDateLabel = now('Asia/Jakarta')->locale($locale)->translatedFormat('j F Y');
        $city = trim((string) ($kop['city'] ?? ''));
        $cityDateLabel = $city !== '' ? $city.', '.$printDateLabel : $printDateLabel;

        $programName = trim((string) ($program?->name ?? ''));
        $headTitle = __('academic_reports.attendance_percentage.head_title', [
            'program' => $programName !== '' ? $programName : '-',
        ]);

        $headName = filled($program?->head_of_program_name)
            ? trim((string) $program->head_of_program_name)
            : trim((string) ($kop['signatory']['name'] ?? ''));

        $headIdLabel = 'NIP.';
        $headIdNumber = '';
        $signatureDataUri = null;

        if ($headName !== '' && Schema::hasTable('academic_lecturers')) {
            $employee = Employee::query()
                ->withoutUnitScope()
                ->where('full_name', $headName)
                ->orWhereRaw('LOWER(full_name) LIKE ?', ['%'.mb_strtolower($headName).'%'])
                ->first();

            if ($employee instanceof Employee) {
                if (filled($employee->nip)) {
                    $headIdLabel = 'NIP.';
                    $headIdNumber = trim((string) $employee->nip);
                } elseif (filled($employee->nidn)) {
                    $headIdLabel = 'NIDN.';
                    $headIdNumber = trim((string) $employee->nidn);
                }

                if (filled($employee->signature_path)) {
                    $signatureDataUri = $this->encodePublicImageDataUri((string) $employee->signature_path);
                }
            }
        }

        if ($headIdNumber === '') {
            $headIdNumber = trim((string) ($kop['signatory']['id_number'] ?? ''));
        }

        if ($signatureDataUri === null && $headName !== '') {
            $signatureDataUri = $this->lookupEmployeeSignatureDataUri($headName);
        }

        return [
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'city_date_label' => $cityDateLabel,
            'head_title' => $headTitle,
            'head_name' => $headName !== '' ? $headName : '-',
            'head_id_label' => $headIdLabel,
            'head_id_number' => $headIdNumber !== '' ? $headIdNumber : '-',
            'signature_data_uri' => $signatureDataUri,
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Jadwal Kuliah Semester Ini (rep-jadwalkuliah).
     * Generates 1 page per matching enrolled student when student_id is omitted.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSemesterScheduleReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);

        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];
        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : (filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null);
        $studySystemId = is_numeric($filters['study_system'] ?? null)
            ? (int) $filters['study_system']
            : (is_numeric($filters['lecture_system_id'] ?? null) ? (int) $filters['lecture_system_id'] : null);
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $studentsPayload = [];

        if (
            Schema::hasTable('lecture_classes')
            && Schema::hasTable('lecture_class_enrollments')
            && Schema::hasTable('academic_students')
        ) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with([
                    'academicPeriod',
                    'studyProgram.faculty',
                    'course',
                    'lecturers.employee',
                    'weeklySchedules.room',
                    'sessions.room',
                    'sessions.meetingType',
                    'sessions.lecturers',
                ]);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $classQuery->whereIn('study_program_id', $programIds);
            }

            if ($studySystemId !== null && Schema::hasColumn('lecture_classes', 'lecture_system_id')) {
                $classQuery->where('lecture_system_id', $studySystemId);
            }

            if ($lectureClassId !== null) {
                $classQuery->whereKey($lectureClassId);
            }

            $classes = $classQuery->get()->keyBy('id');

            if ($classes->isNotEmpty()) {
                $enrollmentQuery = LectureClassEnrollment::query()
                    ->whereIn('lecture_class_id', $classes->keys()->all())
                    ->whereNotNull('student_id');

                if ($studentId !== null) {
                    $enrollmentQuery->where('student_id', $studentId);
                }

                $enrollments = $enrollmentQuery->get();
                $studentIds = $enrollments->pluck('student_id')->filter()->unique()->values()->all();

                if ($studentIds !== []) {
                    $studentQuery = Student::query()
                        ->withoutUnitScope()
                        ->with(['studyProgram.faculty', 'curriculum', 'semesterStatuses'])
                        ->whereIn('id', $studentIds);

                    if ($entryYear !== null) {
                        $this->applyCohortYearFilter($studentQuery, $entryYear);
                    }

                    if ($studySystemId !== null && Schema::hasColumn('academic_students', 'lecture_system_id')) {
                        $studentQuery->where(static function (Builder $sub) use ($studySystemId): void {
                            $sub->where('lecture_system_id', $studySystemId)
                                ->orWhereNull('lecture_system_id');
                        });
                    }

                    $students = $studentQuery->orderBy('nim')->get();
                    $enrollmentsByStudent = $enrollments->groupBy('student_id');

                    $hasSessionsTable = Schema::hasTable('lecture_class_sessions');
                    $hasWeeklyTable = Schema::hasTable('lecture_class_weekly_schedules');
                    $hasSemesterStatuses = Schema::hasTable('student_semester_statuses');

                    foreach ($students as $student) {
                        $studentEnrollments = $enrollmentsByStudent->get($student->getKey(), collect());
                        $rawRows = [];

                        foreach ($studentEnrollments as $enrollment) {
                            $class = $classes->get($enrollment->lecture_class_id);
                            if (! $class instanceof LectureClass) {
                                continue;
                            }

                            $courseLabel = sprintf(
                                '%s - %s (%s)',
                                (string) ($class->course?->code ?: '-'),
                                (string) ($class->course?->name ?: '-'),
                                (string) $class->name,
                            );

                            $classLecturerNames = $class->lecturers
                                ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                                ->filter(static fn (string $name): bool => $name !== '')
                                ->values()
                                ->all();
                            $defaultLecturerLabel = $classLecturerNames !== [] ? implode(', ', $classLecturerNames) : '-';
                            $defaultRoomName = $this->resolveClassRoomName($class);

                            if ($hasSessionsTable && $class->sessions->isNotEmpty()) {
                                foreach ($class->sessions as $session) {
                                    $sessionDate = $session->session_date;
                                    $dateSort = $sessionDate?->format('Y-m-d') ?? '9999-12-31';
                                    $startTime = substr((string) ($session->start_time ?: '00:00'), 0, 5);
                                    $endTime = substr((string) ($session->end_time ?: '00:00'), 0, 5);

                                    $sessionLecturers = $session->lecturers
                                        ->map(static fn (Employee $emp): string => (string) ($emp->full_name_with_titles ?? $emp->full_name ?? ''))
                                        ->filter(static fn (string $name): bool => $name !== '')
                                        ->values()
                                        ->all();

                                    $roomName = trim((string) ($session->room?->name ?: $session->room_notes ?: ''));
                                    if ($roomName === '') {
                                        $roomName = $defaultRoomName;
                                    }

                                    $rawRows[] = [
                                        '_date_sort' => $dateSort,
                                        '_time_sort' => $startTime,
                                        'day_name' => $sessionDate !== null ? $this->formatIndonesianDayName($sessionDate->dayOfWeekIso) : '-',
                                        'date_label' => $sessionDate !== null ? $sessionDate->format('d-m-Y') : '-',
                                        'start_time' => $startTime,
                                        'end_time' => $endTime,
                                        'meeting_type' => trim((string) ($session->meetingType?->name ?: '')) ?: 'Kuliah',
                                        'learning_method' => $this->formatLearningMethodLabel($session->learning_method ?? 'Offline'),
                                        'course_label' => $courseLabel,
                                        'room_name' => $roomName !== '' ? $roomName : '-',
                                        'lecturer_name' => $sessionLecturers !== [] ? implode(', ', $sessionLecturers) : $defaultLecturerLabel,
                                    ];
                                }
                            } elseif ($hasWeeklyTable && $class->weeklySchedules->isNotEmpty()) {
                                foreach ($class->weeklySchedules as $schedule) {
                                    $startTime = substr((string) ($schedule->start_time ?: '00:00'), 0, 5);
                                    $endTime = substr((string) ($schedule->end_time ?: '00:00'), 0, 5);
                                    $fallbackDate = $class->start_date;

                                    $rawRows[] = [
                                        '_date_sort' => $fallbackDate?->format('Y-m-d') ?? '9999-12-31',
                                        '_time_sort' => $startTime,
                                        'day_name' => $this->formatIndonesianDayName((int) ($schedule->day_of_week ?: 1)),
                                        'date_label' => $fallbackDate !== null ? $fallbackDate->format('d-m-Y') : '-',
                                        'start_time' => $startTime,
                                        'end_time' => $endTime,
                                        'meeting_type' => 'Kuliah',
                                        'learning_method' => $this->formatLearningMethodLabel($schedule->learning_method ?? $class->teaching_method ?? 'Offline'),
                                        'course_label' => $courseLabel,
                                        'room_name' => (string) ($schedule->room?->name ?: $defaultRoomName ?: '-'),
                                        'lecturer_name' => $defaultLecturerLabel,
                                    ];
                                }
                            }
                        }

                        usort($rawRows, static function (array $a, array $b): int {
                            $dateCmp = strcmp($a['_date_sort'], $b['_date_sort']);
                            if ($dateCmp !== 0) {
                                return $dateCmp;
                            }

                            return strcmp($a['_time_sort'], $b['_time_sort']);
                        });

                        $rows = [];
                        foreach ($rawRows as $index => $row) {
                            unset($row['_date_sort'], $row['_time_sort']);
                            $rows[] = array_merge(['no' => $index + 1], $row);
                        }

                        $akm = $hasSemesterStatuses
                            ? ($periodId !== null
                                ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                                : $student->resolveLatestSemesterStatus())
                            : null;

                        $semester = (int) ($akm?->semester_number ?: $student->current_semester ?: 1);
                        $cohort = filled($student->cohort_year) ? (string) $student->cohort_year : '-';
                        $curriculumYear = filled($student->curriculum_year)
                            ? (string) $student->curriculum_year
                            : (filled($student->curriculum?->name) ? (string) $student->curriculum->name : '-');

                        $studentsPayload[] = [
                            'nim' => (string) ($student->nim ?: '-'),
                            'name' => (string) ($student->full_name ?: '-'),
                            'period_label' => $periodLabel,
                            'faculty_name' => (string) ($student->studyProgram?->faculty?->name ?: '-'),
                            'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                            'entry_year' => $cohort,
                            'curriculum_year' => $curriculumYear,
                            'semester' => (string) $semester,
                            'rows' => $rows,
                        ];
                    }
                }
            }
        }

        return [
            'title' => __('academic_reports.semester_schedule.toolbar_title'),
            'heading' => __('academic_reports.semester_schedule.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'students' => $studentsPayload,
            'back_url' => SemesterScheduleReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'jadwal-kuliah-semester-ini',
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Presentase Kehadiran Mahasiswa (rep-prosentaseabs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAttendancePercentageReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $spreadProdiId = is_numeric($filters['spread_study_program_id'] ?? null) ? (int) $filters['spread_study_program_id'] : null;
        $minAbsent = is_numeric($filters['min_absent'] ?? null) ? (int) $filters['min_absent'] : null;
        $maxAbsent = is_numeric($filters['max_absent'] ?? null) ? (int) $filters['max_absent'] : null;
        $showContact = $this->resolveBooleanFilter($filters, 'show_contact', 'with_contact', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $repeatKop = $this->resolveBooleanFilter($filters, 'repeat_kop', 'ulang_kop', true);

        $kop = $this->buildInstitutionKop();
        $classesPayload = [];

        if (Schema::hasTable('lecture_classes')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with([
                    'academicPeriod',
                    'studyProgram',
                    'course',
                    'lecturers.employee',
                    'sessions',
                    'enrollments.student',
                ]);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($spreadProdiId !== null) {
                $this->applySpreadStudyProgramFilter($query, $spreadProdiId);
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

            $hasAttendanceTable = Schema::hasTable('lecture_class_session_student_attendances');
            $hasValidCol = $hasAttendanceTable && Schema::hasColumn('lecture_class_session_student_attendances', 'is_valid');

            $allSessionIds = $classes->flatMap(static fn (LectureClass $c) => $c->sessions->pluck('id'))->unique()->values()->all();
            $attendancesBySession = collect();

            if ($hasAttendanceTable && $allSessionIds !== []) {
                $attendancesBySession = LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $allSessionIds)
                    ->get()
                    ->groupBy('lecture_class_session_id');
            }

            foreach ($classes as $classIndex => $class) {
                $sessionIds = $class->sessions->pluck('id')->all();
                $meetingTotal = $class->sessions->count() > 0
                    ? $class->sessions->count()
                    : max(1, (int) ($class->meeting_count ?: 16));

                $countsByKey = [];
                foreach ($sessionIds as $sessionId) {
                    foreach ($attendancesBySession->get($sessionId, collect()) as $att) {
                        $studentKey = $att->student_id !== null
                            ? 'id:'.(int) $att->student_id
                            : 'nim:'.trim((string) $att->student_nim);

                        if (! isset($countsByKey[$studentKey])) {
                            $countsByKey[$studentKey] = [
                                'valid_a' => 0, 'valid_h' => 0, 'valid_i' => 0, 'valid_s' => 0,
                                'invalid_a' => 0, 'invalid_h' => 0, 'invalid_i' => 0, 'invalid_s' => 0,
                            ];
                        }

                        $bucket = ($hasValidCol && $att->is_valid === false) ? 'invalid_' : 'valid_';
                        $code = match (strtolower(trim($this->stringifyEnumOrScalar($att->status, 'absent')))) {
                            'present', 'h', 'hadir' => 'h',
                            'excused', 'i', 'izin', 'ijin' => 'i',
                            'sick', 's', 'sakit' => 's',
                            default => 'a',
                        };

                        $countsByKey[$studentKey][$bucket.$code]++;
                    }
                }

                $enrollments = $class->enrollments
                    ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->student?->nim ?: $e->student_nim ?: ''))
                    ->values();

                $students = [];
                $rowNo = 1;

                foreach ($enrollments as $enrollment) {
                    $student = $enrollment->student;
                    $keyById = $enrollment->student_id !== null ? 'id:'.(int) $enrollment->student_id : null;
                    $keyByNim = 'nim:'.trim((string) ($student?->nim ?: $enrollment->student_nim ?: ''));

                    $c = ($keyById !== null && isset($countsByKey[$keyById]))
                        ? $countsByKey[$keyById]
                        : ($countsByKey[$keyByNim] ?? [
                            'valid_a' => 0, 'valid_h' => 0, 'valid_i' => 0, 'valid_s' => 0,
                            'invalid_a' => 0, 'invalid_h' => 0, 'invalid_i' => 0, 'invalid_s' => 0,
                        ]);

                    $absentTotal = ($c['valid_a'] + $c['invalid_a'])
                        + ($c['valid_i'] + $c['invalid_i'])
                        + ($c['valid_s'] + $c['invalid_s']);

                    if ($minAbsent !== null && $absentTotal < $minAbsent) {
                        continue;
                    }

                    if ($maxAbsent !== null && $absentTotal > $maxAbsent) {
                        continue;
                    }

                    $pctRaw = round(($c['valid_h'] / max(1, $meetingTotal)) * 100, 2);
                    $email = trim((string) ($student?->campus_email ?: $student?->email ?: $student?->personal_email ?: ''));
                    $phone = trim((string) ($student?->phone ?: $student?->mobile_phone ?: ''));
                    $classGroup = trim((string) ($student?->class_group ?: $class->name ?: ''));

                    $students[] = [
                        'no' => $rowNo++,
                        'nim' => (string) ($student?->nim ?: $enrollment->student_nim ?: '-'),
                        'name' => (string) ($student?->full_name ?: $enrollment->student_name ?: '-'),
                        'class_group' => $classGroup !== '' ? $classGroup : '-',
                        'email' => $email !== '' ? $email : '-',
                        'phone' => $phone !== '' ? $phone : '-',
                        'meeting_total' => $meetingTotal,
                        'valid_a' => $c['valid_a'],
                        'valid_h' => $c['valid_h'],
                        'valid_i' => $c['valid_i'],
                        'valid_s' => $c['valid_s'],
                        'invalid_a' => $c['invalid_a'],
                        'invalid_h' => $c['invalid_h'],
                        'invalid_i' => $c['invalid_i'],
                        'invalid_s' => $c['invalid_s'],
                        'percentage' => $this->formatCleanNumber($pctRaw),
                    ];
                }

                $lecturerNames = $class->lecturers
                    ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                    ->filter(static fn (string $name): bool => $name !== '')
                    ->values()
                    ->all();

                $signatory = $this->resolveProgramHeadSignatory($class->studyProgram, $kop);

                $classesPayload[] = [
                    'show_kop' => $useKop && ($classIndex === 0 || $repeatKop),
                    'study_program_upper' => mb_strtoupper((string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-')),
                    'period_upper' => mb_strtoupper((string) ($class->academicPeriod?->name ?: $this->resolvePeriodName($periodId))),
                    'course_name' => sprintf(
                        '%s - %s',
                        (string) ($class->course?->code ?: '-'),
                        (string) ($class->course?->name ?: '-'),
                    ),
                    'lecturer_name' => $lecturerNames !== [] ? implode(', ', $lecturerNames) : '-',
                    'class_name' => (string) $class->name,
                    'students' => $students,
                    'city' => $signatory['city'],
                    'print_date_label' => $signatory['print_date_label'],
                    'city_date_label' => $signatory['city_date_label'],
                    'head_title' => $signatory['head_title'],
                    'head_name' => $signatory['head_name'],
                    'head_id_label' => $signatory['head_id_label'],
                    'head_id_number' => $signatory['head_id_number'],
                    'signature_data_uri' => $signatory['signature_data_uri'],
                ];
            }
        }

        return [
            'title' => __('academic_reports.attendance_percentage.toolbar_title'),
            'heading' => __('academic_reports.attendance_percentage.report_title'),
            'orientation' => $showContact ? 'landscape' : 'portrait',
            'show_contact' => $showContact,
            'col_count' => $showContact ? 16 : 14,
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'repeat_kop' => $repeatKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'back_url' => AttendancePercentageReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'persentase-kehadiran-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Isi Absensi Mahasiswa (rep-isiabsensi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAttendanceFillReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $spreadProdiId = is_numeric($filters['spread_study_program_id'] ?? null) ? (int) $filters['spread_study_program_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $classesPayload = [];

        if (Schema::hasTable('lecture_classes')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with([
                    'academicPeriod',
                    'studyProgram',
                    'course',
                    'lecturers.employee',
                    'sessions',
                    'enrollments.student',
                ]);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($spreadProdiId !== null) {
                $this->applySpreadStudyProgramFilter($query, $spreadProdiId);
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

            $hasAttendanceTable = Schema::hasTable('lecture_class_session_student_attendances');
            $allSessionIds = $classes->flatMap(static fn (LectureClass $c) => $c->sessions->pluck('id'))->unique()->values()->all();
            $attendancesBySession = collect();

            if ($hasAttendanceTable && $allSessionIds !== []) {
                $attendancesBySession = LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $allSessionIds)
                    ->get()
                    ->groupBy('lecture_class_session_id');
            }

            foreach ($classes as $class) {
                $orderedSessions = $class->sessions
                    ->sortBy(static fn (LectureClassSession $s): string => sprintf(
                        '%s-%04d',
                        $s->session_date?->format('Y-m-d') ?? '9999-12-31',
                        (int) $s->session_number,
                    ))
                    ->values();

                $meetings = [];
                if ($orderedSessions->isNotEmpty()) {
                    foreach ($orderedSessions as $session) {
                        $date = $session->session_date;
                        $meetings[] = [
                            'session_id' => (int) $session->getKey(),
                            'meeting_number' => (int) $session->session_number,
                            'day' => $date !== null ? $date->format('d') : (string) $session->session_number,
                            'month_short' => $date !== null ? $this->formatShortMonthLabel($date->month) : '',
                            'year' => $date !== null ? $date->format('Y') : '',
                        ];
                    }
                } else {
                    $slotCount = max(1, min(16, (int) ($class->meeting_count ?: 16)));
                    for ($i = 1; $i <= $slotCount; $i++) {
                        $meetings[] = [
                            'session_id' => null,
                            'meeting_number' => $i,
                            'day' => (string) $i,
                            'month_short' => '',
                            'year' => '',
                        ];
                    }
                }

                // Index attendance codes per [session_id][student_key]
                $matrix = [];
                foreach ($orderedSessions as $session) {
                    $sid = (int) $session->getKey();
                    foreach ($attendancesBySession->get($sid, collect()) as $att) {
                        $code = match (strtolower(trim($this->stringifyEnumOrScalar($att->status, '')))) {
                            'present', 'h', 'hadir' => 'H',
                            'excused', 'i', 'izin', 'ijin' => 'I',
                            'sick', 's', 'sakit' => 'S',
                            'absent', 'a', 'alfa', 'alpha' => 'A',
                            default => '',
                        };

                        if ($att->student_id !== null) {
                            $matrix[$sid]['id:'.(int) $att->student_id] = $code;
                        }
                        if (filled($att->student_nim)) {
                            $matrix[$sid]['nim:'.trim((string) $att->student_nim)] = $code;
                        }
                    }
                }

                $enrollments = $class->enrollments
                    ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->student?->nim ?: $e->student_nim ?: ''))
                    ->values();

                $students = [];
                foreach ($enrollments as $index => $enrollment) {
                    $keyById = $enrollment->student_id !== null ? 'id:'.(int) $enrollment->student_id : null;
                    $keyByNim = 'nim:'.trim((string) ($enrollment->student?->nim ?: $enrollment->student_nim ?: ''));

                    $cells = [];
                    foreach ($meetings as $meeting) {
                        $sid = $meeting['session_id'];
                        $code = '';
                        if ($sid !== null && isset($matrix[$sid])) {
                            $code = ($keyById !== null && isset($matrix[$sid][$keyById]))
                                ? $matrix[$sid][$keyById]
                                : ($matrix[$sid][$keyByNim] ?? '');
                        }

                        $cssClass = match ($code) {
                            'H' => 'att-h',
                            'A', 'I', 'S' => 'att-abs',
                            default => 'att-empty',
                        };

                        $cells[] = [
                            'code' => $code,
                            'css_class' => $cssClass,
                        ];
                    }

                    $students[] = [
                        'no' => $index + 1,
                        'nim' => (string) ($enrollment->student?->nim ?: $enrollment->student_nim ?: '-'),
                        'name' => (string) ($enrollment->student?->full_name ?: $enrollment->student_name ?: '-'),
                        'cells' => $cells,
                    ];
                }

                $lecturerNames = $class->lecturers
                    ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                    ->filter(static fn (string $name): bool => $name !== '')
                    ->values()
                    ->all();

                $meetingColspan = max(1, count($meetings));

                $classesPayload[] = [
                    'study_program_upper' => mb_strtoupper((string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-')),
                    'period_upper' => mb_strtoupper((string) ($class->academicPeriod?->name ?: $this->resolvePeriodName($periodId))),
                    'course_label' => sprintf(
                        '%s - %s',
                        (string) ($class->course?->code ?: '-'),
                        (string) ($class->course?->name ?: '-'),
                    ),
                    'class_name' => (string) $class->name,
                    'lecturer_name' => $lecturerNames !== [] ? implode(', ', $lecturerNames) : '-',
                    'meetings' => $meetings,
                    'meeting_colspan' => $meetingColspan,
                    'total_colspan' => 3 + $meetingColspan,
                    'students' => $students,
                ];
            }
        }

        return [
            'title' => __('academic_reports.attendance_fill.toolbar_title'),
            'heading' => __('academic_reports.attendance_fill.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'back_url' => AttendanceFillReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'isi-absensi-mahasiswa',
        ];
    }

    /**
     * Build upgraded payload for Laporan > Perkuliahan > Pelaksanaan Perkuliahan (rep-perkuliahan).
     * Reuses all existing filter parameters from ClassJournalReportPage.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLectureExecutionReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : (is_numeric($filters['academic_period_id'] ?? null) ? (int) $filters['academic_period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : (filled($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : null);

        $className = filled($filters['class_name'] ?? null) ? trim((string) $filters['class_name']) : null;
        $distributedUnit = filled($filters['distributed_unit'] ?? null)
            ? (string) $filters['distributed_unit']
            : (filled($filters['spread_study_program_id'] ?? null) ? (string) $filters['spread_study_program_id'] : null);
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $startDate = filled($filters['start_date'] ?? null) ? trim((string) $filters['start_date']) : null;
        $endDate = filled($filters['end_date'] ?? null) ? trim((string) $filters['end_date']) : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $showTime = $this->resolveBooleanFilter($filters, 'show_time', 'with_time', true);
        $blankTopic = $this->resolveBooleanFilter($filters, 'blank_topic', 'empty_topic', false);
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'show_signature', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $orientationRaw = strtolower(trim((string) ($filters['orientation'] ?? 'landscape')));
        $orientation = in_array($orientationRaw, ['portrait', 'landscape'], true) ? $orientationRaw : 'landscape';

        $kop = $this->buildInstitutionKop();
        $classesPayload = [];
        $excelRows = [];

        if (Schema::hasTable('lecture_classes')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with([
                    'academicPeriod',
                    'studyProgram',
                    'course',
                    'lecturers.employee',
                    'sessions.room',
                    'sessions.meetingType',
                    'sessions.lecturers',
                    'enrollments',
                ]);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($className !== null) {
                $query->where('name', $className);
            }

            if ($distributedUnit !== null) {
                if (is_numeric($distributedUnit)) {
                    $this->applySpreadStudyProgramFilter($query, (int) $distributedUnit);
                } else {
                    $this->classService->applyProdiSebaranFilter($query, $distributedUnit);
                }
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($lecturerId !== null) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

            $hasAttendanceTable = Schema::hasTable('lecture_class_session_student_attendances');
            $allSessionIds = $classes->flatMap(static fn (LectureClass $c) => $c->sessions->pluck('id'))->unique()->values()->all();
            $presentCountBySession = [];

            if ($hasAttendanceTable && $allSessionIds !== []) {
                $attendances = LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $allSessionIds)
                    ->get();

                foreach ($attendances as $att) {
                    $sid = (int) $att->lecture_class_session_id;
                    $statusStr = strtolower(trim($this->stringifyEnumOrScalar($att->status, '')));
                    if (in_array($statusStr, ['present', 'h', 'hadir'], true)) {
                        $presentCountBySession[$sid] = ($presentCountBySession[$sid] ?? 0) + 1;
                    }
                }
            }

            $hasPlannedTopic = Schema::hasTable('lecture_class_sessions') && Schema::hasColumn('lecture_class_sessions', 'planned_topic');
            $hasActualTopic = Schema::hasTable('lecture_class_sessions') && Schema::hasColumn('lecture_class_sessions', 'actual_topic');
            $hasRealizedTopic = Schema::hasTable('lecture_class_sessions') && Schema::hasColumn('lecture_class_sessions', 'realized_topic');

            foreach ($classes as $class) {
                $classLecturerNames = $class->lecturers
                    ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                    ->filter(static fn (string $name): bool => $name !== '')
                    ->values()
                    ->all();
                $defaultLecturerLabel = $classLecturerNames !== [] ? implode(', ', $classLecturerNames) : '-';
                $totalStudents = max($class->enrollments->count(), (int) ($class->enrolled_count ?? 0));
                $creditsNum = $this->formatCleanNumber((float) ($class->effective_credits ?? $class->course?->total_credits ?? 0));

                $sessions = $class->sessions
                    ->filter(static function (LectureClassSession $session) use ($startDate, $endDate): bool {
                        $dateStr = $session->session_date?->toDateString();
                        if ($dateStr === null) {
                            return true;
                        }
                        if ($startDate !== null && $dateStr < $startDate) {
                            return false;
                        }
                        if ($endDate !== null && $dateStr > $endDate) {
                            return false;
                        }

                        return true;
                    })
                    ->sortBy('session_number')
                    ->values();

                $rows = [];
                if ($sessions->isNotEmpty()) {
                    foreach ($sessions as $session) {
                        $sid = (int) $session->getKey();
                        $presentCount = $presentCountBySession[$sid] ?? 0;
                        $startTime = $showTime ? substr((string) ($session->start_time ?: ''), 0, 5) : '';
                        $endTime = $showTime ? substr((string) ($session->end_time ?: ''), 0, 5) : '';
                        $dayDateLabel = $this->formatIndonesianLongDate($session->session_date);
                        $roomName = trim((string) ($session->room?->name ?: $session->room_notes ?: ''));
                        if ($roomName === '') {
                            $roomName = $this->resolveClassRoomName($class);
                        }

                        $plannedTopic = $blankTopic
                            ? ''
                            : trim((string) ($hasPlannedTopic ? ($session->planned_topic ?? '') : ''));
                        $realizedRaw = $hasActualTopic
                            ? ($session->actual_topic ?? '')
                            : ($hasRealizedTopic ? ($session->getAttribute('realized_topic') ?? '') : '');
                        $realizedTopic = $blankTopic ? '' : trim((string) $realizedRaw);

                        $sessionLecturers = $session->lecturers
                            ->map(static fn (Employee $emp): string => (string) ($emp->full_name_with_titles ?? $emp->full_name ?? ''))
                            ->filter(static fn (string $name): bool => $name !== '')
                            ->values()
                            ->all();
                        $rowLecturer = $sessionLecturers !== [] ? implode(', ', $sessionLecturers) : $defaultLecturerLabel;
                        $statusLabel = $this->formatSessionStatusLabel($session->status);
                        $attendanceLabel = sprintf('(%d / %d)', $presentCount, $totalStudents);

                        $rows[] = [
                            'meeting_number' => (int) $session->session_number,
                            'day_date_label' => $dayDateLabel,
                            'start_time' => $startTime !== '' ? $startTime : '-',
                            'end_time' => $endTime !== '' ? $endTime : '-',
                            'room_name' => $roomName !== '' ? $roomName : '-',
                            'status_label' => $statusLabel,
                            'planned_topic' => $blankTopic ? '' : ($plannedTopic !== '' ? $plannedTopic : '-'),
                            'realized_topic' => $blankTopic ? '' : ($realizedTopic !== '' ? $realizedTopic : '-'),
                            'attendance_label' => $attendanceLabel,
                            'lecturer_name' => $rowLecturer,
                        ];

                        $excelRows[] = [
                            (string) ($class->studyProgram?->formatted_name ?: '-'),
                            (string) ($class->course?->code ?: '-'),
                            (string) ($class->course?->name ?: '-'),
                            (string) $class->name,
                            (string) $session->session_number,
                            $dayDateLabel,
                            $startTime,
                            $endTime,
                            $roomName,
                            $statusLabel,
                            $plannedTopic,
                            $realizedTopic,
                            $attendanceLabel,
                            $rowLecturer,
                        ];
                    }
                } else {
                    $target = max(1, min(16, (int) ($class->meeting_count ?: 16)));
                    for ($i = 1; $i <= $target; $i++) {
                        $rows[] = [
                            'meeting_number' => $i,
                            'day_date_label' => '',
                            'start_time' => '',
                            'end_time' => '',
                            'room_name' => '',
                            'status_label' => $blankTopic ? '' : $this->formatSessionStatusLabel(LectureClassSession::STATUS_SCHEDULED),
                            'planned_topic' => '',
                            'realized_topic' => '',
                            'attendance_label' => sprintf('(0 / %d)', $totalStudents),
                            'lecturer_name' => $defaultLecturerLabel,
                        ];
                    }
                }

                $signatures = $class->lecturers->map(function (LectureClassLecturer $item): array {
                    $employee = $item->employee;
                    $sigUri = ($employee instanceof Employee && filled($employee->signature_path))
                        ? $this->encodePublicImageDataUri((string) $employee->signature_path)
                        : null;

                    return [
                        'name' => (string) ($employee?->full_name_with_titles ?: '-'),
                        'nip' => (string) ($employee?->nip ?: $employee?->nidn ?: '-'),
                        'signature_data_uri' => $sigUri,
                    ];
                })->values()->all();

                $classesPayload[] = [
                    'study_program_upper' => mb_strtoupper((string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-')),
                    'period_upper' => mb_strtoupper((string) ($class->academicPeriod?->name ?: $this->resolvePeriodName($periodId))),
                    'course_name' => sprintf(
                        '%s - %s',
                        (string) ($class->course?->code ?: '-'),
                        (string) ($class->course?->name ?: '-'),
                    ),
                    'lecturer_name' => $defaultLecturerLabel,
                    'credits_label' => sprintf('%s SKS', $creditsNum),
                    'class_name' => (string) $class->name,
                    'rows' => $rows,
                    'signatures' => $signatures,
                ];
            }
        }

        return [
            'title' => __('academic_reports.lecture_execution.toolbar_title'),
            'heading' => __('academic_reports.lecture_execution.report_title'),
            'orientation' => $orientation,
            'show_time' => $showTime,
            'blank_topic' => $blankTopic,
            'use_signature' => $useSignature,
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'excel_headers' => [
                'Program Studi',
                'Kode MK',
                'Mata Kuliah',
                'Kelas',
                'Tatap Muka Ke',
                'Hari/Tanggal',
                'Mulai',
                'Selesai',
                'Ruang',
                'Status',
                'Rencana Materi',
                'Realisasi Materi',
                'Kehadiran Mhs',
                'Pengajar',
            ],
            'excel_rows' => $excelRows,
            'back_url' => ClassJournalReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'jurnal-pelaksanaan-perkuliahan',
        ];
    }

    /**
     * Shared repeating-course enrollment detector used by both MK Mengulang (rep-mkmengulang)
     * and its student detail report (rep-mhsmkmengulang) so counts always match identically.
     *
     * @param  list<int>  $programIds
     * @return list<array{
     *     prodi_id: int,
     *     study_program_upper: string,
     *     course_id: int,
     *     course_code: string,
     *     course_name: string,
     *     curriculum_year: string,
     *     student_key: string,
     *     nim: string,
     *     name: string,
     *     repeating_period_label: string
     * }>
     */
    public function collectRepeatingCourseEnrollments(
        ?int $periodId,
        array $programIds = [],
        ?int $courseId = null,
        ?string $courseCode = null,
        ?string $curriculumYear = null,
    ): array {
        if (
            ! Schema::hasTable('lecture_classes')
            || ! Schema::hasTable('lecture_class_enrollments')
            || ! Schema::hasTable('academic_courses')
        ) {
            return [];
        }

        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;
        $periodLabel = (string) ($period?->name ?: $this->resolvePeriodName($periodId));

        $classQuery = LectureClass::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'course', 'enrollments.student']);

        if ($periodId !== null) {
            $classQuery->where('ref_academic_period_id', $periodId);
        }

        if ($programIds !== []) {
            $classQuery->whereIn('study_program_id', $programIds);
        }

        if ($courseId !== null) {
            $classQuery->where('course_id', $courseId);
        } elseif (filled($courseCode)) {
            $codeTarget = trim((string) $courseCode);
            $classQuery->whereHas('course', static fn (Builder $q): Builder => $q->where('code', $codeTarget));
        }

        if (filled($curriculumYear)) {
            $yearTarget = trim((string) $curriculumYear);
            $classQuery->where(static function (Builder $q) use ($yearTarget): void {
                $q->where('curriculum_year', $yearTarget)
                    ->orWhereHas('course', static fn (Builder $c): Builder => $c->where('curriculum_year', $yearTarget));
            });
        }

        $currentClasses = $classQuery->get();
        if ($currentClasses->isEmpty()) {
            return [];
        }

        $hasIsRetakeCol = Schema::hasColumn('lecture_class_enrollments', 'is_retake');
        $hasIsRepeatCol = Schema::hasColumn('lecture_class_enrollments', 'is_repeat');

        $priorPeriodIds = [];
        if ($period instanceof AcademicPeriod && Schema::hasTable('ref_academic_periods')) {
            $priorPeriodIds = AcademicPeriod::query()
                ->where('code', '<', (string) $period->code)
                ->pluck('id')
                ->all();
        }

        $currentStudentIds = $currentClasses
            ->flatMap(static fn (LectureClass $c) => $c->enrollments->pluck('student_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $currentStudentNims = $currentClasses
            ->flatMap(static fn (LectureClass $c) => $c->enrollments->map(static fn (LectureClassEnrollment $e): string => trim((string) ($e->student?->nim ?: $e->student_nim ?: ''))))
            ->filter(static fn (string $nim): bool => $nim !== '')
            ->unique()
            ->values()
            ->all();

        $priorByStudentId = [];
        $priorByStudentNim = [];

        if ($priorPeriodIds !== [] && ($currentStudentIds !== [] || $currentStudentNims !== [])) {
            $priorClassRows = LectureClass::query()
                ->withoutUnitScope()
                ->whereIn('ref_academic_period_id', $priorPeriodIds)
                ->with('course:id,code')
                ->get(['id', 'course_id'])
                ->keyBy('id');

            if ($priorClassRows->isNotEmpty()) {
                $priorEnrollments = LectureClassEnrollment::query()
                    ->whereIn('lecture_class_id', $priorClassRows->keys()->all())
                    ->where(static function (Builder $q) use ($currentStudentIds, $currentStudentNims): void {
                        if ($currentStudentIds !== []) {
                            $q->whereIn('student_id', $currentStudentIds);
                        }
                        if ($currentStudentNims !== []) {
                            if ($currentStudentIds !== []) {
                                $q->orWhereIn('student_nim', $currentStudentNims);
                            } else {
                                $q->whereIn('student_nim', $currentStudentNims);
                            }
                        }
                    })
                    ->get(['lecture_class_id', 'student_id', 'student_nim']);

                foreach ($priorEnrollments as $prior) {
                    $priorClass = $priorClassRows->get($prior->lecture_class_id);
                    if (! $priorClass instanceof LectureClass) {
                        continue;
                    }

                    $courseIdKey = 'id:'.(int) $priorClass->course_id;
                    $priorCode = strtoupper(trim((string) ($priorClass->course?->code ?? '')));
                    $courseCodeKey = $priorCode !== '' ? 'code:'.$priorCode : null;

                    if ($prior->student_id !== null) {
                        $sid = (int) $prior->student_id;
                        $priorByStudentId[$sid][$courseIdKey] = true;
                        if ($courseCodeKey !== null) {
                            $priorByStudentId[$sid][$courseCodeKey] = true;
                        }
                    }

                    $nim = trim((string) ($prior->student_nim ?? ''));
                    if ($nim !== '') {
                        $priorByStudentNim[$nim][$courseIdKey] = true;
                        if ($courseCodeKey !== null) {
                            $priorByStudentNim[$nim][$courseCodeKey] = true;
                        }
                    }
                }
            }
        }

        $matches = [];

        foreach ($currentClasses as $class) {
            $course = $class->course;
            if ($course === null) {
                continue;
            }

            $prodiId = (int) $class->study_program_id;
            $cId = (int) $course->getKey();
            $cCode = trim((string) ($course->code ?: '-'));
            $cCodeUpper = strtoupper($cCode);
            $currYear = trim((string) ($class->curriculum_year ?: $course->curriculum_year ?: '-'));
            $prodiUpper = mb_strtoupper((string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-'));

            foreach ($class->enrollments as $enrollment) {
                $isRetakeFlag = ($hasIsRetakeCol && (bool) $enrollment->is_retake)
                    || ($hasIsRepeatCol && (bool) $enrollment->getAttribute('is_repeat'));

                $sid = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
                $nim = trim((string) ($enrollment->student?->nim ?: $enrollment->student_nim ?: ''));
                $name = trim((string) ($enrollment->student?->full_name ?: $enrollment->student_name ?: ''));

                $hadPriorById = $sid !== null && (
                    isset($priorByStudentId[$sid]['id:'.$cId])
                    || ($cCodeUpper !== '-' && isset($priorByStudentId[$sid]['code:'.$cCodeUpper]))
                );
                $hadPriorByNim = $nim !== '' && (
                    isset($priorByStudentNim[$nim]['id:'.$cId])
                    || ($cCodeUpper !== '-' && isset($priorByStudentNim[$nim]['code:'.$cCodeUpper]))
                );

                if (! $isRetakeFlag && ! $hadPriorById && ! $hadPriorByNim) {
                    continue;
                }

                $studentUniqueKey = $sid !== null ? 'id:'.$sid : 'nim:'.$nim.'|enr:'.$enrollment->getKey();

                $matches[] = [
                    'prodi_id' => $prodiId,
                    'study_program_upper' => $prodiUpper,
                    'course_id' => $cId,
                    'course_code' => $cCode,
                    'course_name' => (string) ($course->name ?: '-'),
                    'curriculum_year' => $currYear,
                    'student_key' => $studentUniqueKey,
                    'nim' => $nim !== '' ? $nim : '-',
                    'name' => $name !== '' ? $name : '-',
                    'repeating_period_label' => $periodLabel,
                ];
            }
        }

        return $matches;
    }

    /**
     * Build payload for Laporan > Perkuliahan > MK Mengulang (rep-mkmengulang).
     * Detects repeating course enrollments via is_retake / is_repeat flag OR prior-period
     * enrollment in the same course_id / course code.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildRepeatingCoursesReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : $this->resolveDefaultUnitKey());

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $kop = $this->buildInstitutionKop();

        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;
        $periodUpper = mb_strtoupper((string) ($period?->name ?: $this->resolvePeriodName($periodId)));
        $programIds = filled($unitKey) ? $this->resolveStudyProgramIdsForUnit($unitKey) : [];

        $matches = $this->collectRepeatingCourseEnrollments($periodId, $programIds);
        $grouped = [];

        foreach ($matches as $match) {
            $prodiId = $match['prodi_id'];
            $courseBucketKey = $match['curriculum_year'].'|'.$match['course_id'];

            if (! isset($grouped[$prodiId])) {
                $grouped[$prodiId] = [
                    'prodi_id' => $prodiId,
                    'study_program_upper' => $match['study_program_upper'],
                    'courses' => [],
                ];
            }

            if (! isset($grouped[$prodiId]['courses'][$courseBucketKey])) {
                $grouped[$prodiId]['courses'][$courseBucketKey] = [
                    'course_id' => $match['course_id'],
                    'curriculum_year' => $match['curriculum_year'],
                    'course_code' => $match['course_code'],
                    'course_name' => $match['course_name'],
                    'students' => [],
                ];
            }

            $grouped[$prodiId]['courses'][$courseBucketKey]['students'][$match['student_key']] = true;
        }

        ksort($grouped);
        $sections = [];

        foreach ($grouped as $prodiData) {
            $courseRows = [];
            foreach ($prodiData['courses'] as $courseData) {
                $detailParams = array_filter([
                    'academic_period_id' => $periodId,
                    'study_program_id' => $prodiData['prodi_id'],
                    'course_id' => $courseData['course_id'],
                    'curriculum_year' => $courseData['curriculum_year'] !== '-' ? $courseData['curriculum_year'] : null,
                    'use_kop' => $useKop ? '1' : '0',
                ], static fn (mixed $v): bool => $v !== null && $v !== '');

                $courseRows[] = [
                    'curriculum_year' => $courseData['curriculum_year'],
                    'course_code' => $courseData['course_code'],
                    'course_name' => $courseData['course_name'],
                    'student_count' => count($courseData['students']),
                    'detail_url' => route('academic.reports.repeating-course-students', $detailParams),
                ];
            }

            usort($courseRows, static function (array $a, array $b): int {
                $countCmp = $b['student_count'] <=> $a['student_count'];
                if ($countCmp !== 0) {
                    return $countCmp;
                }

                return strcmp($a['course_code'], $b['course_code']);
            });

            $numberedRows = [];
            foreach ($courseRows as $idx => $row) {
                $numberedRows[] = array_merge(['no' => $idx + 1], $row);
            }

            $sections[] = [
                'study_program_upper' => $prodiData['study_program_upper'],
                'period_upper' => $periodUpper,
                'rows' => $numberedRows,
            ];
        }

        if ($sections === []) {
            $sections[] = [
                'study_program_upper' => mb_strtoupper($this->resolveUnitDisplayLabel($unitKey)),
                'period_upper' => $periodUpper,
                'rows' => [],
            ];
        }

        return [
            'title' => __('academic_reports.repeating_courses.toolbar_title'),
            'heading' => __('academic_reports.repeating_courses.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'period_upper' => $periodUpper,
            'sections' => $sections,
            'back_url' => RepeatingCoursesReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'daftar-mk-mengulang',
        ];
    }

    /**
     * Exam type select options for Berita Acara Ujian and Kartu Ujian.
     *
     * @return array<string, string>
     */
    public static function examTypeOptions(): array
    {
        return [
            'UTS' => __('academic_reports.exam_common.types.UTS'),
            'UAS' => __('academic_reports.exam_common.types.UAS'),
        ];
    }

    /**
     * Records-per-page select options for Berita Acara Ujian.
     *
     * @return array<string, string>
     */
    public static function examMinutesPerPageOptions(): array
    {
        return [
            '10' => '10',
            '20' => '20',
            '25' => '25',
            '30' => __('academic_reports.exam_minutes.per_page_30'),
            'all' => __('academic_reports.exam_minutes.per_page_all'),
        ];
    }

    /**
     * Return available curriculum years sorted descending (e.g. ['2026' => '2026', '2025' => '2025']).
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = [];

        if (Schema::hasTable('ref_curriculum_years')) {
            foreach (RefCurriculumYear::query()->orderByDesc('year')->pluck('year') as $year) {
                $val = trim((string) $year);
                if ($val !== '') {
                    $years[$val] = $val;
                }
            }
        }

        if (Schema::hasTable('study_program_curricula')) {
            foreach (StudyProgramCurriculum::query()->withoutUnitScope()->distinct()->orderByDesc('curriculum_year')->pluck('curriculum_year') as $year) {
                $val = trim((string) $year);
                if ($val !== '') {
                    $years[$val] = $val;
                }
            }
        }

        if (Schema::hasTable('academic_courses') && Schema::hasColumn('academic_courses', 'curriculum_year')) {
            foreach (Course::query()->withoutUnitScope()->distinct()->orderByDesc('curriculum_year')->pluck('curriculum_year') as $year) {
                $val = trim((string) $year);
                if ($val !== '') {
                    $years[$val] = $val;
                }
            }
        }

        krsort($years, SORT_STRING);

        return $years;
    }

    /**
     * Resolve the latest available curriculum year string.
     */
    public function resolveDefaultCurriculumYear(): ?string
    {
        $options = $this->getCurriculumYearOptions();
        $first = array_key_first($options);

        return $first !== null ? (string) $first : null;
    }

    /**
     * Searchable course options scoped by curriculum year and optional study program for Silabus Mata Kuliah.
     *
     * @return array<int, string>
     */
    public function getCourseOptionsForSyllabus(?string $curriculumYear = null, ?int $studyProgramId = null): array
    {
        if (! Schema::hasTable('academic_courses')) {
            return [];
        }

        $query = Course::query()->withoutUnitScope();

        if (filled($curriculumYear) && Schema::hasColumn('academic_courses', 'curriculum_year')) {
            $query->where('curriculum_year', trim((string) $curriculumYear));
        }

        if ($studyProgramId !== null) {
            $query->where('study_program_id', $studyProgramId);
        }

        return $query
            ->orderBy('code')
            ->limit(250)
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(static fn (Course $course): array => [
                (int) $course->getKey() => sprintf('%s - %s', (string) ($course->code ?: '-'), (string) ($course->name ?: '-')),
            ])
            ->all();
    }

    /**
     * Resolve minimum attendance percentage required for UTS or UAS eligibility.
     */
    public function resolveMinAttendanceThreshold(?int $periodId, ?int $studyProgramId, string $examTypeCode): float
    {
        $isMidterm = strtoupper(trim($examTypeCode)) === 'UTS';

        if ($periodId !== null && $studyProgramId !== null && Schema::hasTable('academic_unit_settings')) {
            $col = $isMidterm ? 'midterm_min_attendance_percent' : 'final_exam_min_attendance_percent';
            if (Schema::hasColumn('academic_unit_settings', $col)) {
                $unitSetting = AcademicUnitSetting::query()
                    ->where('ref_academic_period_id', $periodId)
                    ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
                    ->where('unit_id', $studyProgramId)
                    ->first();

                if ($unitSetting !== null && is_numeric($unitSetting->getAttribute($col))) {
                    $val = (float) $unitSetting->getAttribute($col);
                    if ($val > 0) {
                        return $val;
                    }
                }
            }
        }

        try {
            $academicSettings = app(AcademicSettings::class);
            $configured = (float) ($academicSettings->min_attendance_percentage ?? 0);
            if ($configured > 0) {
                return $configured;
            }
        } catch (Throwable) {
            // Fall through to 75% default when settings table is not seeded.
        }

        return 75.0;
    }

    /**
     * Resolve set of student IDs having active finance hold or overdue/unpaid exam-blocking bills.
     *
     * @param  list<int>  $studentIds
     * @return array<int, true>
     */
    public function resolveStudentsWithFinanceDebt(array $studentIds, ?int $periodId, string $examTypeCode): array
    {
        if ($studentIds === []) {
            return [];
        }

        $flagged = [];

        if (Schema::hasTable('student_semester_statuses') && Schema::hasColumn('student_semester_statuses', 'is_held_finance')) {
            $query = StudentSemesterStatus::query()
                ->whereIn('student_id', $studentIds)
                ->where('is_held_finance', true);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            foreach ($query->pluck('student_id') as $sid) {
                $flagged[(int) $sid] = true;
            }
        }

        if (Schema::hasTable('finance_invoices') && Schema::hasColumn('finance_invoices', 'student_id')) {
            $stage = strtoupper(trim($examTypeCode)) === 'UTS' ? 'midterm_exam' : 'final_exam';
            $today = now('Asia/Jakarta')->toDateString();

            $invoiceQuery = DB::table('finance_invoices')
                ->whereIn('student_id', $studentIds)
                ->where('status', 'unpaid');

            if ($periodId !== null && Schema::hasColumn('finance_invoices', 'academic_period_id')) {
                $invoiceQuery->where('academic_period_id', $periodId);
            }

            $hasDueDate = Schema::hasColumn('finance_invoices', 'due_date');
            $hasStage = Schema::hasColumn('finance_invoices', 'blocking_stage');

            $invoiceQuery->where(static function ($q) use ($hasDueDate, $hasStage, $today, $stage): void {
                if ($hasStage) {
                    $q->where('blocking_stage', $stage);
                }
                if ($hasDueDate) {
                    if ($hasStage) {
                        $q->orWhere(static function ($due) use ($today): void {
                            $due->whereNotNull('due_date')->where('due_date', '<=', $today);
                        });
                    } else {
                        $q->whereNotNull('due_date')->where('due_date', '<=', $today);
                    }
                }
            });

            foreach ($invoiceQuery->pluck('student_id') as $sid) {
                if ($sid !== null) {
                    $flagged[(int) $sid] = true;
                }
            }
        }

        if (Schema::hasTable('student_bills') && Schema::hasColumn('student_bills', 'student_id')) {
            $billQuery = DB::table('student_bills')->whereIn('student_id', $studentIds);
            if (Schema::hasColumn('student_bills', 'status')) {
                $billQuery->whereIn('status', ['unpaid', 'overdue']);
            }
            foreach ($billQuery->pluck('student_id') as $sid) {
                if ($sid !== null) {
                    $flagged[(int) $sid] = true;
                }
            }
        }

        return $flagged;
    }

    /**
     * Build payload for Laporan > Perkuliahan > Laporan Kuesioner (rep-angket).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildQuestionnaireReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);

        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $classesPayload = [];

        $hasQuestionsTable = Schema::hasTable('questionnaire_questions');
        $hasAnswersScaleTable = Schema::hasTable('questionnaire_answers');
        $hasResponsesTable = Schema::hasTable('lecture_class_questionnaire_answers');

        $periodQuestions = collect();
        if ($hasQuestionsTable) {
            $qQuery = QuestionnaireQuestion::query()
                ->with('edomCategory')
                ->where('is_active', true);

            if ($periodId !== null) {
                $qQuery->where('ref_academic_period_id', $periodId);
            }

            $periodQuestions = $qQuery->orderBy('sort_order')->orderBy('id')->get();
        }

        $answerOptions = [];
        if ($hasAnswersScaleTable) {
            $aQuery = QuestionnaireAnswer::query();
            if ($periodId !== null) {
                $aQuery->where('ref_academic_period_id', $periodId);
            }
            $answerOptions = $aQuery
                ->orderBy('score')
                ->orderBy('sort_order')
                ->get()
                ->unique('score')
                ->map(static fn (QuestionnaireAnswer $opt): array => [
                    'score' => (int) $opt->score,
                    'label' => (string) $opt->label,
                ])
                ->values()
                ->all();
        }

        if (Schema::hasTable('lecture_classes')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with(['academicPeriod', 'studyProgram', 'course', 'lecturers.employee', 'enrollments']);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($lecturerId !== null) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
            $classIds = $classes->pluck('id')->all();

            $responsesByClass = collect();
            if ($hasResponsesTable && $classIds !== []) {
                $respQuery = LectureClassQuestionnaireAnswer::query()->whereIn('lecture_class_id', $classIds);
                if ($lecturerId !== null) {
                    $respQuery->where('employee_id', $lecturerId);
                }
                $responsesByClass = $respQuery->get()->groupBy('lecture_class_id');
            }

            foreach ($classes as $class) {
                $classResponses = $responsesByClass->get($class->getKey(), collect());
                $respondedCount = $classResponses->pluck('lecture_class_enrollment_id')->filter()->unique()->count();
                $enrolledCount = max($class->enrollments->count(), (int) ($class->enrolled_count ?? 0));

                $lecturerNames = $class->lecturers
                    ->when($lecturerId !== null, static fn (Collection $col): Collection => $col->where('employee_id', $lecturerId))
                    ->map(static fn (LectureClassLecturer $item): string => (string) ($item->employee?->full_name_with_titles ?? ''))
                    ->filter(static fn (string $name): bool => $name !== '')
                    ->values()
                    ->all();

                $groupedQuestions = [];
                $hasQuestions = $periodQuestions->isNotEmpty();

                if ($hasQuestions) {
                    $maxScaleScore = count($answerOptions) > 0
                        ? max(1, (int) max(array_column($answerOptions, 'score')))
                        : 4;

                    $byCategory = $periodQuestions->groupBy(static function (QuestionnaireQuestion $q): string {
                        $cat = trim((string) ($q->edomCategory?->name ?: $q->category ?: ''));

                        return $cat !== '' ? $cat : __('academic_reports.questionnaire.default_category');
                    });

                    $questionNo = 1;
                    foreach ($byCategory as $categoryName => $catQuestions) {
                        $items = [];
                        $scaleScores = [];

                        foreach ($catQuestions as $question) {
                            $qResp = $classResponses->where('questionnaire_question_id', $question->getKey());
                            $isEssay = (bool) ($question->is_essay || $question->question_type === QuestionnaireQuestion::TYPE_OPEN);

                            $optionCounts = [];
                            foreach ($answerOptions as $opt) {
                                $optionCounts[] = $qResp->where('score', $opt['score'])->count();
                            }

                            $scoreDisplay = '-';
                            if (! $isEssay && $respondedCount > 0) {
                                $scoredCount = $qResp->whereNotNull('score')->count();
                                $sumScore = (float) $qResp->sum('score');
                                $scaleVal = $scoredCount > 0
                                    ? round(($sumScore / max(1, $respondedCount * $maxScaleScore)) * 100, 2)
                                    : 0.0;
                                $scaleScores[] = $scaleVal;
                                $scoreDisplay = $this->formatCleanNumber($scaleVal);
                            }

                            $items[] = [
                                'no' => $questionNo++,
                                'question_text' => (string) $question->question_text,
                                'is_essay' => $isEssay,
                                'option_counts' => $optionCounts,
                                'scale_score' => $scoreDisplay,
                            ];
                        }

                        $catAvg = count($scaleScores) > 0
                            ? $this->formatCleanNumber(round(array_sum($scaleScores) / count($scaleScores), 2))
                            : '-';

                        $groupedQuestions[] = [
                            'category_name' => (string) $categoryName,
                            'items' => $items,
                            'category_average' => $catAvg,
                        ];
                    }
                }

                $creditsNum = $this->formatCleanNumber((float) ($class->effective_credits ?? $class->course?->total_credits ?? 0));

                $classesPayload[] = [
                    'study_program_upper' => mb_strtoupper((string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-')),
                    'period_upper' => mb_strtoupper((string) ($class->academicPeriod?->name ?: $this->resolvePeriodName($periodId))),
                    'course_name' => sprintf(
                        '%s - %s',
                        (string) ($class->course?->code ?: '-'),
                        (string) ($class->course?->name ?: '-'),
                    ),
                    'credits_label' => sprintf('%s SKS', $creditsNum),
                    'class_name' => (string) $class->name,
                    'lecturer_name' => $lecturerNames !== [] ? implode(', ', $lecturerNames) : '-',
                    'responded_count' => $respondedCount,
                    'enrolled_count' => $enrolledCount,
                    'has_questions' => $hasQuestions,
                    'answer_options' => $answerOptions,
                    'table_colspan' => 2 + count($answerOptions) + ($hasQuestions ? 1 : 0),
                    'questions' => $groupedQuestions,
                ];
            }
        }

        return [
            'title' => __('academic_reports.questionnaire.toolbar_title'),
            'heading' => __('academic_reports.questionnaire.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'back_url' => QuestionnaireReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'laporan-kuesioner',
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Berita Acara Ujian (rep-absensiujian).
     * Pre-chunks and pre-pairs students so Blade renders zigzag TANDA TANGAN without @php.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildExamMinutesReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);

        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $examTypeCode = strtoupper(trim((string) ($filters['exam_type'] ?? 'UAS')));
        if (! in_array($examTypeCode, ['UTS', 'UAS'], true)) {
            $examTypeCode = 'UAS';
        }
        $examTypeDb = strtolower($examTypeCode);
        $examTypeFull = $examTypeCode === 'UTS'
            ? __('academic_reports.exam_common.full_names.UTS')
            : __('academic_reports.exam_common.full_names.UAS');
        $examTypeLabel = sprintf('%s (%s)', $examTypeFull, $examTypeCode);

        $examDateFilter = filled($filters['exam_date'] ?? null) ? trim((string) $filters['exam_date']) : null;
        $participantScope = strtolower(trim((string) ($filters['participant_scope'] ?? 'all'))) === 'group' ? 'group' : 'all';
        $showMinutesPage = $this->resolveBooleanFilter($filters, 'show_minutes_page', 'minutes_page', false);
        $showSignature = $this->resolveBooleanFilter($filters, 'show_signature', 'use_signature', true);
        $perPageRaw = strtolower(trim((string) ($filters['per_page'] ?? '30')));
        $perPage = $perPageRaw === 'all' ? 0 : max(1, (int) (is_numeric($perPageRaw) ? $perPageRaw : 30));
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $locale = app()->getLocale();
        $printDateLabel = now('Asia/Jakarta')->locale($locale)->translatedFormat('j F Y');
        $city = trim((string) ($kop['city'] ?? ''));
        $cityDateLabel = $city !== '' ? $city.', '.$printDateLabel : $printDateLabel;

        $blocks = [];

        if (Schema::hasTable('lecture_classes')) {
            $hasExamsTable = Schema::hasTable('lecture_class_exams');
            $hasParticipantsTable = Schema::hasTable('lecture_class_exam_participants');
            $hasAttendanceTable = Schema::hasTable('lecture_class_session_student_attendances');
            $hasValidCol = $hasAttendanceTable && Schema::hasColumn('lecture_class_session_student_attendances', 'is_valid');

            $relations = [
                'academicPeriod',
                'studyProgram',
                'course',
                'lecturers.employee',
                'sessions',
                'enrollments.student',
            ];
            if ($hasExamsTable) {
                $relations[] = 'exams.room';
                if ($hasParticipantsTable) {
                    $relations[] = 'exams.participants.enrollment.student';
                }
            }

            $query = LectureClass::query()->withoutUnitScope()->with($relations);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

            // Preload student attendance & finance debt flags across all matched classes.
            $allStudentIds = $classes
                ->flatMap(static fn (LectureClass $c) => $c->enrollments->pluck('student_id'))
                ->filter()
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $financeDebtMap = $this->resolveStudentsWithFinanceDebt($allStudentIds, $periodId, $examTypeCode);

            $allSessionIds = $classes->flatMap(static fn (LectureClass $c) => $c->sessions->pluck('id'))->unique()->values()->all();
            $attendancesBySession = collect();
            if ($hasAttendanceTable && $allSessionIds !== []) {
                $attendancesBySession = LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $allSessionIds)
                    ->get()
                    ->groupBy('lecture_class_session_id');
            }

            foreach ($classes as $class) {
                $minAttendancePct = $this->resolveMinAttendanceThreshold($periodId, (int) $class->study_program_id, $examTypeCode);
                $sessionCount = $class->sessions->count();

                // Present counts per student for this class
                $presentByStudentKey = [];
                foreach ($class->sessions as $session) {
                    foreach ($attendancesBySession->get($session->getKey(), collect()) as $att) {
                        if ($hasValidCol && $att->is_valid === false) {
                            continue;
                        }
                        $statusStr = strtolower(trim($this->stringifyEnumOrScalar($att->status, '')));
                        if (! in_array($statusStr, ['present', 'h', 'hadir'], true)) {
                            continue;
                        }
                        if ($att->student_id !== null) {
                            $k = 'id:'.(int) $att->student_id;
                            $presentByStudentKey[$k] = ($presentByStudentKey[$k] ?? 0) + 1;
                        }
                        if (filled($att->student_nim)) {
                            $kn = 'nim:'.trim((string) $att->student_nim);
                            $presentByStudentKey[$kn] = ($presentByStudentKey[$kn] ?? 0) + 1;
                        }
                    }
                }

                $matchingExams = $hasExamsTable
                    ? $class->exams->filter(static function (LectureClassExam $exam) use ($examTypeDb, $examDateFilter): bool {
                        if (strtolower((string) $exam->exam_type) !== $examTypeDb) {
                            return false;
                        }
                        if ($examDateFilter !== null && $exam->exam_date?->toDateString() !== $examDateFilter) {
                            return false;
                        }

                        return true;
                    })->values()
                    : collect();

                if ($examDateFilter !== null && $hasExamsTable && $matchingExams->isEmpty()) {
                    continue;
                }

                // Determine groups to render (exam groups when participant_scope === 'group' and groups exist, else full class roster)
                $groupDefinitions = [];
                if ($participantScope === 'group' && $matchingExams->isNotEmpty()) {
                    foreach ($matchingExams as $exam) {
                        $examEnrollments = $hasParticipantsTable
                            ? $exam->participants
                                ->map(static fn (LectureClassExamParticipant $p): ?LectureClassEnrollment => $p->enrollment)
                                ->filter()
                                ->values()
                            : collect();

                        if ($examEnrollments->isEmpty()) {
                            $examEnrollments = $class->enrollments
                                ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->student?->nim ?: $e->student_nim ?: ''))
                                ->values();
                        }

                        $groupDefinitions[] = [
                            'exam' => $exam,
                            'group_label' => (string) ($exam->group_number ?: '-'),
                            'enrollments' => $examEnrollments,
                        ];
                    }
                } else {
                    $firstExam = $matchingExams->first();
                    $groupDefinitions[] = [
                        'exam' => $firstExam,
                        'group_label' => '-',
                        'enrollments' => $class->enrollments
                            ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->student?->nim ?: $e->student_nim ?: ''))
                            ->values(),
                    ];
                }

                $primaryLecturer = $class->lecturers->first()?->employee;
                $lecturerName = $primaryLecturer instanceof Employee
                    ? (string) $primaryLecturer->full_name_with_titles
                    : (string) ($kop['signatory']['name'] ?: '-');
                $lecturerIdLabel = 'NIP.';
                $lecturerIdNumber = '-';
                $lecturerSigUri = null;
                if ($primaryLecturer instanceof Employee) {
                    if (filled($primaryLecturer->nip)) {
                        $lecturerIdLabel = 'NIP.';
                        $lecturerIdNumber = (string) $primaryLecturer->nip;
                    } elseif (filled($primaryLecturer->nidn)) {
                        $lecturerIdLabel = 'NIDN.';
                        $lecturerIdNumber = (string) $primaryLecturer->nidn;
                    }
                    if (filled($primaryLecturer->signature_path)) {
                        $lecturerSigUri = $this->encodePublicImageDataUri((string) $primaryLecturer->signature_path);
                    }
                }

                foreach ($groupDefinitions as $groupDef) {
                    /** @var ?LectureClassExam $exam */
                    $exam = $groupDef['exam'];
                    $scheduleLabel = '-';
                    $roomName = $this->resolveClassRoomName($class);

                    if ($exam instanceof LectureClassExam) {
                        $datePart = $exam->exam_date !== null ? $this->formatIndonesianLongDate($exam->exam_date) : '';
                        $timePart = $exam->time_range !== '-' ? $exam->time_range : '';
                        $joined = implode(', ', array_filter([$datePart, $timePart]));
                        $scheduleLabel = $joined !== '' ? $joined : '-';
                        if ($exam->room !== null) {
                            $roomName = $exam->room_display_label;
                        }
                    }

                    $studentItems = [];
                    $idx = 1;
                    foreach ($groupDef['enrollments'] as $enrollment) {
                        $sid = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
                        $nim = (string) ($enrollment->student?->nim ?: $enrollment->student_nim ?: '-');
                        $name = (string) ($enrollment->student?->full_name ?: $enrollment->student_name ?: '-');

                        $hasFinanceDebt = $sid !== null && isset($financeDebtMap[$sid]);

                        $present = 0;
                        if ($sid !== null && isset($presentByStudentKey['id:'.$sid])) {
                            $present = $presentByStudentKey['id:'.$sid];
                        } elseif (isset($presentByStudentKey['nim:'.trim($nim)])) {
                            $present = $presentByStudentKey['nim:'.trim($nim)];
                        }

                        $attendancePct = $sessionCount > 0 ? round(($present / $sessionCount) * 100, 2) : 100.0;
                        $hasLowAttendance = $sessionCount > 0 && $attendancePct < $minAttendancePct;

                        $marker = '';
                        if ($hasFinanceDebt && $hasLowAttendance) {
                            $marker = '***';
                        } elseif ($hasFinanceDebt) {
                            $marker = '*';
                        } elseif ($hasLowAttendance) {
                            $marker = '**';
                        }

                        $studentItems[] = [
                            'no' => $idx++,
                            'nim' => $nim,
                            'name' => $name,
                            'has_finance_debt' => $hasFinanceDebt,
                            'has_low_attendance' => $hasLowAttendance,
                            'marker' => $marker,
                        ];
                    }

                    $chunks = ($perPage > 0 && count($studentItems) > $perPage)
                        ? array_chunk($studentItems, $perPage)
                        : [$studentItems];

                    $pages = [];
                    $totalPages = count($chunks);
                    foreach ($chunks as $chunkIndex => $chunkRows) {
                        $rowPairs = [];
                        $count = count($chunkRows);
                        for ($i = 0; $i < $count; $i += 2) {
                            $rowPairs[] = [
                                'left' => $chunkRows[$i],
                                'right' => ($i + 1 < $count) ? $chunkRows[$i + 1] : null,
                            ];
                        }

                        $pages[] = [
                            'page_number' => $chunkIndex + 1,
                            'total_pages' => $totalPages,
                            'row_pairs' => $rowPairs,
                            'has_rows' => $count > 0,
                        ];
                    }

                    $blocks[] = [
                        'exam_type_code' => $examTypeCode,
                        'exam_type_label' => $examTypeLabel,
                        'heading' => __('academic_reports.exam_minutes.sheet_heading', ['code' => $examTypeCode]),
                        'study_program_label' => (string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-'),
                        'period_label' => (string) ($class->academicPeriod?->name ?: $this->resolvePeriodName($periodId)),
                        'schedule_label' => $scheduleLabel,
                        'room_name' => $roomName !== '' ? $roomName : '-',
                        'course_label' => sprintf('%s - %s', (string) ($class->course?->code ?: '-'), (string) ($class->course?->name ?: '-')),
                        'class_name' => (string) $class->name,
                        'group_label' => (string) $groupDef['group_label'],
                        'total_participants' => count($studentItems),
                        'min_attendance_percent' => $this->formatCleanNumber($minAttendancePct),
                        'pages' => $pages,
                        'city' => $city,
                        'print_date_label' => $printDateLabel,
                        'city_date_label' => $cityDateLabel,
                        'lecturer_name' => $lecturerName,
                        'lecturer_id_label' => $lecturerIdLabel,
                        'lecturer_id_number' => $lecturerIdNumber,
                        'signature_data_uri' => $lecturerSigUri,
                    ];
                }
            }
        }

        return [
            'title' => __('academic_reports.exam_minutes.toolbar_title'),
            'heading' => __('academic_reports.exam_minutes.sheet_heading', ['code' => $examTypeCode]),
            'exam_type_code' => $examTypeCode,
            'exam_type_label' => $examTypeLabel,
            'orientation' => 'portrait',
            'show_minutes_page' => $showMinutesPage,
            'show_signature' => $showSignature,
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'blocks' => $blocks,
            'back_url' => ExamMinutesReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'berita-acara-ujian-'.strtolower($examTypeCode),
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Kartu Ujian (rep-kartuujian).
     * Supports single or multi-student batch mode (1 card page per student).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildExamCardReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);

        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : (filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null);

        $examTypeCode = strtoupper(trim((string) ($filters['exam_type'] ?? 'UAS')));
        if (! in_array($examTypeCode, ['UTS', 'UAS'], true)) {
            $examTypeCode = 'UAS';
        }
        $examTypeFull = $examTypeCode === 'UTS'
            ? __('academic_reports.exam_common.full_names.UTS')
            : __('academic_reports.exam_common.full_names.UAS');

        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $studentsPayload = [];

        if (Schema::hasTable('academic_students')) {
            $students = $this->queryPeriodStudents($periodId, $unitKey, $entryYear, $studentId);
            $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            $enrollmentsByStudent = collect();
            $attendancesBySession = collect();
            $hasAttendanceTable = Schema::hasTable('lecture_class_session_student_attendances');
            $hasValidCol = $hasAttendanceTable && Schema::hasColumn('lecture_class_session_student_attendances', 'is_valid');

            if ($studentIds !== [] && Schema::hasTable('lecture_class_enrollments') && Schema::hasTable('lecture_classes')) {
                $enrollmentQuery = LectureClassEnrollment::query()
                    ->with(['lectureClass.course', 'lectureClass.sessions'])
                    ->whereIn('student_id', $studentIds);

                if ($periodId !== null) {
                    $enrollmentQuery->whereHas('lectureClass', static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $periodId));
                }

                $allEnrollments = $enrollmentQuery->get();
                $enrollmentsByStudent = $allEnrollments->groupBy('student_id');

                $allSessionIds = $allEnrollments
                    ->flatMap(static fn (LectureClassEnrollment $e) => $e->lectureClass?->sessions?->pluck('id') ?? collect())
                    ->unique()
                    ->values()
                    ->all();

                if ($hasAttendanceTable && $allSessionIds !== []) {
                    $attendancesBySession = LectureClassSessionStudentAttendance::query()
                        ->whereIn('lecture_class_session_id', $allSessionIds)
                        ->whereIn('student_id', $studentIds)
                        ->get()
                        ->groupBy('lecture_class_session_id');
                }
            }

            $hasPhotoCol = Schema::hasColumn('academic_students', 'photo_path');

            foreach ($students as $student) {
                $student->loadMissing(['studyProgram', 'semesterStatuses']);
                $akm = $periodId !== null
                    ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                    : $student->resolveLatestSemesterStatus();

                $semester = (string) max(1, (int) ($akm?->semester_number ?: $student->current_semester ?: 1));
                $photoUri = ($hasPhotoCol && filled($student->photo_path))
                    ? $this->encodePublicImageDataUri((string) $student->photo_path)
                    : null;

                $minPct = $this->resolveMinAttendanceThreshold($periodId, (int) $student->study_program_id, $examTypeCode);

                $studentEnrollments = $enrollmentsByStudent
                    ->get($student->getKey(), collect())
                    ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->lectureClass?->course?->code ?? ''))
                    ->values();

                $courses = [];
                $totalSks = 0.0;
                $no = 1;

                foreach ($studentEnrollments as $enrollment) {
                    $class = $enrollment->lectureClass;
                    if (! $class instanceof LectureClass) {
                        continue;
                    }

                    $sessions = $class->sessions;
                    $sessionCount = $sessions->count();
                    $presentCount = 0;

                    foreach ($sessions as $session) {
                        $att = $attendancesBySession
                            ->get($session->getKey(), collect())
                            ->firstWhere('student_id', $student->getKey());

                        if ($att !== null) {
                            if ($hasValidCol && $att->is_valid === false) {
                                continue;
                            }
                            $statusStr = strtolower(trim($this->stringifyEnumOrScalar($att->status, '')));
                            if (in_array($statusStr, ['present', 'h', 'hadir'], true)) {
                                $presentCount++;
                            }
                        }
                    }

                    $pct = $sessionCount > 0 ? round(($presentCount / $sessionCount) * 100, 2) : 100.0;
                    $meetsAttendance = $sessionCount === 0 || $pct >= $minPct;

                    $sksFloat = (float) ($class->effective_credits ?? $class->course?->total_credits ?? 0);
                    $totalSks += $sksFloat;

                    $courses[] = [
                        'no' => $no++,
                        'course_code' => (string) ($class->course?->code ?: '-'),
                        'course_name' => (string) ($class->course?->name ?: '-'),
                        'attendance_status' => $meetsAttendance
                            ? __('academic_reports.exam_card.attendance_met')
                            : __('academic_reports.exam_card.attendance_not_met'),
                        'sks' => $this->formatCleanNumber($sksFloat),
                    ];
                }

                $signatory = $this->resolveProgramHeadSignatory($student->studyProgram, $kop);

                $studentsPayload[] = [
                    'name' => (string) ($student->full_name ?: '-'),
                    'nim' => (string) ($student->nim ?: '-'),
                    'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                    'semester' => $semester,
                    'photo_data_uri' => $photoUri,
                    'courses' => $courses,
                    'total_sks' => $this->formatCleanNumber($totalSks),
                    'city' => $signatory['city'],
                    'print_date_label' => $signatory['print_date_label'],
                    'city_date_label' => $signatory['city_date_label'],
                    'head_title' => $signatory['head_title'],
                    'head_name' => $signatory['head_name'],
                    'head_id_label' => $signatory['head_id_label'],
                    'head_id_number' => $signatory['head_id_number'],
                    'signature_data_uri' => $signatory['signature_data_uri'],
                ];
            }
        }

        return [
            'title' => __('academic_reports.exam_card.toolbar_title'),
            'heading' => __('academic_reports.exam_card.card_heading', [
                'full' => mb_strtoupper($examTypeFull),
                'code' => $examTypeCode,
            ]),
            'short_heading' => __('academic_reports.exam_card.short_heading', ['code' => $examTypeCode]),
            'exam_type_code' => $examTypeCode,
            'period_label' => $periodLabel,
            'period_upper' => mb_strtoupper($periodLabel),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'students' => $studentsPayload,
            'notes' => [
                __('academic_reports.exam_card.notes.1'),
                __('academic_reports.exam_card.notes.2'),
                __('academic_reports.exam_card.notes.3'),
                __('academic_reports.exam_card.notes.4'),
                __('academic_reports.exam_card.notes.5'),
            ],
            'back_url' => ExamCardReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'kartu-ujian-'.strtolower($examTypeCode),
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Kurikulum Prodi (rep-kurikulumprodi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudyProgramCurriculumReportData(array $filters): array
    {
        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];
        $programId = $programIds[0] ?? $this->resolveDefaultStudyProgramId();

        $curriculumYear = filled($filters['curriculum_year'] ?? null) ? trim((string) $filters['curriculum_year']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $kop = $this->buildInstitutionKop();

        $program = $programId !== null ? StudyProgram::query()->withoutUnitScope()->find($programId) : null;
        $studyProgramName = $program instanceof StudyProgram
            ? (string) ($program->formatted_name ?: $program->name)
            : '-';

        $rows = [];
        $totalSks = 0.0;
        $resolvedYear = $curriculumYear ?: '-';

        if (
            $programId !== null
            && Schema::hasTable('study_program_curricula')
            && Schema::hasTable('study_program_curriculum_courses')
        ) {
            $currQuery = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $programId);

            if ($curriculumYear !== null) {
                $currQuery->where('curriculum_year', $curriculumYear);
            }

            $curriculum = $currQuery->orderByDesc('curriculum_year')->first();

            if ($curriculum instanceof StudyProgramCurriculum) {
                $resolvedYear = (string) $curriculum->curriculum_year;
                $items = StudyProgramCurriculumCourse::query()
                    ->with(['course', 'concentration', 'concentrations'])
                    ->where('study_program_curriculum_id', $curriculum->getKey())
                    ->where('is_active', true)
                    ->orderBy('semester')
                    ->orderBy('id')
                    ->get();

                $no = 1;
                foreach ($items as $item) {
                    $course = $item->course;
                    if (! $course instanceof Course) {
                        continue;
                    }

                    $sksFloat = (float) ($course->credits ?? $course->total_credits ?? 0);
                    $totalSks += $sksFloat;

                    $rows[] = [
                        'no' => $no++,
                        'course_code' => (string) ($course->code ?: '-'),
                        'course_name' => (string) ($course->name ?: '-'),
                        'concentration_name' => (string) ($item->concentration_names_display ?: '-'),
                        'sks' => $this->formatCleanNumber($sksFloat),
                        'min_grade' => (string) ($item->min_grade ?: '-'),
                        'semester' => (string) ($item->semester ?: '-'),
                        'type_label' => $item->is_mandatory
                            ? __('academic_reports.curriculum_program.types.mandatory')
                            : __('academic_reports.curriculum_program.types.elective'),
                        'is_package_label' => $item->is_package
                            ? __('academic_reports.common.yes')
                            : __('academic_reports.common.no'),
                    ];
                }
            }
        }

        return [
            'title' => __('academic_reports.curriculum_program.toolbar_title'),
            'heading' => __('academic_reports.curriculum_program.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'study_program_name' => $studyProgramName,
            'curriculum_year' => $resolvedYear,
            'total_sks' => $this->formatCleanNumber($totalSks),
            'is_empty' => count($rows) === 0,
            'rows' => $rows,
            'back_url' => StudyProgramCurriculumReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'kurikulum-prodi',
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Silabus Mata Kuliah (rep-silabus, RPS Format).
     * Generates 1 formal RPS page per matching course when course_id is omitted.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildCourseSyllabusReportData(array $filters): array
    {
        $curriculumYear = filled($filters['curriculum_year'] ?? null)
            ? trim((string) $filters['curriculum_year'])
            : $this->resolveDefaultCurriculumYear();
        $studyProgramId = is_numeric($filters['study_program_id'] ?? null) ? (int) $filters['study_program_id'] : null;
        $courseId = is_numeric($filters['course_id'] ?? null) ? (int) $filters['course_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $coursesPayload = [];

        if (Schema::hasTable('academic_courses')) {
            $relations = ['studyProgram.faculty', 'courseGroup', 'coordinator'];
            if (Schema::hasTable('course_rps')) {
                $relations[] = 'rps';
            }
            if (Schema::hasTable('course_cpl_mappings') && Schema::hasTable('study_program_cpls')) {
                $relations[] = 'cpls';
            }
            if (Schema::hasTable('course_cpmks')) {
                $relations[] = 'cpmks';
            }
            if (Schema::hasTable('course_learning_plans')) {
                $relations[] = 'learningPlans.cpmks';
                $relations[] = 'learningPlans.meetingType';
            }
            if (Schema::hasTable('course_evaluation_components')) {
                $relations[] = 'allEvaluationComponents.gradeElement';
            }
            if (Schema::hasTable('course_evaluation_reports')) {
                $relations[] = 'evaluationReports';
            }
            if (Schema::hasTable('course_lecturers')) {
                $relations[] = 'courseLecturers.employee';
            }

            $query = Course::query()->withoutUnitScope()->with($relations);

            if ($courseId !== null) {
                $query->whereKey($courseId);
            } else {
                if (filled($curriculumYear) && Schema::hasColumn('academic_courses', 'curriculum_year')) {
                    $query->where('curriculum_year', (string) $curriculumYear);
                }
                if ($studyProgramId !== null) {
                    $query->where('study_program_id', $studyProgramId);
                }
            }

            $courses = $query->orderBy('study_program_id')->orderBy('code')->get();

            // Preload curriculum semester & prerequisites lookup from study_program_curriculum_courses
            $courseIds = $courses->pluck('id')->all();
            $curriculumMetaByCourse = [];
            if (
                $courseIds !== []
                && Schema::hasTable('study_program_curriculum_courses')
                && Schema::hasTable('study_program_curricula')
            ) {
                $hasPrereqTable = Schema::hasTable('study_program_curriculum_course_prerequisites');
                $currItems = StudyProgramCurriculumCourse::query()
                    ->with($hasPrereqTable ? ['prerequisites'] : [])
                    ->whereIn('course_id', $courseIds)
                    ->where('is_active', true)
                    ->get();

                foreach ($currItems as $ci) {
                    $cid = (int) $ci->course_id;
                    $prereqLabels = $hasPrereqTable
                        ? $ci->prerequisites->map(static fn (Course $p): string => sprintf('%s - %s', (string) $p->code, (string) $p->name))->values()->all()
                        : [];
                    $curriculumMetaByCourse[$cid] = [
                        'semester' => (string) ($ci->semester ?: ''),
                        'prerequisites' => $prereqLabels,
                    ];
                }
            }

            $cleanText = static function (?string $raw): string {
                if ($raw === null) {
                    return '-';
                }
                $stripped = trim(html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                return $stripped !== '' ? $stripped : '-';
            };

            foreach ($courses as $course) {
                $program = $course->studyProgram;
                $facultyName = (string) ($program?->faculty?->name ?: '-');
                $degreeLevel = trim((string) ($program?->degree_level ?: ''));
                $prodiName = trim((string) ($program?->name ?: '-'));
                $levelProgramUpper = mb_strtoupper($degreeLevel !== '' ? sprintf('%s - %s', $degreeLevel, $prodiName) : $prodiName);

                $rps = $course->relationLoaded('rps') ? $course->rps : null;
                $compiledDateLabel = $rps?->compiled_date !== null
                    ? $rps->compiled_date->format('d-m-Y')
                    : '-';

                $coordinator = $course->coordinator;
                $coordinatorName = $coordinator instanceof Employee
                    ? (string) $coordinator->full_name_with_titles
                    : '-';
                $coordinatorSigUri = ($coordinator instanceof Employee && filled($coordinator->signature_path))
                    ? $this->encodePublicImageDataUri((string) $coordinator->signature_path)
                    : null;

                $headSignatory = $this->resolveProgramHeadSignatory($program, $kop);

                $cpls = $course->relationLoaded('cpls')
                    ? $course->cpls->map(static fn ($cpl): array => [
                        'code' => (string) ($cpl->code ?: '-'),
                        'description' => $cleanText((string) ($cpl->description_id ?? '')),
                    ])->values()->all()
                    : [];

                $cpmks = $course->relationLoaded('cpmks')
                    ? $course->cpmks->map(static fn ($cpmk): array => [
                        'code' => (string) ($cpmk->code ?: '-'),
                        'description' => $cleanText((string) ($cpmk->description_id ?? '')),
                    ])->values()->all()
                    : [];

                $lecturersList = [];
                if ($course->relationLoaded('courseLecturers')) {
                    foreach ($course->courseLecturers as $cl) {
                        $emp = $cl->employee;
                        if (! $emp instanceof Employee) {
                            continue;
                        }
                        $idNum = trim((string) ($emp->nidn ?: $emp->nip ?: ''));
                        $lecturersList[] = $idNum !== ''
                            ? sprintf('%s - %s', $idNum, (string) $emp->full_name_with_titles)
                            : (string) $emp->full_name_with_titles;
                    }
                }
                if ($lecturersList === [] && $coordinator instanceof Employee) {
                    $idNum = trim((string) ($coordinator->nidn ?: $coordinator->nip ?: ''));
                    $lecturersList[] = $idNum !== ''
                        ? sprintf('%s - %s', $idNum, (string) $coordinator->full_name_with_titles)
                        : (string) $coordinator->full_name_with_titles;
                }

                $currMeta = $curriculumMetaByCourse[(int) $course->getKey()] ?? ['semester' => '', 'prerequisites' => []];
                $semester = $currMeta['semester'] !== ''
                    ? $currMeta['semester']
                    : (filled($course->default_semester) ? (string) $course->default_semester : '-');

                $weeklyPlans = [];
                if ($course->relationLoaded('learningPlans')) {
                    foreach ($course->learningPlans as $plan) {
                        /** @var CourseLearningPlan $plan */
                        $cpmkCodes = $plan->cpmks->map(static fn ($c): string => (string) $c->code)->filter()->values()->all();
                        $weeklyPlans[] = [
                            'week' => (string) $plan->session_number,
                            'cpmk' => $cpmkCodes !== [] ? implode(', ', $cpmkCodes) : '-',
                            'indicator' => $cleanText($plan->assessment_indicator),
                            'criteria' => $cleanText($plan->assessment_criteria),
                            'offline_method' => $cleanText($plan->offline_method),
                            'online_method' => $cleanText($plan->online_method),
                            'material' => $cleanText($plan->material_id),
                            'weight' => $plan->assessment_weight !== null ? $this->formatCleanNumber((float) $plan->assessment_weight).'%' : '-',
                        ];
                    }
                }

                $evaluations = [];
                if ($course->relationLoaded('allEvaluationComponents') && $course->allEvaluationComponents->isNotEmpty()) {
                    foreach ($course->allEvaluationComponents as $comp) {
                        /** @var CourseEvaluationComponent $comp */
                        $evaluations[] = [
                            'component' => (string) $comp->display_name,
                            'method' => filled($comp->evaluation_type_code) ? (string) $comp->evaluation_type_code : '-',
                            'weight' => $this->formatCleanNumber((float) $comp->weight).'%',
                        ];
                    }
                } elseif ($course->relationLoaded('evaluationReports') && $course->evaluationReports->isNotEmpty()) {
                    foreach ($course->evaluationReports as $rep) {
                        /** @var CourseEvaluationReport $rep */
                        $evaluations[] = [
                            'component' => (string) $rep->evaluation_type_code,
                            'method' => $cleanText($rep->description_id),
                            'weight' => $this->formatCleanNumber((float) $rep->weight).'%',
                        ];
                    }
                }

                $courseFamily = trim((string) ($course->course_cluster ?: $course->courseGroup?->name ?: ''));
                $sksFormatted = $this->formatCleanNumber((float) ($course->credits ?? $course->total_credits ?? 0));

                $coursesPayload[] = [
                    'faculty_upper' => mb_strtoupper($facultyName),
                    'institution_upper' => mb_strtoupper((string) ($kop['institution_name'] ?: '-')),
                    'level_program_upper' => $levelProgramUpper,
                    'logo_data_uri' => $kop['logo_src'],
                    'course_name' => (string) ($course->name ?: '-'),
                    'course_code' => (string) ($course->code ?: '-'),
                    'course_family' => $courseFamily !== '' ? $courseFamily : '-',
                    'sks' => $sksFormatted,
                    'semester' => $semester,
                    'compiled_date_label' => $compiledDateLabel,
                    'coordinator_name' => $coordinatorName,
                    'coordinator_sig_uri' => $coordinatorSigUri,
                    'head_name' => $headSignatory['head_name'],
                    'head_sig_uri' => $headSignatory['signature_data_uri'],
                    'cpls' => $cpls,
                    'cpmks' => $cpmks,
                    'short_description' => $cleanText($rps?->description_id),
                    'study_material' => $cleanText($rps?->learning_materials),
                    'main_references' => $cleanText($rps?->primary_references),
                    'support_references' => $cleanText($rps?->secondary_references),
                    'software_media' => $cleanText($rps?->software_media),
                    'hardware_media' => $cleanText($rps?->hardware_media),
                    'lecturers_label' => $lecturersList !== [] ? implode('; ', $lecturersList) : '-',
                    'prerequisites_label' => $currMeta['prerequisites'] !== [] ? implode(', ', $currMeta['prerequisites']) : '-',
                    'weekly_plans' => $weeklyPlans,
                    'evaluations' => $evaluations,
                ];
            }
        }

        return [
            'title' => __('academic_reports.course_syllabus.toolbar_title'),
            'heading' => __('academic_reports.course_syllabus.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'courses' => $coursesPayload,
            'back_url' => CourseSyllabusReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'silabus-mata-kuliah-rps',
        ];
    }

    /**
     * Course type select options from ref_course_types for Daftar Matakuliah.
     *
     * @return array<int, string>
     */
    public function getCourseTypeOptions(): array
    {
        if (! Schema::hasTable('ref_course_types')) {
            return [];
        }

        return RefCourseType::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Course group select options from ref_course_groups for Daftar Matakuliah.
     *
     * @return array<int, string>
     */
    public function getCourseGroupOptions(): array
    {
        if (! Schema::hasTable('ref_course_groups')) {
            return [];
        }

        return RefCourseGroup::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Course coordinator employee options for Daftar Matakuliah.
     *
     * @return array<int, string>
     */
    public function getCourseCoordinatorOptions(): array
    {
        if (! Schema::hasTable('academic_lecturers')) {
            return [];
        }

        $query = Employee::query()->withoutUnitScope()->orderBy('full_name');
        if (Schema::hasTable('academic_courses') && Schema::hasColumn('academic_courses', 'coordinator_id')) {
            $coordIds = Course::query()->withoutUnitScope()->whereNotNull('coordinator_id')->distinct()->pluck('coordinator_id')->all();
            if ($coordIds !== []) {
                $query->whereIn('id', $coordIds);
            }
        }

        return $query
            ->limit(250)
            ->get()
            ->mapWithKeys(static fn (Employee $emp): array => [
                (int) $emp->getKey() => (string) ($emp->full_name_with_titles ?: $emp->full_name),
            ])
            ->all();
    }

    /**
     * Questionnaire status options for Rekap Edom Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function edomStatusOptions(): array
    {
        return [
            'all' => __('academic_reports.edom_recap.statuses.all'),
            'filled' => __('academic_reports.edom_recap.statuses.filled'),
            'unfilled' => __('academic_reports.edom_recap.statuses.unfilled'),
            'valid' => __('academic_reports.edom_recap.statuses.valid'),
            'invalid' => __('academic_reports.edom_recap.statuses.invalid'),
        ];
    }

    /**
     * Build payload for Detail of MK Mengulang: Mahasiswa Mengulang Mata Kuliah (rep-mhsmkmengulang).
     * Reuses collectRepeatingCourseEnrollments() so student counts match rep-mkmengulang identically.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildRepeatingCourseStudentsReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null));
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $courseId = is_numeric($filters['course_id'] ?? null) ? (int) $filters['course_id'] : null;
        $courseCodeParam = filled($filters['course_code'] ?? null) ? trim((string) $filters['course_code']) : null;
        $curriculumYearParam = filled($filters['curriculum_year'] ?? null) ? trim((string) $filters['curriculum_year']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);

        $course = null;
        if (Schema::hasTable('academic_courses')) {
            if ($courseId !== null) {
                $course = Course::query()->withoutUnitScope()->find($courseId);
            } elseif ($courseCodeParam !== null) {
                $course = Course::query()->withoutUnitScope()->where('code', $courseCodeParam)->first();
            }
        }

        $matches = $this->collectRepeatingCourseEnrollments(
            $periodId,
            $programIds,
            $courseId,
            $courseCodeParam,
            $curriculumYearParam,
        );

        $uniqueByStudent = [];
        foreach ($matches as $match) {
            $key = $match['student_key'];
            if (! isset($uniqueByStudent[$key])) {
                $uniqueByStudent[$key] = [
                    'nim' => $match['nim'],
                    'student_label' => sprintf('%s - %s', $match['nim'], $match['name']),
                    'repeating_period_label' => $match['repeating_period_label'],
                ];
            }
        }

        $sorted = array_values($uniqueByStudent);
        usort($sorted, static fn (array $a, array $b): int => strcmp($a['nim'], $b['nim']));

        $rows = [];
        foreach ($sorted as $idx => $item) {
            $rows[] = [
                'no' => $idx + 1,
                'student_label' => $item['student_label'],
                'repeating_period_label' => $item['repeating_period_label'],
            ];
        }

        $courseCode = (string) ($course?->code ?: ($matches[0]['course_code'] ?? $courseCodeParam ?: '-'));
        $courseName = (string) ($course?->name ?: ($matches[0]['course_name'] ?? '-'));
        $curriculumYear = (string) ($curriculumYearParam ?: ($course?->curriculum_year ?: ($matches[0]['curriculum_year'] ?? '-')));

        return [
            'title' => __('academic_reports.repeating_course_students.toolbar_title'),
            'heading' => __('academic_reports.repeating_course_students.report_title'),
            'course_code' => $courseCode,
            'course_name' => $courseName,
            'curriculum_year' => $curriculumYear,
            'course_subtitle' => mb_strtoupper(sprintf('%s - %s (TAHUN KURIKULUM %s)', $courseCode, $courseName, $curriculumYear)),
            'period_label' => $periodLabel,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'rows' => $rows,
            'back_url' => RepeatingCoursesReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'mahasiswa-mengulang-mk-'.strtolower($courseCode),
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Distribusi KRS Mahasiswa (rep-distribusikrsmhs).
     * Dynamically resolves study system columns from ref_learning_systems and DB values.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildKrsDistributionReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : (filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);

        // Dynamically build study system column list with canonical ordering first
        $rawSystems = [];
        if (Schema::hasTable('ref_learning_systems')) {
            foreach (RefLearningSystem::query()->orderBy('id')->pluck('name') as $sysName) {
                $trimmed = trim((string) $sysName);
                if ($trimmed !== '') {
                    $rawSystems[$trimmed] = $trimmed;
                }
            }
        }
        if ($rawSystems === []) {
            $rawSystems['Reguler'] = 'Reguler';
        }

        $canonicalOrder = ['Reguler', 'Pondok Pesantren', 'Kelas Kerjasama', 'Kelas Paralel', 'RPL'];
        $studySystemColumns = [];
        foreach ($canonicalOrder as $canon) {
            foreach ($rawSystems as $key => $val) {
                if (strcasecmp($val, $canon) === 0) {
                    $studySystemColumns[] = $val;
                    unset($rawSystems[$key]);
                }
            }
        }
        asort($rawSystems, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($rawSystems as $val) {
            $studySystemColumns[] = $val;
        }
        $defaultSystemName = $studySystemColumns[0] ?? 'Reguler';

        $sections = [];

        if (
            Schema::hasTable('lecture_classes')
            && Schema::hasTable('lecture_class_enrollments')
            && Schema::hasTable('academic_students')
        ) {
            $enrollmentQuery = LectureClassEnrollment::query()
                ->with([
                    'student.studyProgram',
                    'student.lectureSystem',
                    'lectureClass.course',
                    'lectureClass.lectureSystem',
                ])
                ->whereNotNull('student_id')
                ->whereHas('lectureClass', static function (Builder $q) use ($periodId): void {
                    if ($periodId !== null) {
                        $q->where('ref_academic_period_id', $periodId);
                    }
                });

            if ($programIds !== []) {
                $enrollmentQuery->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));
            }

            if ($entryYear !== null) {
                $enrollmentQuery->whereHas('student', function (Builder $q) use ($entryYear): void {
                    $q->withoutUnitScope();
                    $this->applyCohortYearFilter($q, $entryYear);
                });
            }

            $enrollments = $enrollmentQuery->get();

            // Group enrollments by student's study_program_id -> student_id
            $byProdi = [];
            foreach ($enrollments as $enrollment) {
                $student = $enrollment->student;
                $class = $enrollment->lectureClass;
                if (! $student instanceof Student || ! $class instanceof LectureClass) {
                    continue;
                }

                $prodiId = (int) $student->study_program_id;
                $sid = (int) $student->getKey();

                if (! isset($byProdi[$prodiId])) {
                    $byProdi[$prodiId] = [
                        'study_program_name' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                        'students' => [],
                    ];
                }

                if (! isset($byProdi[$prodiId]['students'][$sid])) {
                    $initCounts = array_fill(0, count($studySystemColumns), 0.0);
                    $byProdi[$prodiId]['students'][$sid] = [
                        'nim' => (string) ($student->nim ?: '-'),
                        'name' => (string) ($student->full_name ?: '-'),
                        'entry_year' => filled($student->cohort_year) ? (string) $student->cohort_year : '-',
                        'counts' => $initCounts,
                        'total' => 0.0,
                    ];
                }

                $sks = (float) ($class->effective_credits ?? $class->course?->total_credits ?? 0);
                $sysName = trim((string) ($class->lectureSystem?->name ?: $student->lectureSystem?->name ?: $defaultSystemName));
                $colIdx = array_search($sysName, $studySystemColumns, true);
                if ($colIdx === false) {
                    $colIdx = 0;
                }

                $byProdi[$prodiId]['students'][$sid]['counts'][$colIdx] += $sks;
                $byProdi[$prodiId]['students'][$sid]['total'] += $sks;
            }

            ksort($byProdi);

            foreach ($byProdi as $prodiData) {
                $studentRows = array_values($prodiData['students']);
                usort($studentRows, static fn (array $a, array $b): int => strcmp($a['nim'], $b['nim']));

                $formattedRows = [];
                foreach ($studentRows as $idx => $sRow) {
                    $formattedCounts = array_map(
                        fn (float $val): string => $this->formatCleanNumber($val),
                        $sRow['counts'],
                    );

                    $formattedRows[] = [
                        'no' => $idx + 1,
                        'nim' => $sRow['nim'],
                        'name' => $sRow['name'],
                        'entry_year' => $sRow['entry_year'],
                        'system_counts' => $formattedCounts,
                        'total_sks' => $this->formatCleanNumber($sRow['total']),
                    ];
                }

                $sections[] = [
                    'study_program_name' => $prodiData['study_program_name'],
                    'entry_year_label' => $entryYear !== null ? $entryYear : __('academic_reports.krs_distribution.all_cohorts'),
                    'rows' => $formattedRows,
                ];
            }
        }

        if ($sections === []) {
            $sections[] = [
                'study_program_name' => filled($prodiInput) ? $this->resolveUnitDisplayLabel($prodiInput) : __('academic_reports.krs_distribution.all_programs'),
                'entry_year_label' => $entryYear !== null ? $entryYear : __('academic_reports.krs_distribution.all_cohorts'),
                'rows' => [],
            ];
        }

        $orientation = count($studySystemColumns) > 6 ? 'landscape' : 'portrait';

        return [
            'title' => __('academic_reports.krs_distribution.toolbar_title'),
            'heading' => __('academic_reports.krs_distribution.report_title'),
            'period_label' => $periodLabel,
            'orientation' => $orientation,
            'study_system_columns' => $studySystemColumns,
            'col_count' => 5 + count($studySystemColumns),
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'sections' => $sections,
            'back_url' => KrsDistributionReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'distribusi-krs-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Daftar Matakuliah (rep-matakuliah, 15 columns).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildCourseListReportData(array $filters): array
    {
        $curriculumYear = filled($filters['curriculum_year'] ?? null)
            ? trim((string) $filters['curriculum_year'])
            : $this->resolveDefaultCurriculumYear();
        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : $this->resolveDefaultUnitKey());
        $courseTypeId = is_numeric($filters['course_type'] ?? null)
            ? (int) $filters['course_type']
            : (is_numeric($filters['course_type_id'] ?? null) ? (int) $filters['course_type_id'] : null);
        $courseGroupId = is_numeric($filters['course_group'] ?? null)
            ? (int) $filters['course_group']
            : (is_numeric($filters['course_group_id'] ?? null) ? (int) $filters['course_group_id'] : null);
        $coordinatorId = is_numeric($filters['coordinator_id'] ?? null) ? (int) $filters['coordinator_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $rows = [];
        $excelRows = [];

        if (Schema::hasTable('academic_courses')) {
            $query = Course::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'courseType', 'courseGroup', 'coordinator']);

            if (filled($curriculumYear) && Schema::hasColumn('academic_courses', 'curriculum_year')) {
                $query->where('curriculum_year', (string) $curriculumYear);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($courseTypeId !== null && Schema::hasColumn('academic_courses', 'course_type_id')) {
                $query->where('course_type_id', $courseTypeId);
            }

            if ($courseGroupId !== null && Schema::hasColumn('academic_courses', 'course_group_id')) {
                $query->where('course_group_id', $courseGroupId);
            }

            if ($coordinatorId !== null && Schema::hasColumn('academic_courses', 'coordinator_id')) {
                $query->where('coordinator_id', $coordinatorId);
            }

            $hasFaceToFace = Schema::hasColumn('academic_courses', 'sks_face_to_face');
            $hasPracticum = Schema::hasColumn('academic_courses', 'sks_practicum');
            $hasFieldPractice = Schema::hasColumn('academic_courses', 'sks_field_practice');
            $hasSimulation = Schema::hasColumn('academic_courses', 'sks_simulation');
            $hasMku = Schema::hasColumn('academic_courses', 'is_mku');
            $hasSap = Schema::hasColumn('academic_courses', 'has_sap');
            $hasSyllabus = Schema::hasColumn('academic_courses', 'has_syllabus');
            $hasMaterial = Schema::hasColumn('academic_courses', 'has_teaching_material');
            $hasTextbook = Schema::hasColumn('academic_courses', 'has_textbook');
            $hasDiktat = Schema::hasColumn('academic_courses', 'has_diktat');

            $courses = $query->orderBy('study_program_id')->orderBy('code')->orderBy('id')->get();
            $yesLabel = __('academic_reports.common.yes');

            foreach ($courses as $idx => $course) {
                $totalSks = $this->formatCleanNumber((float) ($course->credits ?? $course->total_credits ?? 0));
                $sksLecture = $this->formatCleanNumber((float) ($hasFaceToFace ? ($course->sks_face_to_face ?? $course->theory_credits ?? 0) : ($course->theory_credits ?? 0)));
                $sksPracticum = $this->formatCleanNumber((float) ($hasPracticum ? ($course->sks_practicum ?? $course->practice_credits ?? 0) : ($course->practice_credits ?? 0)));
                $sksField = $this->formatCleanNumber((float) ($hasFieldPractice ? ($course->sks_field_practice ?? 0) : 0));
                $sksSimulation = $this->formatCleanNumber((float) ($hasSimulation ? ($course->sks_simulation ?? 0) : 0));

                $isMkuLabel = ($hasMku && (bool) $course->is_mku) ? $yesLabel : '-';
                $hasSapLabel = ($hasSap && (bool) $course->has_sap) ? $yesLabel : '-';
                $hasSyllabusLabel = ($hasSyllabus && (bool) $course->has_syllabus) ? $yesLabel : '-';
                $hasMaterialLabel = ($hasMaterial && (bool) $course->has_teaching_material) ? $yesLabel : '-';
                $diktatFlag = ($hasTextbook && (bool) $course->has_textbook) || ($hasDiktat && (bool) $course->getAttribute('has_diktat'));
                $hasDiktatLabel = $diktatFlag ? $yesLabel : '-';

                $unitName = (string) ($course->studyProgram?->formatted_name ?: $course->studyProgram?->name ?: '-');
                $coordName = (string) ($course->coordinator?->full_name_with_titles ?: '-');

                $rows[] = [
                    'no' => $idx + 1,
                    'code' => (string) ($course->code ?: '-'),
                    'name' => (string) ($course->name ?: '-'),
                    'total_sks' => $totalSks,
                    'sks_lecture' => $sksLecture,
                    'sks_practicum' => $sksPracticum,
                    'sks_field_practice' => $sksField,
                    'sks_simulation' => $sksSimulation,
                    'unit_name' => $unitName,
                    'coordinator_name' => $coordName,
                    'is_mku_label' => $isMkuLabel,
                    'has_sap_label' => $hasSapLabel,
                    'has_syllabus_label' => $hasSyllabusLabel,
                    'has_material_label' => $hasMaterialLabel,
                    'has_diktat_label' => $hasDiktatLabel,
                ];

                $excelRows[] = [
                    $idx + 1,
                    (string) ($course->code ?: '-'),
                    (string) ($course->name ?: '-'),
                    $totalSks,
                    $sksLecture,
                    $sksPracticum,
                    $sksField,
                    $sksSimulation,
                    $unitName,
                    $coordName,
                    $isMkuLabel,
                    $hasSapLabel,
                    $hasSyllabusLabel,
                    $hasMaterialLabel,
                    $hasDiktatLabel,
                ];
            }
        }

        $courseTypeLabel = $courseTypeId !== null
            ? (string) (RefCourseType::query()->whereKey($courseTypeId)->value('name') ?: '-')
            : __('academic_reports.course_list.all_types_label');

        $courseGroupLabel = $courseGroupId !== null
            ? (string) (RefCourseGroup::query()->whereKey($courseGroupId)->value('name') ?: '-')
            : __('academic_reports.course_list.all_groups_label');

        return [
            'title' => __('academic_reports.course_list.toolbar_title'),
            'heading' => __('academic_reports.course_list.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'curriculum_year' => (string) ($curriculumYear ?: '-'),
                'unit_label' => $this->resolveUnitDisplayLabel($unitKey),
                'course_type_label' => $courseTypeLabel,
                'course_group_label' => $courseGroupLabel,
            ],
            'is_empty' => count($rows) === 0,
            'rows' => $rows,
            'excel_headers' => [
                'No.', 'Kode', 'Nama Matakuliah', 'Jumlah SKS', 'SKS Tatap Muka',
                'SKS Praktikum', 'SKS Praktek Lapangan', 'SKS Simulasi',
                'Unit/Prodi Pengampu', 'Koordinator Matakuliah',
                'MKU', 'SAP', 'Silabus', 'Bahan Ajar', 'Diktat',
            ],
            'excel_rows' => $excelRows,
            'back_url' => CourseReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'daftar-matakuliah-'.($curriculumYear ?: 'all'),
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Mahasiswa Tercekal Ujian (rep-cekalujian).
     * Reuses attendance threshold & finance debt logic from buildExamMinutesReportData().
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildExamBlockedStudentsReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : $this->resolveDefaultUnitKey());

        $curriculumYear = filled($filters['curriculum_year'] ?? null) ? trim((string) $filters['curriculum_year']) : null;
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $classesPayload = [];

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_enrollments')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'course', 'sessions', 'enrollments.student.studyProgram']);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if (filled($unitKey)) {
                $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($curriculumYear !== null) {
                $query->where('curriculum_year', $curriculumYear);
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

            $allStudentIds = $classes
                ->flatMap(static fn (LectureClass $c) => $c->enrollments->pluck('student_id'))
                ->filter()
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $utsFinanceDebtMap = $this->resolveStudentsWithFinanceDebt($allStudentIds, $periodId, 'UTS');
            $uasFinanceDebtMap = $this->resolveStudentsWithFinanceDebt($allStudentIds, $periodId, 'UAS');

            $hasAttendanceTable = Schema::hasTable('lecture_class_session_student_attendances');
            $hasValidCol = $hasAttendanceTable && Schema::hasColumn('lecture_class_session_student_attendances', 'is_valid');
            $allSessionIds = $classes->flatMap(static fn (LectureClass $c) => $c->sessions->pluck('id'))->unique()->values()->all();
            $attendancesBySession = collect();

            if ($hasAttendanceTable && $allSessionIds !== []) {
                $attendancesBySession = LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $allSessionIds)
                    ->get()
                    ->groupBy('lecture_class_session_id');
            }

            $lowAttendanceReason = __('academic_reports.exam_blocked.reasons.low_attendance');
            $financeReason = __('academic_reports.exam_blocked.reasons.finance_debt');

            foreach ($classes as $class) {
                $sessionCount = $class->sessions->count();
                $utsMinPct = $this->resolveMinAttendanceThreshold($periodId, (int) $class->study_program_id, 'UTS');
                $uasMinPct = $this->resolveMinAttendanceThreshold($periodId, (int) $class->study_program_id, 'UAS');

                $presentByKey = [];
                foreach ($class->sessions as $session) {
                    foreach ($attendancesBySession->get($session->getKey(), collect()) as $att) {
                        if ($hasValidCol && $att->is_valid === false) {
                            continue;
                        }
                        $statusStr = strtolower(trim($this->stringifyEnumOrScalar($att->status, '')));
                        if (! in_array($statusStr, ['present', 'h', 'hadir'], true)) {
                            continue;
                        }
                        if ($att->student_id !== null) {
                            $k = 'id:'.(int) $att->student_id;
                            $presentByKey[$k] = ($presentByKey[$k] ?? 0) + 1;
                        }
                        if (filled($att->student_nim)) {
                            $kn = 'nim:'.trim((string) $att->student_nim);
                            $presentByKey[$kn] = ($presentByKey[$kn] ?? 0) + 1;
                        }
                    }
                }

                $enrollments = $class->enrollments
                    ->sortBy(static fn (LectureClassEnrollment $e): string => (string) ($e->student?->nim ?: $e->student_nim ?: ''))
                    ->values();

                $blockedRows = [];
                $rowNo = 1;

                foreach ($enrollments as $enrollment) {
                    $student = $enrollment->student;
                    $sid = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
                    $nim = (string) ($student?->nim ?: $enrollment->student_nim ?: '-');

                    $present = 0;
                    if ($sid !== null && isset($presentByKey['id:'.$sid])) {
                        $present = $presentByKey['id:'.$sid];
                    } elseif (isset($presentByKey['nim:'.trim($nim)])) {
                        $present = $presentByKey['nim:'.trim($nim)];
                    }

                    $pct = $sessionCount > 0 ? round(($present / $sessionCount) * 100, 2) : 100.0;

                    $utsReasons = [];
                    if ($sessionCount > 0 && $pct < $utsMinPct) {
                        $utsReasons[] = $lowAttendanceReason;
                    }
                    if ($sid !== null && isset($utsFinanceDebtMap[$sid])) {
                        $utsReasons[] = $financeReason;
                    }

                    $uasReasons = [];
                    if ($sessionCount > 0 && $pct < $uasMinPct) {
                        $uasReasons[] = $lowAttendanceReason;
                    }
                    if ($sid !== null && isset($uasFinanceDebtMap[$sid])) {
                        $uasReasons[] = $financeReason;
                    }

                    if ($utsReasons === [] && $uasReasons === []) {
                        continue;
                    }

                    $entryYear = filled($student?->cohort_year)
                        ? (string) $student->cohort_year
                        : (filled($enrollment->entry_year) ? (string) $enrollment->entry_year : '-');

                    $blockedRows[] = [
                        'no' => $rowNo++,
                        'nim' => $nim,
                        'name' => (string) ($student?->full_name ?: $enrollment->student_name ?: '-'),
                        'study_program_name' => (string) ($student?->studyProgram?->formatted_name ?: $class->studyProgram?->formatted_name ?: '-'),
                        'entry_year' => $entryYear,
                        'uts_reason' => $utsReasons !== [] ? implode(', ', $utsReasons) : '-',
                        'uas_reason' => $uasReasons !== [] ? implode(', ', $uasReasons) : '-',
                    ];
                }

                if ($blockedRows === []) {
                    continue;
                }

                $classesPayload[] = [
                    'study_program_name' => (string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-'),
                    'course_label' => sprintf('%s - %s', (string) ($class->course?->code ?: '-'), (string) ($class->course?->name ?: '-')),
                    'curriculum_year' => (string) ($class->curriculum_year ?: $class->course?->curriculum_year ?: '-'),
                    'class_name' => (string) $class->name,
                    'rows' => $blockedRows,
                ];
            }
        }

        return [
            'title' => __('academic_reports.exam_blocked.toolbar_title'),
            'heading' => __('academic_reports.exam_blocked.report_title'),
            'period_label' => $periodLabel,
            'unit_label' => $unitLabel,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'back_url' => ExamBlockedStudentsReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'mahasiswa-tercekal-ujian',
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Rekap Edom Mahasiswa (rep-rekapedommhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildEdomRecapReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $statusFilter = strtolower(trim((string) ($filters['questionnaire_status'] ?? 'all')));
        if (! in_array($statusFilter, ['all', 'filled', 'unfilled', 'valid', 'invalid'], true)) {
            $statusFilter = 'all';
        }
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $unitLabel = filled($prodiInput) ? $this->resolveUnitDisplayLabel($prodiInput) : __('academic_reports.common.all_label');
        $statusOptions = self::edomStatusOptions();
        $statusLabel = $statusOptions[$statusFilter] ?? $statusOptions['all'];

        $rawRows = [];

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_enrollments')) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'course', 'lecturers', 'enrollments.student.studyProgram']);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $classQuery->whereIn('study_program_id', $programIds);
            }

            if ($lectureClassId !== null) {
                $classQuery->whereKey($lectureClassId);
            }

            if ($lecturerId !== null) {
                $classQuery->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $classQuery->get();
            $classIds = $classes->pluck('id')->all();

            $hasResponsesTable = Schema::hasTable('lecture_class_questionnaire_answers');
            $hasValidCol = $hasResponsesTable && Schema::hasColumn('lecture_class_questionnaire_answers', 'is_valid');

            // Group answers by [lecture_class_id][enrollment_id][employee_id] => ['valid' => bool]
            $answersIndex = [];
            if ($hasResponsesTable && $classIds !== []) {
                $respQuery = LectureClassQuestionnaireAnswer::query()->whereIn('lecture_class_id', $classIds);
                if ($lecturerId !== null) {
                    $respQuery->where('employee_id', $lecturerId);
                }
                foreach ($respQuery->get() as $ans) {
                    $cid = (int) $ans->lecture_class_id;
                    $eid = (int) $ans->lecture_class_enrollment_id;
                    $empId = (int) $ans->employee_id;
                    $isValid = $hasValidCol ? (bool) $ans->getAttribute('is_valid') : true;

                    if (! isset($answersIndex[$cid][$eid][$empId])) {
                        $answersIndex[$cid][$eid][$empId] = $isValid;
                    } else {
                        $answersIndex[$cid][$eid][$empId] = $answersIndex[$cid][$eid][$empId] && $isValid;
                    }
                }
            }

            foreach ($classes as $class) {
                $cid = (int) $class->getKey();
                $lecturerCount = $lecturerId !== null ? 1 : max(0, $class->lecturers->count());
                $classLabel = sprintf('%s - %s', (string) $class->name, (string) ($class->course?->name ?: '-'));

                foreach ($class->enrollments as $enrollment) {
                    if ($studentId !== null && (int) $enrollment->student_id !== $studentId) {
                        continue;
                    }

                    $eid = (int) $enrollment->getKey();
                    $lecturerResponses = $answersIndex[$cid][$eid] ?? [];
                    $filledCount = count($lecturerResponses);
                    $validCount = 0;
                    $invalidCount = 0;

                    foreach ($lecturerResponses as $isValid) {
                        if ($isValid) {
                            $validCount++;
                        } else {
                            $invalidCount++;
                        }
                    }

                    $matchesStatus = match ($statusFilter) {
                        'filled' => $filledCount > 0,
                        'unfilled' => $filledCount === 0,
                        'valid' => $validCount > 0,
                        'invalid' => $invalidCount > 0,
                        default => true,
                    };

                    if (! $matchesStatus) {
                        continue;
                    }

                    $student = $enrollment->student;
                    $rawRows[] = [
                        'nim' => (string) ($student?->nim ?: $enrollment->student_nim ?: '-'),
                        'name' => (string) ($student?->full_name ?: $enrollment->student_name ?: '-'),
                        'study_program_name' => (string) ($student?->studyProgram?->formatted_name ?: $class->studyProgram?->formatted_name ?: '-'),
                        'class_label' => $classLabel,
                        'lecturer_count' => $lecturerCount,
                        'filled_count' => $filledCount,
                        'valid_count' => $validCount,
                        'invalid_count' => $invalidCount,
                    ];
                }
            }
        }

        usort($rawRows, static function (array $a, array $b): int {
            $nimCmp = strcmp($a['nim'], $b['nim']);
            if ($nimCmp !== 0) {
                return $nimCmp;
            }

            return strcmp($a['class_label'], $b['class_label']);
        });

        $rows = [];
        foreach ($rawRows as $idx => $item) {
            $rows[] = array_merge(['no' => $idx + 1], $item);
        }

        return [
            'title' => __('academic_reports.edom_recap.toolbar_title'),
            'heading' => __('academic_reports.edom_recap.report_title'),
            'period_label' => $periodLabel,
            'unit_label' => $unitLabel,
            'status_label' => $statusLabel,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'rows' => $rows,
            'back_url' => EdomRecapReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rekap-edom-mahasiswa',
        ];
    }

    /**
     * Format a date as Indonesian "d M Y" (e.g., "16 Sep 2026").
     */
    public function formatIndonesianShortDate(?Carbon $date): string
    {
        if (! $date instanceof Carbon) {
            return '-';
        }

        return sprintf('%02d %s %d', $date->day, $this->formatShortMonthLabel($date->month), $date->year);
    }

    /**
     * Format a date as Indonesian "j F Y" without weekday prefix (e.g., "1 Januari 1960").
     */
    public function formatIndonesianDayMonthYear(?Carbon $date): string
    {
        if (! $date instanceof Carbon) {
            return '-';
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $monthName = $months[$date->month] ?? $date->format('F');

        return sprintf('%d %s %d', $date->day, $monthName, $date->year);
    }

    /**
     * Format a lecturer/employee display label as "{nip/nidn} - {full_name_with_titles}".
     */
    public function formatLecturerOptionLabel(Employee $employee): string
    {
        $identifier = filled($employee->nip)
            ? trim((string) $employee->nip)
            : (filled($employee->nidn) ? trim((string) $employee->nidn) : '-');

        return sprintf('%s - %s', $identifier, $employee->full_name_with_titles);
    }

    /**
     * Return searchable lecturer/employee options from academic_lecturers.
     *
     * @return array<int, string>
     */
    public function getLecturerOptions(?int $limit = null): array
    {
        if (! Schema::hasTable('academic_lecturers')) {
            return [];
        }

        $query = Employee::query()
            ->withoutUnitScope()
            ->orderBy('full_name')
            ->orderBy('id');

        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        return $query
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->formatLecturerOptionLabel($employee),
            ])
            ->all();
    }

    /**
     * Search lecturer/employee options by NIP, NIDN, or name.
     *
     * @return array<int, string>
     */
    public function searchLecturerOptions(string $search = '', int $limit = 50): array
    {
        if (! Schema::hasTable('academic_lecturers')) {
            return [];
        }

        $term = trim($search);
        $query = Employee::query()->withoutUnitScope();

        if ($term !== '') {
            $like = '%'.mb_strtolower($term).'%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->whereRaw('LOWER(full_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(nip, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(nidn, \'\')) LIKE ?', [$like]);
            });
        }

        return $query
            ->orderBy('full_name')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->formatLecturerOptionLabel($employee),
            ])
            ->all();
    }

    /**
     * Return employee type reference options (Jenis Pegawai).
     *
     * @return array<int, string>
     */
    public function getEmployeeTypeOptions(): array
    {
        if (! Schema::hasTable('ref_employee_types')) {
            return [];
        }

        return RefEmployeeType::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Return civil rank grade reference options (Golongan/Pangkat).
     *
     * @return array<int, string>
     */
    public function getRankGradeOptions(): array
    {
        if (! Schema::hasTable('ref_rank_grades')) {
            return [];
        }

        return RefRankGrade::query()
            ->orderBy('sort_order')
            ->orderBy('rank_code')
            ->get()
            ->mapWithKeys(static fn (RefRankGrade $rank): array => [
                (int) $rank->getKey() => trim(sprintf('%s - %s', (string) $rank->rank_code, (string) $rank->name), ' -'),
            ])
            ->all();
    }

    /**
     * Return education level reference options (Pendidikan Terakhir).
     *
     * @return array<int, string>
     */
    public function getLastEducationOptions(): array
    {
        if (! Schema::hasTable('ref_education_levels')) {
            return [];
        }

        return RefEducationLevel::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Return functional position reference options (Jabatan Fungsional).
     *
     * @return array<int, string>
     */
    public function getFunctionalPositionOptions(): array
    {
        if (! Schema::hasTable('ref_functional_positions')) {
            return [];
        }

        return RefFunctionalPosition::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Return structural position reference options (Jabatan Struktural).
     *
     * @return array<int, string>
     */
    public function getStructuralPositionOptions(): array
    {
        if (! Schema::hasTable('ref_structural_positions')) {
            return [];
        }

        return RefStructuralPosition::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (RefStructuralPosition $position): array => [
                (int) $position->getKey() => (string) $position->name,
            ])
            ->all();
    }

    /**
     * Return employee active status reference options (Status Aktif).
     *
     * @return array<string, string>
     */
    public function getEmployeeActiveStatusOptions(): array
    {
        if (Schema::hasTable('ref_employee_active_statuses')) {
            $rows = RefEmployeeActiveStatus::query()
                ->orderBy('code')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(string) $id => (string) $name])
                ->all();

            if ($rows !== []) {
                return $rows;
            }
        }

        return [
            'active' => __('academic_reports.lecturer_list.status_options.active'),
            'inactive' => __('academic_reports.lecturer_list.status_options.inactive'),
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Jadwal Mengajar Semester Dosen (rep-jadwalajar).
     * Renders 1 page per teaching lecturer in the period when lecturer_id is omitted.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerSemesterScheduleData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $periodLabel = $this->resolvePeriodName($periodId);
        $periodUpper = mb_strtoupper($periodLabel);

        /** @var array<int, Employee> $lecturersById */
        $lecturersById = [];
        /** @var array<int, list<array<string, mixed>>> $rawRowsByLecturer */
        $rawRowsByLecturer = [];

        if ($lecturerId !== null && Schema::hasTable('academic_lecturers')) {
            $selectedEmployee = Employee::query()->withoutUnitScope()->find($lecturerId);
            if ($selectedEmployee instanceof Employee) {
                $lecturersById[(int) $selectedEmployee->getKey()] = $selectedEmployee;
                $rawRowsByLecturer[(int) $selectedEmployee->getKey()] = [];
            }
        }

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_lecturers')) {
            $hasSessionsTable = Schema::hasTable('lecture_class_sessions');
            $hasSessionLecturersTable = Schema::hasTable('lecture_class_session_lecturers');
            $hasWeeklyTable = Schema::hasTable('lecture_class_weekly_schedules');
            $hasRoomsTable = Schema::hasTable('ref_classrooms');

            $relations = ['course', 'lecturers.employee'];
            if ($hasSessionsTable) {
                $relations[] = $hasRoomsTable ? 'sessions.room' : 'sessions';
                if ($hasSessionLecturersTable) {
                    $relations[] = 'sessions.sessionLecturers.employee';
                }
            }
            if ($hasWeeklyTable) {
                $relations[] = $hasRoomsTable ? 'weeklySchedules.room' : 'weeklySchedules';
            }

            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with($relations);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($lecturerId !== null) {
                $classQuery->where(static function (Builder $sub) use ($lecturerId, $hasSessionsTable, $hasSessionLecturersTable): void {
                    $sub->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
                    if ($hasSessionsTable && $hasSessionLecturersTable) {
                        $sub->orWhereHas(
                            'sessions.sessionLecturers',
                            static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId),
                        );
                    }
                });
            }

            $classes = $classQuery->orderBy('course_id')->orderBy('name')->get();

            foreach ($classes as $class) {
                $courseLabel = sprintf(
                    '%s - %s (%s)',
                    (string) ($class->course?->code ?: '-'),
                    (string) ($class->course?->name ?: '-'),
                    (string) $class->name,
                );

                /** @var array<int, Employee> $classLecturers */
                $classLecturers = [];
                foreach ($class->lecturers as $assignment) {
                    $emp = $assignment->employee;
                    if (! $emp instanceof Employee) {
                        continue;
                    }
                    $empId = (int) $emp->getKey();
                    if ($lecturerId !== null && $empId !== $lecturerId) {
                        continue;
                    }
                    $classLecturers[$empId] = $emp;
                    $lecturersById[$empId] = $emp;
                    $rawRowsByLecturer[$empId] ??= [];
                }

                $sessions = $hasSessionsTable ? $class->sessions : collect();
                if ($sessions->isNotEmpty()) {
                    foreach ($sessions as $session) {
                        $sessionEmps = [];
                        if ($hasSessionLecturersTable && $session->sessionLecturers->isNotEmpty()) {
                            foreach ($session->sessionLecturers as $sl) {
                                $emp = $sl->employee;
                                if (! $emp instanceof Employee) {
                                    continue;
                                }
                                $empId = (int) $emp->getKey();
                                if ($lecturerId !== null && $empId !== $lecturerId) {
                                    continue;
                                }
                                $sessionEmps[$empId] = $emp;
                                $lecturersById[$empId] = $emp;
                                $rawRowsByLecturer[$empId] ??= [];
                            }
                        } else {
                            $sessionEmps = $classLecturers;
                        }

                        $sessionDate = $session->session_date instanceof Carbon ? $session->session_date : null;
                        $startTime = filled($session->start_time) ? substr((string) $session->start_time, 0, 5) : '-';
                        $endTime = filled($session->end_time) ? substr((string) $session->end_time, 0, 5) : '-';
                        $roomName = $this->resolveSessionRoomOrOnlineLabel($session->room, $session->room_notes ?? null, $session->learning_method ?? null);

                        foreach ($sessionEmps as $empId => $emp) {
                            $rawRowsByLecturer[$empId][] = [
                                'sort_key' => sprintf(
                                    '%s_%s_%03d_%d',
                                    $sessionDate?->format('Y-m-d') ?? '9999-12-31',
                                    $startTime,
                                    (int) ($session->session_number ?? 0),
                                    (int) $session->getKey(),
                                ),
                                'date_label' => $this->formatIndonesianShortDate($sessionDate),
                                'day_name' => $sessionDate instanceof Carbon ? $this->formatIndonesianDayName($sessionDate->dayOfWeekIso) : '-',
                                'start_time' => $startTime,
                                'end_time' => $endTime,
                                'course_label' => $courseLabel,
                                'room_name' => $roomName,
                            ];
                        }
                    }
                } elseif ($hasWeeklyTable && $class->weeklySchedules->isNotEmpty() && $classLecturers !== []) {
                    $baseDate = $class->start_date instanceof Carbon
                        ? $class->start_date->copy()
                        : ($period?->lecture_start_date instanceof Carbon
                            ? $period->lecture_start_date->copy()
                            : ($period?->start_date instanceof Carbon ? $period->start_date->copy() : null));

                    foreach ($class->weeklySchedules as $schedule) {
                        $dayOfWeek = (int) ($schedule->day_of_week ?? 1);
                        $projectedDate = null;
                        if ($baseDate instanceof Carbon && $dayOfWeek >= 1 && $dayOfWeek <= 7) {
                            $projectedDate = $baseDate->copy();
                            $offset = ($dayOfWeek - $projectedDate->dayOfWeekIso + 7) % 7;
                            $projectedDate->addDays($offset);
                        }

                        $startTime = filled($schedule->start_time) ? substr((string) $schedule->start_time, 0, 5) : '-';
                        $endTime = filled($schedule->end_time) ? substr((string) $schedule->end_time, 0, 5) : '-';
                        $roomName = $this->resolveSessionRoomOrOnlineLabel($schedule->room, null, $schedule->learning_method ?? null);

                        foreach ($classLecturers as $empId => $emp) {
                            $rawRowsByLecturer[$empId][] = [
                                'sort_key' => sprintf(
                                    '%s_%d_%s_%d',
                                    $projectedDate?->format('Y-m-d') ?? '9999-12-31',
                                    $dayOfWeek,
                                    $startTime,
                                    (int) $schedule->getKey(),
                                ),
                                'date_label' => $this->formatIndonesianShortDate($projectedDate),
                                'day_name' => $this->formatIndonesianDayName($dayOfWeek),
                                'start_time' => $startTime,
                                'end_time' => $endTime,
                                'course_label' => $courseLabel,
                                'room_name' => $roomName,
                            ];
                        }
                    }
                }
            }
        }

        // Fallback to standalone lecture_sessions if no lecture_classes schedules matched for the period/lecturer
        if ($rawRowsByLecturer === [] && Schema::hasTable('lecture_sessions') && Schema::hasTable('academic_lecturers')) {
            $lsQuery = LectureSession::query()->with(['employee', 'teachingSchedule']);
            if ($periodId !== null) {
                $lsQuery->where('ref_academic_period_id', $periodId);
            }
            if ($lecturerId !== null) {
                $lsQuery->where('employee_id', $lecturerId);
            }

            foreach ($lsQuery->orderBy('session_date')->orderBy('start_time')->get() as $ls) {
                $emp = $ls->employee;
                if (! $emp instanceof Employee) {
                    continue;
                }
                $empId = (int) $emp->getKey();
                $lecturersById[$empId] = $emp;
                $sessionDate = $ls->session_date instanceof Carbon ? $ls->session_date : null;
                $startTime = filled($ls->start_time) ? substr((string) $ls->start_time, 0, 5) : '-';
                $endTime = filled($ls->end_time) ? substr((string) $ls->end_time, 0, 5) : '-';
                $ts = $ls->teachingSchedule;
                $courseLabel = $ts instanceof TeachingSchedule
                    ? sprintf('%s - %s (%s)', (string) ($ts->course_code ?: '-'), (string) ($ts->course_name ?: '-'), (string) ($ts->class_name ?: '-'))
                    : (string) ($ls->topic ?: '-');

                $rawRowsByLecturer[$empId][] = [
                    'sort_key' => sprintf('%s_%s_%d', $sessionDate?->format('Y-m-d') ?? '9999-12-31', $startTime, (int) $ls->getKey()),
                    'date_label' => $this->formatIndonesianShortDate($sessionDate),
                    'day_name' => $sessionDate instanceof Carbon ? $this->formatIndonesianDayName($sessionDate->dayOfWeekIso) : '-',
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'course_label' => $courseLabel,
                    'room_name' => filled($ls->room_name) ? (string) $ls->room_name : (($ts?->is_online ?? false) ? 'Online' : '-'),
                ];
            }
        }

        uasort($lecturersById, static function (Employee $a, Employee $b): int {
            $nameCmp = strcasecmp((string) $a->full_name, (string) $b->full_name);

            return $nameCmp !== 0 ? $nameCmp : ((int) $a->getKey() <=> (int) $b->getKey());
        });

        $lecturersPayload = [];
        foreach ($lecturersById as $empId => $employee) {
            $rows = $rawRowsByLecturer[$empId] ?? [];
            usort($rows, static fn (array $a, array $b): int => strcmp((string) $a['sort_key'], (string) $b['sort_key']));

            $numberedRows = [];
            foreach ($rows as $idx => $row) {
                $numberedRows[] = [
                    'no' => $idx + 1,
                    'date_label' => $row['date_label'],
                    'day_name' => $row['day_name'],
                    'start_time' => $row['start_time'],
                    'end_time' => $row['end_time'],
                    'course_label' => $row['course_label'],
                    'room_name' => $row['room_name'],
                ];
            }

            $lecturersPayload[] = [
                'nip' => filled($employee->nip) ? (string) $employee->nip : '-',
                'nidn' => filled($employee->nidn) ? (string) $employee->nidn : '-',
                'name' => $employee->full_name_with_titles,
                'period_upper' => $periodUpper,
                'rows' => $numberedRows,
            ];
        }

        return [
            'title' => __('academic_reports.lecturer_semester_schedule.toolbar_title'),
            'heading' => __('academic_reports.lecturer_semester_schedule.report_title', ['period' => $periodUpper]),
            'period_label' => $periodLabel,
            'period_upper' => $periodUpper,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'lecturers' => $lecturersPayload,
            'back_url' => LecturerSemesterScheduleReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'jadwal-mengajar-semester-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Daftar Dosen (rep-daftardosen).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerListReportData(array $filters): array
    {
        $employeeTypeId = is_numeric($filters['employee_type'] ?? null)
            ? (int) $filters['employee_type']
            : (is_numeric($filters['employee_type_id'] ?? null) ? (int) $filters['employee_type_id'] : null);
        $rankGradeId = is_numeric($filters['rank_grade'] ?? null)
            ? (int) $filters['rank_grade']
            : (is_numeric($filters['rank_id'] ?? null) ? (int) $filters['rank_id'] : null);
        $lastEducationId = is_numeric($filters['last_education'] ?? null)
            ? (int) $filters['last_education']
            : (is_numeric($filters['last_education_id'] ?? null) ? (int) $filters['last_education_id'] : null);
        $functionalPositionId = is_numeric($filters['functional_position'] ?? null)
            ? (int) $filters['functional_position']
            : (is_numeric($filters['functional_position_id'] ?? null) ? (int) $filters['functional_position_id'] : null);
        $structuralPositionId = is_numeric($filters['structural_position'] ?? null)
            ? (int) $filters['structural_position']
            : (is_numeric($filters['structural_position_id'] ?? null) ? (int) $filters['structural_position_id'] : null);

        $rawActiveStatus = $filters['active_status'] ?? ($filters['employee_status_id'] ?? null);
        $activeStatus = filled($rawActiveStatus) ? trim((string) $rawActiveStatus) : null;

        $showHomebase = $this->resolveBooleanFilter($filters, 'show_homebase', 'show_homebase', false);
        $showEmployeeType = $this->resolveBooleanFilter($filters, 'show_employee_type', 'show_employee_type', false);
        $showRankGrade = $this->resolveBooleanFilter($filters, 'show_rank_grade', 'show_rank_grade', false);
        $showLastEducation = $this->resolveBooleanFilter($filters, 'show_last_education', 'show_last_education', false);
        $showFunctionalPosition = $this->resolveBooleanFilter($filters, 'show_functional_position', 'show_functional_position', false);
        $showStructuralPosition = $this->resolveBooleanFilter($filters, 'show_structural_position', 'show_structural_position', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $rows = [];

        if (Schema::hasTable('academic_lecturers')) {
            $relations = [];
            if (Schema::hasTable('ref_religions') && Schema::hasColumn('academic_lecturers', 'religion_id')) {
                $relations[] = 'religion';
            }
            if (Schema::hasTable('ref_study_programs') && Schema::hasColumn('academic_lecturers', 'homebase_program_id')) {
                $relations[] = 'homebaseProgram';
            }
            if (Schema::hasTable('ref_employee_types') && Schema::hasColumn('academic_lecturers', 'employee_type_id')) {
                $relations[] = 'employeeType';
            }
            if (Schema::hasTable('ref_rank_grades') && Schema::hasColumn('academic_lecturers', 'rank_id')) {
                $relations[] = 'rankGrade';
            }
            if (Schema::hasTable('ref_education_levels') && Schema::hasColumn('academic_lecturers', 'last_education_id')) {
                $relations[] = 'lastEducation';
            }
            if (Schema::hasTable('ref_functional_positions') && Schema::hasColumn('academic_lecturers', 'functional_position_id')) {
                $relations[] = 'functionalPosition';
            }
            if (Schema::hasTable('ref_structural_positions') && Schema::hasColumn('academic_lecturers', 'structural_position_id')) {
                $relations[] = 'structuralPosition';
            }
            if (Schema::hasTable('ref_employee_active_statuses') && Schema::hasColumn('academic_lecturers', 'employee_status_id')) {
                $relations[] = 'employeeStatus';
            }

            $query = Employee::query()->withoutUnitScope()->with($relations);

            if ($employeeTypeId !== null && Schema::hasColumn('academic_lecturers', 'employee_type_id')) {
                $query->where('employee_type_id', $employeeTypeId);
            }
            if ($rankGradeId !== null && Schema::hasColumn('academic_lecturers', 'rank_id')) {
                $query->where('rank_id', $rankGradeId);
            }
            if ($lastEducationId !== null && Schema::hasColumn('academic_lecturers', 'last_education_id')) {
                $query->where('last_education_id', $lastEducationId);
            }
            if ($functionalPositionId !== null && Schema::hasColumn('academic_lecturers', 'functional_position_id')) {
                $query->where('functional_position_id', $functionalPositionId);
            }
            if ($structuralPositionId !== null && Schema::hasColumn('academic_lecturers', 'structural_position_id')) {
                $query->where('structural_position_id', $structuralPositionId);
            }
            if ($activeStatus !== null) {
                if (is_numeric($activeStatus) && Schema::hasColumn('academic_lecturers', 'employee_status_id')) {
                    $query->where('employee_status_id', (int) $activeStatus);
                } elseif (in_array(strtolower($activeStatus), ['active', 'aktif', '1', 'true'], true) && Schema::hasColumn('academic_lecturers', 'is_active')) {
                    $query->where('is_active', true);
                } elseif (in_array(strtolower($activeStatus), ['inactive', 'tidak_aktif', '0', 'false'], true) && Schema::hasColumn('academic_lecturers', 'is_active')) {
                    $query->where('is_active', false);
                }
            }

            $employees = $query->orderBy('full_name')->orderBy('nip')->orderBy('id')->get();
            $no = 1;

            foreach ($employees as $employee) {
                $birthDate = $employee->birth_date instanceof Carbon ? $employee->birth_date : null;
                $rankLabel = '-';
                if ($employee->relationLoaded('rankGrade') && $employee->rankGrade instanceof RefRankGrade) {
                    $rankLabel = trim(sprintf('%s - %s', (string) $employee->rankGrade->rank_code, (string) $employee->rankGrade->name), ' -');
                }

                $rows[] = [
                    'no' => $no++,
                    'nip' => filled($employee->nip) ? (string) $employee->nip : '-',
                    'nidn' => filled($employee->nidn) ? (string) $employee->nidn : '-',
                    'name' => $employee->full_name_with_titles,
                    'gender' => filled($employee->gender) ? (string) $employee->gender : '-',
                    'birth_place' => filled($employee->birth_place) ? (string) $employee->birth_place : '-',
                    'birth_date_label' => $this->formatIndonesianDayMonthYear($birthDate),
                    'religion' => ($employee->relationLoaded('religion') && $employee->religion !== null)
                        ? (string) $employee->religion->name
                        : '-',
                    'address' => filled($employee->home_address) ? (string) $employee->home_address : '-',
                    'email' => filled($employee->primary_email) ? (string) $employee->primary_email : '-',
                    'phone' => filled($employee->primary_phone) ? (string) $employee->primary_phone : '-',
                    'homebase' => $employee->homebase_label,
                    'employee_type' => ($employee->relationLoaded('employeeType') && $employee->employeeType !== null)
                        ? (string) $employee->employeeType->name
                        : '-',
                    'rank_grade' => $rankLabel,
                    'last_education' => ($employee->relationLoaded('lastEducation') && $employee->lastEducation !== null)
                        ? (string) $employee->lastEducation->name
                        : '-',
                    'functional_position' => ($employee->relationLoaded('functionalPosition') && $employee->functionalPosition !== null)
                        ? (string) $employee->functionalPosition->name
                        : '-',
                    'structural_position' => ($employee->relationLoaded('structuralPosition') && $employee->structuralPosition !== null)
                        ? (string) $employee->structuralPosition->name
                        : '-',
                ];
            }
        }

        $employeeTypeOptions = $this->getEmployeeTypeOptions();
        $rankGradeOptions = $this->getRankGradeOptions();
        $lastEducationOptions = $this->getLastEducationOptions();
        $functionalPositionOptions = $this->getFunctionalPositionOptions();
        $structuralPositionOptions = $this->getStructuralPositionOptions();
        $activeStatusOptions = $this->getEmployeeActiveStatusOptions();

        $filterMeta = [
            'employee_type' => $employeeTypeId !== null && isset($employeeTypeOptions[$employeeTypeId])
                ? mb_strtoupper($employeeTypeOptions[$employeeTypeId])
                : __('academic_reports.lecturer_list.defaults.employee_type'),
            'rank_grade' => $rankGradeId !== null && isset($rankGradeOptions[$rankGradeId])
                ? mb_strtoupper($rankGradeOptions[$rankGradeId])
                : __('academic_reports.lecturer_list.defaults.rank_grade'),
            'last_education' => $lastEducationId !== null && isset($lastEducationOptions[$lastEducationId])
                ? mb_strtoupper($lastEducationOptions[$lastEducationId])
                : __('academic_reports.lecturer_list.defaults.last_education'),
            'functional_position' => $functionalPositionId !== null && isset($functionalPositionOptions[$functionalPositionId])
                ? mb_strtoupper($functionalPositionOptions[$functionalPositionId])
                : __('academic_reports.lecturer_list.defaults.functional_position'),
            'structural_position' => $structuralPositionId !== null && isset($structuralPositionOptions[$structuralPositionId])
                ? mb_strtoupper($structuralPositionOptions[$structuralPositionId])
                : __('academic_reports.lecturer_list.defaults.structural_position'),
            'active_status' => $activeStatus !== null && isset($activeStatusOptions[$activeStatus])
                ? mb_strtoupper($activeStatusOptions[$activeStatus])
                : __('academic_reports.lecturer_list.defaults.active_status'),
        ];

        $flags = [
            'show_homebase' => $showHomebase,
            'show_employee_type' => $showEmployeeType,
            'show_rank_grade' => $showRankGrade,
            'show_last_education' => $showLastEducation,
            'show_functional_position' => $showFunctionalPosition,
            'show_structural_position' => $showStructuralPosition,
        ];

        $colCount = 11
            + ($showHomebase ? 1 : 0)
            + ($showEmployeeType ? 1 : 0)
            + ($showRankGrade ? 1 : 0)
            + ($showLastEducation ? 1 : 0)
            + ($showFunctionalPosition ? 1 : 0)
            + ($showStructuralPosition ? 1 : 0);

        return [
            'title' => __('academic_reports.lecturer_list.toolbar_title'),
            'heading' => __('academic_reports.lecturer_list.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'filter_meta' => $filterMeta,
            'flags' => $flags,
            'col_count' => $colCount,
            'rows' => $rows,
            'back_url' => LecturerListReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'daftar-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Rasio Dosen (rep-rasiodosenins).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerRatioReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : $this->resolveDefaultUnitKey());

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);

        $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
        $rows = [];
        $totalLecturers = 0;
        $totalStudents = 0;

        if ($programIds !== [] && Schema::hasTable('ref_study_programs')) {
            $programs = StudyProgram::query()
                ->withoutUnitScope()
                ->whereIn('id', $programIds)
                ->orderBy('code')
                ->orderBy('name')
                ->get();

            $hasLecturersTable = Schema::hasTable('academic_lecturers');
            $hasLecturerActiveCol = $hasLecturersTable && Schema::hasColumn('academic_lecturers', 'is_active');
            $hasHomebaseProgramCol = $hasLecturersTable && Schema::hasColumn('academic_lecturers', 'homebase_program_id');
            $hasHomebaseTypeCol = $hasLecturersTable && Schema::hasColumn('academic_lecturers', 'homebase_type');
            $hasHomebaseIdCol = $hasLecturersTable && Schema::hasColumn('academic_lecturers', 'homebase_id');
            $hasClassesTable = Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_lecturers');
            $hasAkmTable = Schema::hasTable('student_semester_statuses');
            $hasStudentsTable = Schema::hasTable('academic_students');
            $hasStudentStatusCodeCol = $hasStudentsTable && Schema::hasColumn('academic_students', 'status_code');

            $no = 1;
            foreach ($programs as $program) {
                $pid = (int) $program->getKey();

                // Count distinct active/homebase/teaching lecturers for this study program
                $lecturerIds = [];
                if ($hasLecturersTable) {
                    $homebaseQuery = Employee::query()->withoutUnitScope();
                    if ($hasLecturerActiveCol) {
                        $homebaseQuery->where('is_active', true);
                    }
                    $homebaseQuery->where(static function (Builder $sub) use ($pid, $hasHomebaseProgramCol, $hasHomebaseTypeCol, $hasHomebaseIdCol): void {
                        if ($hasHomebaseProgramCol) {
                            $sub->where('homebase_program_id', $pid);
                        }
                        if ($hasHomebaseTypeCol && $hasHomebaseIdCol) {
                            $sub->orWhere(static function (Builder $hb) use ($pid): void {
                                $hb->where('homebase_type', Employee::HOMEBASE_TYPE_STUDY_PROGRAM)
                                    ->where('homebase_id', $pid);
                            });
                        }
                    });

                    foreach ($homebaseQuery->pluck('id') as $eid) {
                        $lecturerIds[(int) $eid] = true;
                    }
                }

                if ($hasClassesTable) {
                    $teachingQuery = LectureClassLecturer::query()
                        ->whereHas('lectureClass', static function (Builder $q) use ($pid, $periodId): void {
                            $q->withoutUnitScope()->where('study_program_id', $pid);
                            if ($periodId !== null) {
                                $q->where('ref_academic_period_id', $periodId);
                            }
                        });

                    if ($hasLecturerActiveCol) {
                        $teachingQuery->whereHas('employee', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('is_active', true));
                    }

                    foreach ($teachingQuery->pluck('employee_id') as $eid) {
                        if ($eid !== null) {
                            $lecturerIds[(int) $eid] = true;
                        }
                    }
                }

                $lecturerCount = count($lecturerIds);

                // Count distinct active students from student_semester_statuses in period, fallback to active academic_students
                $studentCount = 0;
                if ($hasAkmTable && $periodId !== null && $hasStudentsTable) {
                    $studentCount = (int) StudentSemesterStatus::query()
                        ->where('ref_academic_period_id', $periodId)
                        ->where(static function (Builder $q): void {
                            $q->where('status', StudentSemesterStatus::STATUS_ACTIVE)
                                ->orWhere('status_code', StudentStatusCode::Active->value);
                        })
                        ->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('study_program_id', $pid))
                        ->distinct()
                        ->count('student_id');
                }

                if ($studentCount === 0 && $hasStudentsTable) {
                    $studentQuery = Student::query()
                        ->withoutUnitScope()
                        ->where('study_program_id', $pid)
                        ->where(static function (Builder $q) use ($hasStudentStatusCodeCol): void {
                            $q->where('status', 'active');
                            if ($hasStudentStatusCodeCol) {
                                $q->orWhere('status_code', StudentStatusCode::Active->value);
                            }
                        });

                    $studentCount = (int) $studentQuery->count();
                }

                $percentage = $studentCount > 0 ? round(($lecturerCount / $studentCount) * 100, 2) : 0.0;
                $ratioLabel = $lecturerCount > 0
                    ? '1 : '.number_format($studentCount / $lecturerCount, 2, '.', '')
                    : '-';

                $rows[] = [
                    'no' => $no++,
                    'unit_name' => $program->formatted_name,
                    'lecturer_count' => $lecturerCount,
                    'student_count' => $studentCount,
                    'percentage' => $percentage,
                    'percentage_label' => number_format($percentage, 2, '.', ''),
                    'ratio_label' => $ratioLabel,
                ];

                $totalLecturers += $lecturerCount;
                $totalStudents += $studentCount;
            }
        }

        $totalPercentage = $totalStudents > 0 ? round(($totalLecturers / $totalStudents) * 100, 2) : 0.0;
        $totalRatioLabel = $totalLecturers > 0
            ? '1 : '.number_format($totalStudents / $totalLecturers, 2, '.', '')
            : '-';

        return [
            'title' => __('academic_reports.lecturer_ratio.toolbar_title'),
            'heading' => __('academic_reports.lecturer_ratio.report_title', ['period' => $periodLabel]),
            'period_label' => $periodLabel,
            'unit_label' => $unitLabel,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'rows' => $rows,
            'total_lecturers' => $totalLecturers,
            'total_students' => $totalStudents,
            'total_percentage' => $totalPercentage,
            'total_percentage_label' => number_format($totalPercentage, 2, '.', ''),
            'total_ratio_label' => $totalRatioLabel,
            'back_url' => LecturerRatioReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rasio-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Rekap Presensi Dosen (rep-rekapabsendosen).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerAttendanceRecapData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $startDate = $this->parseFlexibleDateFilter($filters['start_date'] ?? null);
        $endDate = $this->parseFlexibleDateFilter($filters['end_date'] ?? null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $repeatKop = $this->resolveBooleanFilter($filters, 'repeat_kop', 'repeat_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $classesPayload = [];

        if (Schema::hasTable('lecture_classes')) {
            $hasLecturersTable = Schema::hasTable('lecture_class_lecturers');
            $hasSessionsTable = Schema::hasTable('lecture_class_sessions');
            $hasSessionLecturersTable = Schema::hasTable('lecture_class_session_lecturers');

            $relations = ['academicPeriod', 'studyProgram', 'course'];
            if ($hasLecturersTable) {
                $relations[] = 'lecturers.employee';
            }
            if ($hasSessionsTable) {
                $relations[] = $hasSessionLecturersTable ? 'sessions.sessionLecturers.employee' : 'sessions';
            }

            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with($relations);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($lecturerId !== null && $hasLecturersTable) {
                $query->where(static function (Builder $sub) use ($lecturerId, $hasSessionsTable, $hasSessionLecturersTable): void {
                    $sub->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
                    if ($hasSessionsTable && $hasSessionLecturersTable) {
                        $sub->orWhereHas(
                            'sessions.sessionLecturers',
                            static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId),
                        );
                    }
                });
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
            $today = Carbon::today('Asia/Jakarta');

            foreach ($classes as $index => $class) {
                $scopedSessions = $hasSessionsTable
                    ? $class->sessions->filter(static function (LectureClassSession $session) use ($startDate, $endDate): bool {
                        if ($startDate instanceof Carbon && $session->session_date instanceof Carbon && $session->session_date->lt($startDate)) {
                            return false;
                        }
                        if ($endDate instanceof Carbon && $session->session_date instanceof Carbon && $session->session_date->gt($endDate)) {
                            return false;
                        }

                        return true;
                    })->values()
                    : collect();

                /** @var array<int, Employee> $assignedLecturers */
                $assignedLecturers = [];
                if ($hasLecturersTable) {
                    foreach ($class->lecturers as $assignment) {
                        $emp = $assignment->employee;
                        if (! $emp instanceof Employee) {
                            continue;
                        }
                        $empId = (int) $emp->getKey();
                        if ($lecturerId !== null && $empId !== $lecturerId) {
                            continue;
                        }
                        $assignedLecturers[$empId] = $emp;
                    }
                }

                if ($hasSessionLecturersTable) {
                    foreach ($scopedSessions as $session) {
                        foreach ($session->sessionLecturers as $sl) {
                            $emp = $sl->employee;
                            if (! $emp instanceof Employee) {
                                continue;
                            }
                            $empId = (int) $emp->getKey();
                            if ($lecturerId !== null && $empId !== $lecturerId) {
                                continue;
                            }
                            $assignedLecturers[$empId] ??= $emp;
                        }
                    }
                }

                $plannedTotal = $scopedSessions->count() > 0
                    ? $scopedSessions->count()
                    : (int) ($class->meeting_count ?? 0);

                $rows = [];
                $rowNo = 1;
                foreach ($assignedLecturers as $empId => $employee) {
                    $hadir = 0;
                    $alfa = 0;

                    foreach ($scopedSessions as $session) {
                        $sessionMatch = $hasSessionLecturersTable
                            ? $session->sessionLecturers->firstWhere('employee_id', $empId)
                            : null;

                        if ($sessionMatch instanceof LectureClassSessionLecturer) {
                            $statusRaw = strtolower(trim($this->stringifyEnumOrScalar($sessionMatch->attendance_status, '')));
                            if (in_array($statusRaw, [LectureClassSessionLecturer::STATUS_PRESENT, 'h', 'hadir'], true)) {
                                $hadir++;
                            } elseif (in_array($statusRaw, [LectureClassSessionLecturer::STATUS_ABSENT, 'a', 'alfa', 'alpha'], true)) {
                                $alfa++;
                            } elseif ($session->status === LectureClassSession::STATUS_COMPLETED) {
                                if ((int) ($session->topic_filled_by_employee_id ?? 0) === $empId) {
                                    $hadir++;
                                } else {
                                    $alfa++;
                                }
                            } elseif ($session->session_date instanceof Carbon && $session->session_date->lt($today)) {
                                $alfa++;
                            }
                        } else {
                            if ($session->status === LectureClassSession::STATUS_COMPLETED) {
                                $hadir++;
                            } elseif ($session->session_date instanceof Carbon && $session->session_date->lt($today)) {
                                $alfa++;
                            }
                        }
                    }

                    $pct = $plannedTotal > 0 ? round(($hadir / $plannedTotal) * 100, 2) : 0.0;

                    $rows[] = [
                        'no' => $rowNo++,
                        'nip' => filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-'),
                        'name' => $employee->full_name_with_titles,
                        'alfa' => $alfa,
                        'hadir' => $hadir,
                        'percentage' => $pct,
                        'percentage_label' => number_format($pct, 2, '.', '').' %',
                    ];
                }

                // Resolve date range label ("{start} sd {end}")
                $rangeStart = $startDate;
                $rangeEnd = $endDate;
                if ($rangeStart === null || $rangeEnd === null) {
                    $sessionDates = $scopedSessions
                        ->pluck('session_date')
                        ->filter(static fn (mixed $d): bool => $d instanceof Carbon)
                        ->sortBy(static fn (Carbon $d): int => $d->getTimestamp())
                        ->values();

                    if ($rangeStart === null) {
                        $rangeStart = $sessionDates->first() ?: ($class->start_date instanceof Carbon ? $class->start_date : null);
                    }
                    if ($rangeEnd === null) {
                        $rangeEnd = $sessionDates->last() ?: ($class->end_date instanceof Carbon ? $class->end_date : $rangeStart);
                    }
                }

                $dateRangeLabel = ($rangeStart instanceof Carbon && $rangeEnd instanceof Carbon)
                    ? sprintf('%s sd %s', $this->formatIndonesianDayMonthYear($rangeStart), $this->formatIndonesianDayMonthYear($rangeEnd))
                    : ($rangeStart instanceof Carbon ? $this->formatIndonesianDayMonthYear($rangeStart) : '-');

                $signatory = $this->resolveProgramHeadSignatory($class->studyProgram, $kop);

                $classesPayload[] = [
                    'show_kop' => $useKop && ($index === 0 || $repeatKop),
                    'period_label' => (string) ($class->academicPeriod?->name ?: $periodLabel),
                    'study_program_name' => (string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-'),
                    'course_label' => sprintf('%s - %s', (string) ($class->course?->code ?: '-'), (string) ($class->course?->name ?: '-')),
                    'class_name' => (string) $class->name,
                    'date_range_label' => $dateRangeLabel,
                    'sks' => $this->formatCleanNumber($class->effective_credits),
                    'rows' => $rows,
                    'city' => $signatory['city'],
                    'print_date_label' => $signatory['print_date_label'],
                    'city_date_label' => $signatory['city_date_label'],
                    'head_title' => $signatory['head_title'],
                    'head_name' => $signatory['head_name'],
                    'head_id_label' => $signatory['head_id_label'],
                    'head_id_number' => $signatory['head_id_number'],
                    'signature_data_uri' => $signatory['signature_data_uri'],
                ];
            }
        }

        return [
            'title' => __('academic_reports.lecturer_attendance_recap.toolbar_title'),
            'heading' => __('academic_reports.lecturer_attendance_recap.report_title'),
            'period_label' => $periodLabel,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'repeat_kop' => $repeatKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'back_url' => LecturerAttendanceRecapReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rekap-presensi-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > SK Jadwal Mengajar Dosen (rep-jadwalmengajar).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerTeachingSkData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : $this->resolveDefaultUnitKey());

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $showParticipants = $this->resolveBooleanFilter($filters, 'show_participants', 'show_participants', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $periodUpper = mb_strtoupper($periodLabel);
        $programIds = filled($unitKey) ? $this->resolveStudyProgramIdsForUnit($unitKey) : [];

        /** @var array<int, Employee> $lecturersById */
        $lecturersById = [];
        /** @var array<int, list<array<string, mixed>>> $rowsByLecturer */
        $rowsByLecturer = [];
        /** @var array<int, ?StudyProgram> $primaryProgramByLecturer */
        $primaryProgramByLecturer = [];

        if ($lecturerId !== null && Schema::hasTable('academic_lecturers')) {
            $selectedEmployee = Employee::query()->withoutUnitScope()->with('homebaseProgram')->find($lecturerId);
            if ($selectedEmployee instanceof Employee) {
                $lecturersById[(int) $selectedEmployee->getKey()] = $selectedEmployee;
                $rowsByLecturer[(int) $selectedEmployee->getKey()] = [];
                $primaryProgramByLecturer[(int) $selectedEmployee->getKey()] = $selectedEmployee->homebaseProgram;
            }
        }

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_lecturers')) {
            $hasSksLoadCol = Schema::hasColumn('lecture_class_lecturers', 'sks_load');
            $hasWeeklyTable = Schema::hasTable('lecture_class_weekly_schedules');
            $hasSessionsTable = Schema::hasTable('lecture_class_sessions');
            $hasEnrollmentsTable = Schema::hasTable('lecture_class_enrollments');
            $hasRoomsTable = Schema::hasTable('ref_classrooms');

            $relations = ['course', 'studyProgram', 'lecturers.employee.homebaseProgram'];
            if ($hasWeeklyTable) {
                $relations[] = $hasRoomsTable ? 'weeklySchedules.room' : 'weeklySchedules';
            }
            if ($hasSessionsTable) {
                $relations[] = $hasRoomsTable ? 'sessions.room' : 'sessions';
            }

            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with($relations);

            if ($hasEnrollmentsTable) {
                $classQuery->withCount('enrollments');
            }

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $classQuery->whereIn('study_program_id', $programIds);
            }

            if ($lecturerId !== null) {
                $classQuery->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $classQuery->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

            foreach ($classes as $class) {
                $scheduleSummary = $this->resolveClassScheduleSummary($class, $hasWeeklyTable, $hasSessionsTable);
                $participantCount = max(
                    (int) ($class->getAttribute('enrollments_count') ?? 0),
                    (int) ($class->enrolled_count ?? 0),
                );
                $semester = $class->course?->default_semester !== null
                    ? (string) $class->course->default_semester
                    : '-';

                foreach ($class->lecturers as $assignment) {
                    $emp = $assignment->employee;
                    if (! $emp instanceof Employee) {
                        continue;
                    }
                    $empId = (int) $emp->getKey();
                    if ($lecturerId !== null && $empId !== $lecturerId) {
                        continue;
                    }

                    $lecturersById[$empId] = $emp;
                    $primaryProgramByLecturer[$empId] ??= $emp->homebaseProgram ?: $class->studyProgram;

                    $teachingSksValue = $hasSksLoadCol && $assignment->sks_load !== null && (float) $assignment->sks_load > 0
                        ? (float) $assignment->sks_load
                        : $class->effective_credits;

                    $rowsByLecturer[$empId][] = [
                        'course_code' => (string) ($class->course?->code ?: '-'),
                        'course_name' => (string) ($class->course?->name ?: '-'),
                        'teaching_sks_numeric' => $teachingSksValue,
                        'teaching_sks' => number_format($teachingSksValue, 2, '.', ''),
                        'semester' => $semester,
                        'class_name' => (string) $class->name,
                        'study_program_name' => (string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-'),
                        'day_name' => $scheduleSummary['day_name'],
                        'time_range' => $scheduleSummary['time_range'],
                        'room_name' => $scheduleSummary['room_name'],
                        'participant_count' => $participantCount,
                    ];
                }
            }
        }

        uasort($lecturersById, static function (Employee $a, Employee $b): int {
            $nameCmp = strcasecmp((string) $a->full_name, (string) $b->full_name);

            return $nameCmp !== 0 ? $nameCmp : ((int) $a->getKey() <=> (int) $b->getKey());
        });

        $lecturersPayload = [];
        foreach ($lecturersById as $empId => $employee) {
            $rawRows = $rowsByLecturer[$empId] ?? [];
            $rows = [];
            $totalSks = 0.0;

            foreach ($rawRows as $idx => $item) {
                $totalSks += (float) $item['teaching_sks_numeric'];
                $rows[] = [
                    'no' => $idx + 1,
                    'course_code' => $item['course_code'],
                    'course_name' => $item['course_name'],
                    'teaching_sks' => $item['teaching_sks'],
                    'semester' => $item['semester'],
                    'class_name' => $item['class_name'],
                    'study_program_name' => $item['study_program_name'],
                    'day_name' => $item['day_name'],
                    'time_range' => $item['time_range'],
                    'room_name' => $item['room_name'],
                    'participant_count' => $item['participant_count'],
                ];
            }

            $signatory = $this->resolveProgramHeadSignatory($primaryProgramByLecturer[$empId] ?? null, $kop);

            $lecturersPayload[] = [
                'nip' => filled($employee->nip) ? (string) $employee->nip : '-',
                'nidn' => filled($employee->nidn) ? (string) $employee->nidn : '-',
                'name' => $employee->full_name_with_titles,
                'period_upper' => $periodUpper,
                'rows' => $rows,
                'total_teaching_sks' => number_format($totalSks, 2, '.', ''),
                'city' => $signatory['city'],
                'print_date_label' => $signatory['print_date_label'],
                'city_date_label' => $signatory['city_date_label'],
                'head_title' => $signatory['head_title'],
                'head_name' => $signatory['head_name'],
                'head_id_label' => $signatory['head_id_label'],
                'head_id_number' => $signatory['head_id_number'],
                'qr_or_signature_data_uri' => $signatory['signature_data_uri'],
            ];
        }

        return [
            'title' => __('academic_reports.lecturer_teaching_sk.toolbar_title'),
            'heading' => __('academic_reports.lecturer_teaching_sk.report_title', ['period' => $periodUpper]),
            'period_label' => $periodLabel,
            'period_upper' => $periodUpper,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'show_participants' => $showParticipants,
            'col_count' => $showParticipants ? 11 : 10,
            'trailing_total_colspan' => $showParticipants ? 7 : 6,
            'kop' => $kop,
            'lecturers' => $lecturersPayload,
            'back_url' => LecturerTeachingSkReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'sk-jadwal-mengajar-dosen',
        ];
    }

    /**
     * Resolve room display text for a session or weekly schedule slot, returning "Online" when online without a room.
     */
    private function resolveSessionRoomOrOnlineLabel(?RefClassroom $room, ?string $roomNotes, mixed $learningMethod): string
    {
        if ($room instanceof RefClassroom) {
            return trim(sprintf('%s - %s', (string) $room->code, (string) $room->name), ' -');
        }

        if (filled($roomNotes)) {
            return trim((string) $roomNotes);
        }

        $method = strtolower(trim($this->stringifyEnumOrScalar($learningMethod, 'offline')));
        if (in_array($method, ['online', 'daring'], true)) {
            return 'Online';
        }

        return '-';
    }

    /**
     * Resolve primary day, time range, and room summary for a LectureClass from weekly schedules or sessions.
     *
     * @return array{day_name: string, time_range: string, room_name: string}
     */
    private function resolveClassScheduleSummary(LectureClass $class, bool $hasWeeklyTable, bool $hasSessionsTable): array
    {
        if ($hasWeeklyTable && $class->weeklySchedules->isNotEmpty()) {
            $days = [];
            $times = [];
            $rooms = [];

            foreach ($class->weeklySchedules as $schedule) {
                $days[] = $this->formatIndonesianDayName((int) ($schedule->day_of_week ?? 1));
                $start = filled($schedule->start_time) ? substr((string) $schedule->start_time, 0, 5) : '-';
                $end = filled($schedule->end_time) ? substr((string) $schedule->end_time, 0, 5) : '-';
                $times[] = sprintf('%s - %s', $start, $end);
                $rooms[] = $this->resolveSessionRoomOrOnlineLabel($schedule->room, null, $schedule->learning_method ?? null);
            }

            return [
                'day_name' => implode(', ', array_unique($days)),
                'time_range' => implode(', ', array_unique($times)),
                'room_name' => implode(', ', array_unique($rooms)),
            ];
        }

        if ($hasSessionsTable && $class->sessions->isNotEmpty()) {
            $first = $class->sessions->first();
            $dayName = $first->session_date instanceof Carbon
                ? $this->formatIndonesianDayName($first->session_date->dayOfWeekIso)
                : '-';
            $start = filled($first->start_time) ? substr((string) $first->start_time, 0, 5) : '-';
            $end = filled($first->end_time) ? substr((string) $first->end_time, 0, 5) : '-';

            return [
                'day_name' => $dayName,
                'time_range' => sprintf('%s - %s', $start, $end),
                'room_name' => $this->resolveSessionRoomOrOnlineLabel($first->room, $first->room_notes ?? null, $first->learning_method ?? null),
            ];
        }

        return [
            'day_name' => '-',
            'time_range' => '-',
            'room_name' => '-',
        ];
    }

    /**
     * Safely parse a date filter provided as Y-m-d or d-m-Y.
     */
    private function parseFlexibleDateFilter(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $trimmed);
                if ($parsed instanceof Carbon) {
                    return $parsed->startOfDay();
                }
            } catch (Throwable) {
                // Try next format.
            }
        }

        try {
            return Carbon::parse($trimmed)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Static guidance type options for Laporan > Dosen > Dosen Pembimbing (rep-dpa).
     *
     * @return array<string, string>
     */
    public static function supervisorGuidanceTypeOptions(): array
    {
        return [
            'academic' => __('academic_reports.supervisor_students.guidance_types.academic'),
            'proposal' => __('academic_reports.supervisor_students.guidance_types.proposal'),
            'thesis' => __('academic_reports.supervisor_students.guidance_types.thesis'),
        ];
    }

    /**
     * Normalize guidance_type input supporting both canonical ('academic', 'proposal', 'thesis')
     * and legacy ('academic_advisor', 'proposal_advisor', 'thesis_advisor') slugs.
     */
    public static function normalizeGuidanceType(?string $value): string
    {
        $raw = strtolower(trim((string) $value));

        return match ($raw) {
            'proposal', 'proposal_advisor' => 'proposal',
            'thesis', 'thesis_advisor' => 'thesis',
            default => 'academic',
        };
    }

    /**
     * Return employee type checkbox options for Honorarium Dosen, falling back to
     * canonical lecturer employment labels when ref_employee_types is empty.
     *
     * @return array<string, string>
     */
    public function getHonorariumEmployeeTypeOptions(): array
    {
        $fromDb = $this->getEmployeeTypeOptions();
        if ($fromDb !== []) {
            $result = [];
            foreach ($fromDb as $id => $name) {
                $result[(string) $id] = $name;
            }

            return $result;
        }

        return [
            'Dosen Luar Biasa' => 'Dosen Luar Biasa',
            'Dosen Praktisi/Industri' => 'Dosen Praktisi/Industri',
            'Guru Pamong' => 'Guru Pamong',
            'Dosen' => 'Dosen',
            'Tenaga Ahli' => 'Tenaga Ahli',
            'Dosen NIDN' => 'Dosen NIDN',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Rekap Jadwal Mengajar Dosen (rep-rekapmengajar).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerTeachingScheduleRecapData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $curriculumYear = filled($filters['curriculum_year'] ?? null) ? trim((string) $filters['curriculum_year']) : null;
        $studySystemId = is_numeric($filters['study_system'] ?? null)
            ? (int) $filters['study_system']
            : (is_numeric($filters['lecture_system_id'] ?? null) ? (int) $filters['lecture_system_id'] : null);
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $showTotalSks = $this->resolveBooleanFilter($filters, 'show_total_sks', 'show_total_sks', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $periodUpper = mb_strtoupper($periodLabel);

        $primaryProgram = null;
        if (count($programIds) === 1 && Schema::hasTable('ref_study_programs')) {
            $primaryProgram = StudyProgram::query()->withoutUnitScope()->find($programIds[0]);
        }

        $studyProgramName = $primaryProgram instanceof StudyProgram
            ? $primaryProgram->formatted_name
            : (filled($prodiInput) ? $this->resolveUnitDisplayLabel($prodiInput) : __('academic_reports.common.all_label'));

        $selectedLecturer = $lecturerId !== null && Schema::hasTable('academic_lecturers')
            ? Employee::query()->withoutUnitScope()->find($lecturerId)
            : null;
        $lecturerLabel = $selectedLecturer instanceof Employee
            ? $this->formatLecturerOptionLabel($selectedLecturer)
            : __('academic_reports.lecturer_schedule_recap.all_lecturers');

        $studySystemLabel = $studySystemId !== null && Schema::hasTable('ref_learning_systems')
            ? (string) (RefLearningSystem::query()->whereKey($studySystemId)->value('name') ?: '-')
            : __('academic_reports.lecturer_schedule_recap.all_study_systems');

        $selectedClassLabel = __('academic_reports.lecturer_schedule_recap.all_classes');
        $rows = [];
        $totalSks = 0.0;

        if (Schema::hasTable('lecture_classes')) {
            $hasLecturersTable = Schema::hasTable('lecture_class_lecturers');
            $hasSksLoadCol = $hasLecturersTable && Schema::hasColumn('lecture_class_lecturers', 'sks_load');
            $hasWeeklyTable = Schema::hasTable('lecture_class_weekly_schedules');
            $hasSessionsTable = Schema::hasTable('lecture_class_sessions');
            $hasEnrollmentsTable = Schema::hasTable('lecture_class_enrollments');
            $hasRoomsTable = Schema::hasTable('ref_classrooms');

            $relations = ['course', 'studyProgram'];
            if ($hasLecturersTable) {
                $relations[] = 'lecturers.employee';
            }
            if ($hasWeeklyTable) {
                $relations[] = $hasRoomsTable ? 'weeklySchedules.room' : 'weeklySchedules';
            }
            if ($hasSessionsTable) {
                $relations[] = $hasRoomsTable ? 'sessions.room' : 'sessions';
            }

            $query = LectureClass::query()->withoutUnitScope()->with($relations);
            if ($hasEnrollmentsTable) {
                $query->withCount('enrollments');
            }

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }
            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            }
            if ($curriculumYear !== null) {
                $query->where('curriculum_year', $curriculumYear);
            }
            if ($studySystemId !== null) {
                $query->where('lecture_system_id', $studySystemId);
            }
            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }
            if ($lecturerId !== null && $hasLecturersTable) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $query->orderBy('course_id')->orderBy('name')->get();

            if ($lectureClassId !== null && $classes->isNotEmpty()) {
                $firstClass = $classes->first();
                $selectedClassLabel = sprintf(
                    '%s - %s (%s)',
                    (string) ($firstClass->course?->code ?: '-'),
                    (string) ($firstClass->course?->name ?: '-'),
                    (string) $firstClass->name,
                );
            }

            $rowNo = 1;
            foreach ($classes as $class) {
                if (! $primaryProgram instanceof StudyProgram && $class->studyProgram instanceof StudyProgram) {
                    $primaryProgram = $class->studyProgram;
                }

                $scheduleInfo = $this->resolveRecapScheduleDisplay($class, $hasWeeklyTable, $hasSessionsTable);
                $quota = (int) ($class->capacity ?? 0);
                $participants = max(
                    (int) ($class->getAttribute('enrollments_count') ?? 0),
                    (int) ($class->enrolled_count ?? 0),
                );
                $semester = $class->course?->default_semester !== null
                    ? (string) $class->course->default_semester
                    : '-';

                $assignments = $hasLecturersTable
                    ? $class->lecturers->filter(static function (LectureClassLecturer $item) use ($lecturerId): bool {
                        if ($lecturerId !== null && (int) $item->employee_id !== $lecturerId) {
                            return false;
                        }

                        return $item->employee instanceof Employee;
                    })->values()
                    : collect();

                if ($assignments->isEmpty()) {
                    $sksVal = $class->effective_credits;
                    $totalSks += $sksVal;

                    $rows[] = [
                        'no' => $rowNo++,
                        'course_code' => (string) ($class->course?->code ?: '-'),
                        'course_name' => (string) ($class->course?->name ?: '-'),
                        'sks' => $this->formatCleanNumber($sksVal),
                        'semester' => $semester,
                        'class_name' => (string) $class->name,
                        'lecturer_nip' => '-',
                        'lecturer_name' => '-',
                        'schedule_time' => $scheduleInfo['schedule_time'],
                        'schedule_room' => $scheduleInfo['schedule_room'],
                        'quota' => $quota,
                        'participants' => $participants,
                    ];

                    continue;
                }

                foreach ($assignments as $assignment) {
                    $emp = $assignment->employee;
                    $sksVal = $hasSksLoadCol && $assignment->sks_load !== null && (float) $assignment->sks_load > 0
                        ? (float) $assignment->sks_load
                        : $class->effective_credits;
                    $totalSks += $sksVal;

                    $rows[] = [
                        'no' => $rowNo++,
                        'course_code' => (string) ($class->course?->code ?: '-'),
                        'course_name' => (string) ($class->course?->name ?: '-'),
                        'sks' => $this->formatCleanNumber($sksVal),
                        'semester' => $semester,
                        'class_name' => (string) $class->name,
                        'lecturer_nip' => filled($emp?->nip) ? (string) $emp->nip : (filled($emp?->nidn) ? (string) $emp->nidn : '-'),
                        'lecturer_name' => $emp instanceof Employee ? $emp->full_name_with_titles : '-',
                        'schedule_time' => $scheduleInfo['schedule_time'],
                        'schedule_room' => $scheduleInfo['schedule_room'],
                        'quota' => $quota,
                        'participants' => $participants,
                    ];
                }
            }
        }

        $signatory = $this->resolveProgramHeadSignatory($primaryProgram, $kop);

        return [
            'title' => __('academic_reports.lecturer_schedule_recap.toolbar_title'),
            'heading' => __('academic_reports.lecturer_schedule_recap.report_title', ['period' => $periodUpper]),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'show_total_sks' => $showTotalSks,
            'kop' => $kop,
            'meta' => [
                'study_program_name' => $studyProgramName,
                'curriculum_label' => $curriculumYear !== null ? $curriculumYear : __('academic_reports.lecturer_schedule_recap.all_curricula'),
                'lecturer_label' => $lecturerLabel,
                'study_system_label' => $studySystemLabel,
                'class_label' => $selectedClassLabel,
                'period_upper' => $periodUpper,
            ],
            'rows' => $rows,
            'total_sks' => $this->formatCleanNumber($totalSks),
            'city' => $signatory['city'],
            'print_date_label' => $signatory['print_date_label'],
            'city_date_label' => $signatory['city_date_label'],
            'head_title' => $signatory['head_title'],
            'head_name' => $signatory['head_name'],
            'head_id_label' => $signatory['head_id_label'],
            'head_id_number' => $signatory['head_id_number'],
            'signature_data_uri' => $signatory['signature_data_uri'],
            'back_url' => LecturerScheduleRecapReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rekap-jadwal-mengajar-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Distribusi Dosen Wali (rep-distribusidosenwali).
     * Dynamic cohort year columns (Angkatan) per advisor lecturer.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAdvisorDistributionReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (filled($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : $this->resolveDefaultUnitKey()));

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $periodUpper = mb_strtoupper($periodLabel);
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);

        /** @var array<int, Employee> $advisorsById */
        $advisorsById = [];
        /** @var array<int, array<string, int>> $countsByAdvisorCohort */
        $countsByAdvisorCohort = [];
        /** @var array<string, bool> $cohortYearSet */
        $cohortYearSet = [];
        /** @var array<int, array<int, bool>> $seenStudentPerAdvisor */
        $seenStudentPerAdvisor = [];

        $hasAkm = Schema::hasTable('student_semester_statuses') && Schema::hasTable('academic_students');
        $foundAkmRows = false;

        if ($hasAkm && $programIds !== []) {
            $akmQuery = StudentSemesterStatus::query()
                ->with(['student', 'advisorEmployee'])
                ->whereNotNull('advisor_employee_id')
                ->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));

            if ($periodId !== null) {
                $akmQuery->where('ref_academic_period_id', $periodId);
            }

            foreach ($akmQuery->get() as $akm) {
                $advisor = $akm->advisorEmployee;
                $student = $akm->student;
                if (! $advisor instanceof Employee || ! $student instanceof Student) {
                    continue;
                }

                $foundAkmRows = true;
                $empId = (int) $advisor->getKey();
                $sid = (int) $student->getKey();

                if (isset($seenStudentPerAdvisor[$empId][$sid])) {
                    continue;
                }
                $seenStudentPerAdvisor[$empId][$sid] = true;

                $cohort = $this->resolveStudentCohortYearString($student);
                $cohortYearSet[$cohort] = true;
                $advisorsById[$empId] = $advisor;
                $countsByAdvisorCohort[$empId][$cohort] = ($countsByAdvisorCohort[$empId][$cohort] ?? 0) + 1;
            }
        }

        if (! $foundAkmRows && Schema::hasTable('academic_students') && $programIds !== []) {
            $hasAcademicAdvisorCol = Schema::hasColumn('academic_students', 'academic_advisor_id');
            $hasAdvisorLecturerCol = Schema::hasColumn('academic_students', 'advisor_lecturer_id');

            $studentQuery = Student::query()
                ->withoutUnitScope()
                ->with('advisorLecturer')
                ->whereIn('study_program_id', $programIds)
                ->where(static function (Builder $q) use ($hasAcademicAdvisorCol, $hasAdvisorLecturerCol): void {
                    if ($hasAcademicAdvisorCol) {
                        $q->whereNotNull('academic_advisor_id');
                    }
                    if ($hasAdvisorLecturerCol) {
                        $hasAcademicAdvisorCol ? $q->orWhereNotNull('advisor_lecturer_id') : $q->whereNotNull('advisor_lecturer_id');
                    }
                });

            $students = $studentQuery->get();
            $advisorIds = $students
                ->map(static fn (Student $s): ?int => $s->academic_advisor_id ?: $s->advisor_lecturer_id)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $employeesMap = $advisorIds !== []
                ? Employee::query()->withoutUnitScope()->whereIn('id', $advisorIds)->get()->keyBy('id')
                : collect();

            foreach ($students as $student) {
                $empId = $student->academic_advisor_id ?: $student->advisor_lecturer_id;
                $advisor = $empId !== null ? $employeesMap->get((int) $empId) : null;
                if (! $advisor instanceof Employee) {
                    continue;
                }

                $empKey = (int) $advisor->getKey();
                $cohort = $this->resolveStudentCohortYearString($student);
                $cohortYearSet[$cohort] = true;
                $advisorsById[$empKey] = $advisor;
                $countsByAdvisorCohort[$empKey][$cohort] = ($countsByAdvisorCohort[$empKey][$cohort] ?? 0) + 1;
            }
        }

        $cohortYears = array_keys($cohortYearSet);
        usort($cohortYears, static fn (string $a, string $b): int => strcmp($a, $b));

        uasort($advisorsById, static function (Employee $a, Employee $b): int {
            $nameCmp = strcasecmp((string) $a->full_name, (string) $b->full_name);

            return $nameCmp !== 0 ? $nameCmp : ((int) $a->getKey() <=> (int) $b->getKey());
        });

        $rows = [];
        $excelRows = [];
        $cohortTotals = array_fill(0, count($cohortYears), 0);
        $grandTotal = 0;
        $rowNo = 1;

        foreach ($advisorsById as $empId => $advisor) {
            $idNumber = filled($advisor->nip)
                ? trim((string) $advisor->nip)
                : (filled($advisor->nidn) ? trim((string) $advisor->nidn) : '-');
            $lecturerLabel = sprintf('%s-%s', $idNumber, $advisor->full_name_with_titles);

            $cohortCounts = [];
            $rowTotal = 0;
            foreach ($cohortYears as $cIdx => $year) {
                $cnt = (int) ($countsByAdvisorCohort[$empId][$year] ?? 0);
                $cohortCounts[] = $cnt;
                $cohortTotals[$cIdx] += $cnt;
                $rowTotal += $cnt;
            }
            $grandTotal += $rowTotal;

            $rows[] = [
                'no' => $rowNo,
                'lecturer_label' => $lecturerLabel,
                'cohort_counts' => $cohortCounts,
                'total' => $rowTotal,
            ];

            $excelRow = [(string) $rowNo, $lecturerLabel];
            foreach ($cohortCounts as $cnt) {
                $excelRow[] = (string) $cnt;
            }
            $excelRow[] = (string) $rowTotal;
            $excelRows[] = $excelRow;
            $rowNo++;
        }

        $excelHeaders = array_merge(
            [__('academic_reports.advisor_distribution.columns.no'), __('academic_reports.advisor_distribution.columns.lecturer')],
            $cohortYears,
            [__('academic_reports.advisor_distribution.columns.total')],
        );

        $cohortColCount = max(1, count($cohortYears));

        return [
            'title' => __('academic_reports.advisor_distribution.toolbar_title'),
            'heading' => __('academic_reports.advisor_distribution.report_title'),
            'unit_subtitle' => __('academic_reports.advisor_distribution.unit_subtitle', ['unit' => $unitLabel]),
            'period_subtitle' => __('academic_reports.advisor_distribution.period_subtitle', ['period' => $periodUpper]),
            'period_label' => $periodLabel,
            'period_upper' => $periodUpper,
            'unit_label' => $unitLabel,
            'orientation' => count($cohortYears) > 6 ? 'landscape' : 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'cohort_years' => $cohortYears,
            'has_cohorts' => count($cohortYears) > 0,
            'cohort_colspan' => $cohortColCount,
            'total_col_count' => 3 + $cohortColCount,
            'rows' => $rows,
            'cohort_totals' => $cohortTotals,
            'grand_total' => $grandTotal,
            'excel_headers' => $excelHeaders,
            'excel_rows' => $excelRows,
            'back_url' => AdvisorDistributionReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'distribusi-dosen-wali',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Jurnal Perwalian (rep-jurnalperwalian).
     * Reads student_consultation_notes and advisor_consultations gracefully when present.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAdvisingJournalReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : $this->resolveDefaultUnitKey());

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);

        /** @var array<int, array{study_program_name: string, period_label: string, raw_rows: list<array<string, mixed>>}> $grouped */
        $grouped = [];

        if (Schema::hasTable('student_consultation_notes') && Schema::hasTable('academic_students')) {
            $notesQuery = StudentConsultationNote::query()
                ->with(['student.studyProgram', 'advisor', 'semesterStatus']);

            if ($periodId !== null && Schema::hasTable('student_semester_statuses')) {
                $notesQuery->whereHas('semesterStatus', static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $periodId));
            }
            if ($programIds !== []) {
                $notesQuery->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));
            }
            if ($lecturerId !== null) {
                $notesQuery->where('advisor_employee_id', $lecturerId);
            }
            if ($studentId !== null) {
                $notesQuery->where('student_id', $studentId);
            }

            foreach ($notesQuery->get() as $note) {
                $student = $note->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $studentCohort = $this->resolveStudentCohortYearString($student);
                if ($entryYear !== null && $studentCohort !== $entryYear) {
                    continue;
                }

                $pid = (int) ($student->study_program_id ?? 0);
                $programName = (string) ($student->studyProgram?->formatted_name ?: $unitLabel);
                $consultDate = $note->consultation_date instanceof Carbon ? $note->consultation_date : ($note->created_at instanceof Carbon ? $note->created_at : null);

                $grouped[$pid] ??= [
                    'study_program_name' => $programName,
                    'period_label' => $periodLabel,
                    'raw_rows' => [],
                ];

                $grouped[$pid]['raw_rows'][] = [
                    'sort_key' => sprintf('%s_%s_%d', $consultDate?->format('Y-m-d') ?? '9999-12-31', (string) ($student->nim ?: ''), (int) $note->getKey()),
                    'nim' => (string) ($student->nim ?: '-'),
                    'student_name' => (string) ($student->full_name ?: '-'),
                    'lecturer_name' => $note->advisor instanceof Employee ? $note->advisor->full_name_with_titles : '-',
                    'entry_year' => $studentCohort,
                    'consultation_date_label' => $this->formatIndonesianDayMonthYear($consultDate),
                    'topic' => filled($note->notes) ? trim((string) $note->notes) : '-',
                ];
            }
        }

        if (Schema::hasTable('advisor_consultations')) {
            $consultQuery = AdvisorConsultation::query()
                ->with(['student.studyProgram', 'advisor']);

            if ($periodId !== null) {
                $consultQuery->where('ref_academic_period_id', $periodId);
            }
            if ($programIds !== []) {
                $consultQuery->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));
            }
            if ($lecturerId !== null) {
                $consultQuery->where('employee_id', $lecturerId);
            }
            if ($studentId !== null) {
                $consultQuery->where('student_id', $studentId);
            }

            foreach ($consultQuery->get() as $consult) {
                $student = $consult->student;
                $studentCohort = $student instanceof Student ? $this->resolveStudentCohortYearString($student) : '-';
                if ($entryYear !== null && $studentCohort !== $entryYear) {
                    continue;
                }

                $pid = (int) ($student?->study_program_id ?? 0);
                $programName = (string) ($student?->studyProgram?->formatted_name ?: $unitLabel);
                $consultDate = $consult->last_post_at instanceof Carbon
                    ? $consult->last_post_at
                    : ($consult->created_at instanceof Carbon ? $consult->created_at : null);

                $grouped[$pid] ??= [
                    'study_program_name' => $programName,
                    'period_label' => $periodLabel,
                    'raw_rows' => [],
                ];

                $grouped[$pid]['raw_rows'][] = [
                    'sort_key' => sprintf('%s_%s_c%d', $consultDate?->format('Y-m-d') ?? '9999-12-31', $consult->resolved_student_nim, (int) $consult->getKey()),
                    'nim' => $consult->resolved_student_nim,
                    'student_name' => $consult->resolved_student_name,
                    'lecturer_name' => $consult->resolved_advisor_name,
                    'entry_year' => $studentCohort,
                    'consultation_date_label' => $this->formatIndonesianDayMonthYear($consultDate),
                    'topic' => filled($consult->topic) ? trim((string) $consult->topic) : '-',
                ];
            }
        }

        $groupsPayload = [];
        foreach ($grouped as $group) {
            $rawRows = $group['raw_rows'];
            usort($rawRows, static fn (array $a, array $b): int => strcmp((string) $a['sort_key'], (string) $b['sort_key']));

            $rows = [];
            foreach ($rawRows as $idx => $item) {
                $rows[] = [
                    'no' => $idx + 1,
                    'nim' => $item['nim'],
                    'student_name' => $item['student_name'],
                    'lecturer_name' => $item['lecturer_name'],
                    'entry_year' => $item['entry_year'],
                    'consultation_date_label' => $item['consultation_date_label'],
                    'topic' => $item['topic'],
                ];
            }

            $groupsPayload[] = [
                'study_program_name' => $group['study_program_name'],
                'period_label' => $group['period_label'],
                'rows' => $rows,
            ];
        }

        usort($groupsPayload, static fn (array $a, array $b): int => strcasecmp((string) $a['study_program_name'], (string) $b['study_program_name']));

        if ($groupsPayload === []) {
            $groupsPayload[] = [
                'study_program_name' => $unitLabel,
                'period_label' => $periodLabel,
                'rows' => [],
            ];
        }

        return [
            'title' => __('academic_reports.advising_journal.toolbar_title'),
            'heading' => __('academic_reports.advising_journal.report_title'),
            'period_label' => $periodLabel,
            'unit_label' => $unitLabel,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'groups' => $groupsPayload,
            'back_url' => AdvisingJournalReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'jurnal-perwalian',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Dosen Pembimbing (rep-dpa).
     * Supports 3 static guidance types: academic, proposal, and thesis.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSupervisorReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (filled($filters['study_program_id'] ?? null) ? (string) $filters['study_program_id'] : $this->resolveDefaultUnitKey()));

        $guidanceType = self::normalizeGuidanceType($filters['guidance_type'] ?? null);
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null)
            ? (int) $filters['lecturer_id']
            : (is_numeric($filters['employee_id'] ?? null) ? (int) $filters['employee_id'] : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $periodUpper = mb_strtoupper($periodLabel);
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $unitUpper = mb_strtoupper($unitLabel);
        $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);

        $guidanceOptions = self::supervisorGuidanceTypeOptions();
        $guidanceLabel = $guidanceOptions[$guidanceType] ?? $guidanceOptions['academic'];
        $guidanceUpper = mb_strtoupper($guidanceLabel);

        /** @var array<int, array{employee: Employee, students: array<int, array<string, mixed>>}> $grouped */
        $grouped = [];

        if ($guidanceType === 'academic') {
            $foundAkm = false;
            if (Schema::hasTable('student_semester_statuses') && Schema::hasTable('academic_students') && $programIds !== []) {
                $akmQuery = StudentSemesterStatus::query()
                    ->with(['student.studyProgram', 'advisorEmployee'])
                    ->whereNotNull('advisor_employee_id')
                    ->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));

                if ($periodId !== null) {
                    $akmQuery->where('ref_academic_period_id', $periodId);
                }
                if ($lecturerId !== null) {
                    $akmQuery->where('advisor_employee_id', $lecturerId);
                }

                foreach ($akmQuery->get() as $akm) {
                    $emp = $akm->advisorEmployee;
                    $student = $akm->student;
                    if (! $emp instanceof Employee || ! $student instanceof Student) {
                        continue;
                    }
                    $foundAkm = true;
                    $empId = (int) $emp->getKey();
                    $sid = (int) $student->getKey();
                    $grouped[$empId] ??= ['employee' => $emp, 'students' => []];
                    $grouped[$empId]['students'][$sid] = [
                        'nim' => (string) ($student->nim ?: '-'),
                        'name' => (string) ($student->full_name ?: '-'),
                        'phone' => $this->resolveStudentPhone($student),
                        'email' => $this->resolveStudentEmail($student),
                        'semester' => (string) ((int) ($akm->semester_number ?: $student->current_semester ?: 1)),
                    ];
                }
            }

            if (! $foundAkm && Schema::hasTable('academic_students') && $programIds !== []) {
                $hasAcademicAdvisorCol = Schema::hasColumn('academic_students', 'academic_advisor_id');
                $hasAdvisorLecturerCol = Schema::hasColumn('academic_students', 'advisor_lecturer_id');

                $studentQuery = Student::query()
                    ->withoutUnitScope()
                    ->whereIn('study_program_id', $programIds);

                if ($lecturerId !== null) {
                    $studentQuery->where(static function (Builder $q) use ($lecturerId, $hasAcademicAdvisorCol, $hasAdvisorLecturerCol): void {
                        if ($hasAcademicAdvisorCol) {
                            $q->where('academic_advisor_id', $lecturerId);
                        }
                        if ($hasAdvisorLecturerCol) {
                            $hasAcademicAdvisorCol ? $q->orWhere('advisor_lecturer_id', $lecturerId) : $q->where('advisor_lecturer_id', $lecturerId);
                        }
                    });
                }

                $students = $studentQuery->get();
                $empIds = $students
                    ->map(static fn (Student $s): ?int => $s->academic_advisor_id ?: $s->advisor_lecturer_id)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                $employeesMap = $empIds !== []
                    ? Employee::query()->withoutUnitScope()->whereIn('id', $empIds)->get()->keyBy('id')
                    : collect();

                foreach ($students as $student) {
                    $empId = $student->academic_advisor_id ?: $student->advisor_lecturer_id;
                    $emp = $empId !== null ? $employeesMap->get((int) $empId) : null;
                    if (! $emp instanceof Employee) {
                        continue;
                    }
                    $ek = (int) $emp->getKey();
                    $sid = (int) $student->getKey();
                    $grouped[$ek] ??= ['employee' => $emp, 'students' => []];
                    $grouped[$ek]['students'][$sid] = [
                        'nim' => (string) ($student->nim ?: '-'),
                        'name' => (string) ($student->full_name ?: '-'),
                        'phone' => $this->resolveStudentPhone($student),
                        'email' => $this->resolveStudentEmail($student),
                        'semester' => (string) ((int) ($student->current_semester ?: 1)),
                    ];
                }
            }
        } elseif ($guidanceType === 'proposal') {
            if (Schema::hasTable('thesis_proposals') && Schema::hasTable('thesis_proposal_supervisors') && $programIds !== []) {
                $supQuery = ThesisProposalSupervisor::query()
                    ->with(['employee', 'proposal.student'])
                    ->whereHas('proposal.student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));

                if ($periodId !== null) {
                    $supQuery->whereHas('proposal', static function (Builder $q) use ($periodId): void {
                        $q->where('start_academic_period_id', $periodId)->orWhereNull('start_academic_period_id');
                    });
                }
                if ($lecturerId !== null) {
                    $supQuery->where('employee_id', $lecturerId);
                }

                foreach ($supQuery->get() as $sup) {
                    $emp = $sup->employee;
                    $student = $sup->proposal?->student;
                    if (! $emp instanceof Employee || ! $student instanceof Student) {
                        continue;
                    }
                    $ek = (int) $emp->getKey();
                    $sid = (int) $student->getKey();
                    $grouped[$ek] ??= ['employee' => $emp, 'students' => []];
                    $grouped[$ek]['students'][$sid] = [
                        'nim' => (string) ($student->nim ?: '-'),
                        'name' => (string) ($student->full_name ?: '-'),
                        'phone' => $this->resolveStudentPhone($student),
                        'email' => $this->resolveStudentEmail($student),
                        'semester' => (string) ((int) ($student->current_semester ?: 1)),
                    ];
                }
            }

            if ($grouped === [] && Schema::hasTable('academic_final_projects') && $programIds !== []) {
                $this->collectLegacyFinalProjectSupervisors($grouped, true, $periodId, $programIds, $lecturerId);
            }
        } elseif ($guidanceType === 'thesis') {
            if (Schema::hasTable('final_theses') && Schema::hasTable('final_thesis_members') && $programIds !== []) {
                $memQuery = FinalThesisMember::query()
                    ->with(['lecturer', 'finalThesis.student'])
                    ->where('role', FinalThesisMember::ROLE_SUPERVISOR)
                    ->whereHas('finalThesis.student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));

                if ($periodId !== null) {
                    $memQuery->whereHas('finalThesis', static function (Builder $q) use ($periodId): void {
                        $q->where('start_academic_period_id', $periodId)
                            ->orWhere('end_academic_period_id', $periodId)
                            ->orWhereNull('start_academic_period_id');
                    });
                }
                if ($lecturerId !== null) {
                    $memQuery->where('employee_id', $lecturerId);
                }

                foreach ($memQuery->get() as $member) {
                    $empId = (int) $member->employee_id;
                    $emp = Employee::query()->withoutUnitScope()->find($empId);
                    $student = $member->finalThesis?->student;
                    if (! $emp instanceof Employee || ! $student instanceof Student) {
                        continue;
                    }
                    $sid = (int) $student->getKey();
                    $grouped[$empId] ??= ['employee' => $emp, 'students' => []];
                    $grouped[$empId]['students'][$sid] = [
                        'nim' => (string) ($student->nim ?: '-'),
                        'name' => (string) ($student->full_name ?: '-'),
                        'phone' => $this->resolveStudentPhone($student),
                        'email' => $this->resolveStudentEmail($student),
                        'semester' => (string) ((int) ($student->current_semester ?: 1)),
                    ];
                }
            }

            if ($grouped === [] && Schema::hasTable('academic_final_projects') && $programIds !== []) {
                $this->collectLegacyFinalProjectSupervisors($grouped, false, $periodId, $programIds, $lecturerId);
            }
        }

        uasort($grouped, static fn (array $a, array $b): int => strcasecmp((string) $a['employee']->full_name, (string) $b['employee']->full_name));

        $supervisorsPayload = [];
        $excelRows = [];

        foreach ($grouped as $item) {
            /** @var Employee $emp */
            $emp = $item['employee'];
            $lecturerLabel = $this->formatLecturerOptionLabel($emp);

            $studentsList = array_values($item['students']);
            usort($studentsList, static fn (array $a, array $b): int => strcmp((string) $a['nim'], (string) $b['nim']));

            $numberedRows = [];
            foreach ($studentsList as $idx => $sRow) {
                $no = $idx + 1;
                $numberedRows[] = array_merge(['no' => $no], $sRow);
                $excelRows[] = [
                    $lecturerLabel,
                    (string) $no,
                    $sRow['nim'],
                    $sRow['name'],
                    $sRow['phone'],
                    $sRow['email'],
                    $sRow['semester'],
                ];
            }

            $supervisorsPayload[] = [
                'guidance_type_label' => $guidanceLabel,
                'period_label' => $periodLabel,
                'period_upper' => $periodUpper,
                'study_program_name' => $unitLabel,
                'study_program_upper' => $unitUpper,
                'lecturer_label' => $lecturerLabel,
                'rows' => $numberedRows,
            ];
        }

        if ($supervisorsPayload === []) {
            $selectedEmp = $lecturerId !== null && Schema::hasTable('academic_lecturers')
                ? Employee::query()->withoutUnitScope()->find($lecturerId)
                : null;
            $supervisorsPayload[] = [
                'guidance_type_label' => $guidanceLabel,
                'period_label' => $periodLabel,
                'period_upper' => $periodUpper,
                'study_program_name' => $unitLabel,
                'study_program_upper' => $unitUpper,
                'lecturer_label' => $selectedEmp instanceof Employee
                    ? $this->formatLecturerOptionLabel($selectedEmp)
                    : __('academic_reports.supervisor_students.all_lecturers'),
                'rows' => [],
            ];
        }

        return [
            'title' => __('academic_reports.supervisor_students.toolbar_title'),
            'heading_line_1' => __('academic_reports.supervisor_students.report_title_line_1', [
                'guidance' => $guidanceUpper,
                'period' => $periodUpper,
            ]),
            'heading_line_2' => __('academic_reports.supervisor_students.report_title_line_2', [
                'program' => $unitUpper,
            ]),
            'guidance_type' => $guidanceType,
            'guidance_type_label' => $guidanceLabel,
            'period_label' => $periodLabel,
            'period_upper' => $periodUpper,
            'study_program_name' => $unitLabel,
            'study_program_upper' => $unitUpper,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'supervisors' => $supervisorsPayload,
            'excel_headers' => [
                __('academic_reports.supervisor_students.meta.lecturer'),
                __('academic_reports.supervisor_students.columns.no'),
                __('academic_reports.supervisor_students.columns.nim'),
                __('academic_reports.supervisor_students.columns.name'),
                __('academic_reports.supervisor_students.columns.phone'),
                __('academic_reports.supervisor_students.columns.email'),
                __('academic_reports.supervisor_students.columns.semester'),
            ],
            'excel_rows' => $excelRows,
            'back_url' => AdvisorStudentsReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'dosen-pembimbing-'.$guidanceType,
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Honorarium Dosen (rep-honordosen).
     * Computes theory/practicum realizations, 5% PPH, transport, and rowspan-ready lecturer blocks.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerHonorariumReportData(array $filters): array
    {
        $startDate = $this->parseFlexibleDateFilter($filters['start_date'] ?? null)
            ?? Carbon::today('Asia/Jakarta')->startOfMonth();
        $endDate = $this->parseFlexibleDateFilter($filters['end_date'] ?? null)
            ?? $startDate->copy()->endOfMonth();

        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy()->endOfMonth();
        }

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : $this->resolveDefaultUnitKey());

        $rawEmployeeTypes = $filters['employee_types'] ?? [];
        if (is_string($rawEmployeeTypes)) {
            $rawEmployeeTypes = array_filter(explode(',', $rawEmployeeTypes), static fn (string $v): bool => trim($v) !== '');
        }
        $selectedEmployeeTypes = is_array($rawEmployeeTypes)
            ? array_values(array_filter(array_map(static fn (mixed $v): string => trim((string) $v), $rawEmployeeTypes), static fn (string $v): bool => $v !== ''))
            : [];

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $programIds = $this->resolveStudyProgramIdsForUnit($unitKey);
        $dateRangeLabel = sprintf(
            '%s s.d. %s',
            $this->formatIndonesianDayMonthYear($startDate),
            $this->formatIndonesianDayMonthYear($endDate),
        );

        /** @var array<int, Employee> $lecturersById */
        $lecturersById = [];
        /** @var array<int, array<string, array<string, mixed>>> $courseBucketsByLecturer */
        $courseBucketsByLecturer = [];

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_sessions') && Schema::hasTable('lecture_class_lecturers')) {
            $hasSessionLecturers = Schema::hasTable('lecture_class_session_lecturers');
            $hasMeetingTypes = Schema::hasTable('ref_meeting_types');

            $relations = [
                'course',
                'lecturers.employee.lastEducation',
                'lecturers.employee.functionalPosition',
                'lecturers.employee.employeeType',
                'sessions' => static function ($q) use ($startDate, $endDate): void {
                    $q->whereDate('session_date', '>=', $startDate->format('Y-m-d'))
                        ->whereDate('session_date', '<=', $endDate->format('Y-m-d'));
                },
            ];
            if ($hasSessionLecturers) {
                $relations[] = 'sessions.sessionLecturers';
            }
            if ($hasMeetingTypes) {
                $relations[] = 'sessions.meetingType';
            }

            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with($relations)
                ->whereHas('sessions', static function (Builder $q) use ($startDate, $endDate): void {
                    $q->whereDate('session_date', '>=', $startDate->format('Y-m-d'))
                        ->whereDate('session_date', '<=', $endDate->format('Y-m-d'));
                });

            if ($programIds !== []) {
                $classQuery->whereIn('study_program_id', $programIds);
            }

            $classes = $classQuery->orderBy('course_id')->orderBy('name')->get();

            foreach ($classes as $class) {
                $course = $class->course;
                $courseKey = $course instanceof Course ? 'course:'.$course->getKey() : 'class:'.$class->getKey();
                $courseLabel = sprintf('%s - %s', (string) ($course?->code ?: '-'), (string) ($course?->name ?: '-'));

                $sksP = $this->resolveCoursePracticumSks($course);
                $sksT = $this->resolveCourseTheorySks($course, $class->effective_credits, $sksP);

                foreach ($class->lecturers as $assignment) {
                    $emp = $assignment->employee;
                    if (! $emp instanceof Employee) {
                        continue;
                    }

                    if ($selectedEmployeeTypes !== [] && ! $this->employeeMatchesSelectedTypes($emp, $selectedEmployeeTypes)) {
                        continue;
                    }

                    $empId = (int) $emp->getKey();
                    $attT = 0;
                    $attP = 0;

                    foreach ($class->sessions as $session) {
                        $isPresent = false;
                        $match = $hasSessionLecturers ? $session->sessionLecturers->firstWhere('employee_id', $empId) : null;

                        if ($match instanceof LectureClassSessionLecturer) {
                            $statusRaw = strtolower(trim($this->stringifyEnumOrScalar($match->attendance_status, '')));
                            if (in_array($statusRaw, [LectureClassSessionLecturer::STATUS_PRESENT, 'h', 'hadir'], true)) {
                                $isPresent = true;
                            } elseif ($session->status === LectureClassSession::STATUS_COMPLETED && (int) ($session->topic_filled_by_employee_id ?? 0) === $empId) {
                                $isPresent = true;
                            }
                        } elseif ($session->status === LectureClassSession::STATUS_COMPLETED) {
                            $isPresent = true;
                        }

                        if (! $isPresent) {
                            continue;
                        }

                        $meetingTypeName = strtolower((string) ($session->meetingType?->name ?? ''));
                        $meetingTypeCode = strtolower((string) ($session->meetingType?->code ?? ''));
                        $isPracticumSession = str_contains($meetingTypeName, 'praktik') || str_contains($meetingTypeCode, 'prk');

                        if ($isPracticumSession) {
                            $attP++;
                        } else {
                            $attT++;
                        }
                    }

                    if ($attT === 0 && $attP === 0) {
                        continue;
                    }

                    $lecturersById[$empId] = $emp;
                    if (! isset($courseBucketsByLecturer[$empId][$courseKey])) {
                        $courseBucketsByLecturer[$empId][$courseKey] = [
                            'course_label' => $courseLabel,
                            'sks_t' => $sksT,
                            'sks_p' => $sksP,
                            'att_t' => 0,
                            'att_p' => 0,
                        ];
                    }

                    $courseBucketsByLecturer[$empId][$courseKey]['att_t'] += $attT;
                    $courseBucketsByLecturer[$empId][$courseKey]['att_p'] += $attP;
                }
            }
        }

        uasort($lecturersById, static function (Employee $a, Employee $b): int {
            $nameCmp = strcasecmp((string) $a->full_name, (string) $b->full_name);

            return $nameCmp !== 0 ? $nameCmp : ((int) $a->getKey() <=> (int) $b->getKey());
        });

        $rows = [];
        $grandAmount = 0.0;
        $grandPph5 = 0.0;
        $grandTransport = 0.0;
        $grandTotalReceived = 0.0;
        $lecturerNo = 1;

        foreach ($lecturersById as $empId => $employee) {
            $courses = array_values($courseBucketsByLecturer[$empId] ?? []);
            if ($courses === []) {
                continue;
            }

            $rates = $this->resolveLecturerHonorariumRates($employee);
            $honorPerSks = $rates['honor_per_sks'];
            $transportRate = $rates['transport_per_session'];

            $educationLabel = ($employee->relationLoaded('lastEducation') && $employee->lastEducation !== null)
                ? (string) $employee->lastEducation->name
                : '-';
            $functionalLabel = ($employee->relationLoaded('functionalPosition') && $employee->functionalPosition !== null)
                ? (string) $employee->functionalPosition->name
                : '-';

            $computedCourses = [];
            $lecturerTotalReceived = 0.0;

            foreach ($courses as $c) {
                $sksT = (float) $c['sks_t'];
                $sksP = (float) $c['sks_p'];
                $attT = (int) $c['att_t'];
                $attP = (int) $c['att_p'];
                $realT = $sksT * $attT;
                $realP = $sksP * $attP;
                $amount = ($realT + $realP) * $honorPerSks;
                $pph5 = (float) round($amount * 0.05);
                $transport = ($attT + $attP) * $transportRate;
                $totalReceived = $amount - $pph5 + $transport;

                $lecturerTotalReceived += $totalReceived;
                $grandAmount += $amount;
                $grandPph5 += $pph5;
                $grandTransport += $transport;
                $grandTotalReceived += $totalReceived;

                $computedCourses[] = [
                    'course_label' => $c['course_label'],
                    'education_label' => $educationLabel,
                    'functional_position_label' => $functionalLabel,
                    'honor_per_sks' => $honorPerSks,
                    'honor_per_sks_label' => number_format($honorPerSks, 0, ',', '.'),
                    'sks_t' => $sksT,
                    'sks_t_label' => $this->formatCleanNumber($sksT),
                    'sks_p' => $sksP,
                    'sks_p_label' => $this->formatCleanNumber($sksP),
                    'att_t' => $attT,
                    'att_p' => $attP,
                    'real_t' => $realT,
                    'real_t_label' => $this->formatCleanNumber($realT),
                    'real_p' => $realP,
                    'real_p_label' => $this->formatCleanNumber($realP),
                    'amount' => $amount,
                    'amount_label' => number_format($amount, 0, ',', '.'),
                    'pph_5' => $pph5,
                    'pph_5_label' => number_format($pph5, 0, ',', '.'),
                    'transport' => $transport,
                    'transport_label' => number_format($transport, 0, ',', '.'),
                    'total_received' => $totalReceived,
                    'total_received_label' => number_format($totalReceived, 0, ',', '.'),
                ];
            }

            $rowCount = count($computedCourses);
            $lecturerTotalLabel = number_format($lecturerTotalReceived, 0, ',', '.');

            foreach ($computedCourses as $idx => $courseRow) {
                $rows[] = array_merge($courseRow, [
                    'lecturer_no' => $lecturerNo,
                    'lecturer_name' => $employee->full_name_with_titles,
                    'row_count' => $rowCount,
                    'is_first_row' => $idx === 0,
                    'lecturer_total_received' => $lecturerTotalReceived,
                    'lecturer_total_received_label' => $lecturerTotalLabel,
                ]);
            }

            $lecturerNo++;
        }

        return [
            'title' => __('academic_reports.lecturer_honorarium.toolbar_title'),
            'heading' => __('academic_reports.lecturer_honorarium.report_title'),
            'date_range_label' => $dateRangeLabel,
            'unit_label' => $unitLabel,
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'rows' => $rows,
            'grand_amount' => $grandAmount,
            'grand_amount_label' => number_format($grandAmount, 0, ',', '.'),
            'grand_pph_5' => $grandPph5,
            'grand_pph_5_label' => number_format($grandPph5, 0, ',', '.'),
            'grand_transport' => $grandTransport,
            'grand_transport_label' => number_format($grandTransport, 0, ',', '.'),
            'grand_total_received' => $grandTotalReceived,
            'grand_total_received_label' => number_format($grandTotalReceived, 0, ',', '.'),
            'back_url' => LecturerHonorariumReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'honorarium-dosen',
        ];
    }

    /**
     * Resolve schedule time ("{Day}, {HH:MM} s.d {HH:MM}") and room ("@ {room}") for Rekap Jadwal Mengajar.
     *
     * @return array{schedule_time: string, schedule_room: string}
     */
    private function resolveRecapScheduleDisplay(LectureClass $class, bool $hasWeeklyTable, bool $hasSessionsTable): array
    {
        if ($hasWeeklyTable && $class->weeklySchedules->isNotEmpty()) {
            $times = [];
            $rooms = [];
            foreach ($class->weeklySchedules as $schedule) {
                $day = $this->formatIndonesianDayName((int) ($schedule->day_of_week ?? 1));
                $start = filled($schedule->start_time) ? substr((string) $schedule->start_time, 0, 5) : '-';
                $end = filled($schedule->end_time) ? substr((string) $schedule->end_time, 0, 5) : '-';
                $times[] = sprintf('%s, %s s.d %s', $day, $start, $end);

                $roomLabel = $this->resolveSessionRoomOrOnlineLabel($schedule->room, null, $schedule->learning_method ?? null);
                if ($roomLabel !== '-') {
                    $rooms[] = '@ '.$roomLabel;
                }
            }

            return [
                'schedule_time' => implode('; ', array_unique($times)),
                'schedule_room' => implode('; ', array_unique($rooms)),
            ];
        }

        if ($hasSessionsTable && $class->sessions->isNotEmpty()) {
            $first = $class->sessions->first();
            $day = $first->session_date instanceof Carbon
                ? $this->formatIndonesianDayName($first->session_date->dayOfWeekIso)
                : '-';
            $start = filled($first->start_time) ? substr((string) $first->start_time, 0, 5) : '-';
            $end = filled($first->end_time) ? substr((string) $first->end_time, 0, 5) : '-';
            $roomLabel = $this->resolveSessionRoomOrOnlineLabel($first->room, $first->room_notes ?? null, $first->learning_method ?? null);

            return [
                'schedule_time' => sprintf('%s, %s s.d %s', $day, $start, $end),
                'schedule_room' => $roomLabel !== '-' ? '@ '.$roomLabel : '',
            ];
        }

        return [
            'schedule_time' => '-',
            'schedule_room' => '',
        ];
    }

    /**
     * Resolve student's 4-digit cohort year string safely.
     */
    private function resolveStudentCohortYearString(Student $student): string
    {
        if (filled($student->cohort_year)) {
            return (string) $student->cohort_year;
        }

        if (method_exists($student, 'getCohortYear')) {
            $resolved = $student->getCohortYear();
            if (filled($resolved)) {
                return (string) $resolved;
            }
        }

        if (filled($student->entry_period_code) && strlen((string) $student->entry_period_code) >= 4) {
            return substr((string) $student->entry_period_code, 0, 4);
        }

        return '-';
    }

    /**
     * Resolve student phone number cleanly.
     */
    private function resolveStudentPhone(Student $student): string
    {
        if (filled($student->phone)) {
            return trim((string) $student->phone);
        }

        return '-';
    }

    /**
     * Resolve student primary email cleanly.
     */
    private function resolveStudentEmail(Student $student): string
    {
        foreach (['campus_email', 'email', 'personal_email'] as $attr) {
            $val = $student->getAttribute($attr);
            if (filled($val)) {
                return trim((string) $val);
            }
        }

        return '-';
    }

    /**
     * Fallback collector for legacy academic_final_projects table when thesis_proposals / final_theses are empty.
     *
     * @param  array<int, array{employee: Employee, students: array<int, array<string, mixed>>}>  $grouped
     * @param  list<int>  $programIds
     */
    private function collectLegacyFinalProjectSupervisors(
        array &$grouped,
        bool $proposalOnly,
        ?int $periodId,
        array $programIds,
        ?int $lecturerId,
    ): void {
        $query = FinalProject::query()
            ->with(['student', 'firstSupervisor', 'secondSupervisor'])
            ->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('study_program_id', $programIds));

        if ($periodId !== null) {
            $query->where('academic_period_id', $periodId);
        }
        if ($proposalOnly) {
            $query->where('status', FinalProjectStatus::Proposed->value);
        }
        if ($lecturerId !== null) {
            $query->where(static function (Builder $q) use ($lecturerId): void {
                $q->where('first_supervisor_id', $lecturerId)
                    ->orWhere('second_supervisor_id', $lecturerId);
            });
        }

        foreach ($query->get() as $project) {
            $student = $project->student;
            if (! $student instanceof Student) {
                continue;
            }
            foreach (array_filter([$project->firstSupervisor, $project->secondSupervisor]) as $sup) {
                $empId = (int) $sup->getKey();
                if ($lecturerId !== null && $empId !== $lecturerId) {
                    continue;
                }
                $emp = Employee::query()->withoutUnitScope()->find($empId);
                if (! $emp instanceof Employee) {
                    continue;
                }
                $sid = (int) $student->getKey();
                $grouped[$empId] ??= ['employee' => $emp, 'students' => []];
                $grouped[$empId]['students'][$sid] = [
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'phone' => $this->resolveStudentPhone($student),
                    'email' => $this->resolveStudentEmail($student),
                    'semester' => (string) ((int) ($student->current_semester ?: 1)),
                ];
            }
        }
    }

    /**
     * Resolve practicum/field/simulation SKS for a course.
     */
    private function resolveCoursePracticumSks(?Course $course): float
    {
        if (! $course instanceof Course) {
            return 0.0;
        }

        $detailed = (float) ($course->sks_practicum ?? 0)
            + (float) ($course->sks_field_practice ?? 0)
            + (float) ($course->sks_simulation ?? 0);

        if ($detailed > 0) {
            return $detailed;
        }

        return (float) ($course->practice_credits ?? 0);
    }

    /**
     * Resolve theory/face-to-face SKS for a course, falling back to total effective credits.
     */
    private function resolveCourseTheorySks(?Course $course, float $effectiveCredits, float $sksPracticum): float
    {
        if ($course instanceof Course) {
            $faceToFace = (float) ($course->sks_face_to_face ?? 0);
            if ($faceToFace > 0) {
                return $faceToFace;
            }

            $theory = (float) ($course->theory_credits ?? 0);
            if ($theory > 0) {
                return $theory;
            }
        }

        return max(0.0, $effectiveCredits - $sksPracticum);
    }

    /**
     * Check whether an Employee matches any selected employee_types filter (ID or name).
     *
     * @param  list<string>  $selectedTypes
     */
    private function employeeMatchesSelectedTypes(Employee $employee, array $selectedTypes): bool
    {
        $empTypeId = $employee->employee_type_id !== null ? (string) $employee->employee_type_id : null;
        $empTypeName = ($employee->relationLoaded('employeeType') && $employee->employeeType !== null)
            ? mb_strtolower(trim((string) $employee->employeeType->name))
            : '';

        foreach ($selectedTypes as $selected) {
            if ($empTypeId !== null && $selected === $empTypeId) {
                return true;
            }
            if ($empTypeName !== '' && mb_strtolower(trim($selected)) === $empTypeName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Look up the most specific honorarium per SKS and transport rates from ref_honor_rates when configured.
     *
     * @return array{honor_per_sks: float, transport_per_session: float}
     */
    private function resolveLecturerHonorariumRates(Employee $employee): array
    {
        if (! Schema::hasTable('ref_honor_rates') || ! Schema::hasTable('ref_honor_types') || $employee->employee_type_id === null) {
            return [
                'honor_per_sks' => 0.0,
                'transport_per_session' => 0.0,
            ];
        }

        $rates = RefHonorRate::query()
            ->with('honorType')
            ->where('ref_employee_type_id', (int) $employee->employee_type_id)
            ->get();

        $bestTeachingScore = -1;
        $honorPerSks = 0.0;
        $bestTransportScore = -1;
        $transportPerSession = 0.0;

        foreach ($rates as $rate) {
            if ($rate->ref_functional_position_id !== null && (int) $rate->ref_functional_position_id !== (int) $employee->functional_position_id) {
                continue;
            }
            if ($rate->ref_structural_position_id !== null && (int) $rate->ref_structural_position_id !== (int) $employee->structural_position_id) {
                continue;
            }
            if ($rate->ref_education_level_id !== null && (int) $rate->ref_education_level_id !== (int) $employee->last_education_id) {
                continue;
            }

            $specificity = ($rate->ref_functional_position_id !== null ? 1 : 0)
                + ($rate->ref_structural_position_id !== null ? 1 : 0)
                + ($rate->ref_education_level_id !== null ? 1 : 0);

            $typeName = mb_strtolower((string) ($rate->honorType?->name ?? ''));
            $typeCode = mb_strtolower((string) ($rate->honorType?->code ?? ''));
            $isTransport = str_contains($typeName, 'transport') || str_contains($typeCode, 'trans');

            if ($isTransport) {
                if ($specificity > $bestTransportScore) {
                    $bestTransportScore = $specificity;
                    $transportPerSession = (float) $rate->rate_amount;
                }
            } elseif ($specificity > $bestTeachingScore) {
                $bestTeachingScore = $specificity;
                $honorPerSks = (float) $rate->rate_amount;
            }
        }

        return [
            'honor_per_sks' => $honorPerSks,
            'transport_per_session' => $transportPerSession,
        ];
    }

    /**
     * Static template options for Laporan > Dosen > Laporan EDOM Per Dosen.
     *
     * @return array<string, string>
     */
    public static function lecturerEdomTemplateOptions(): array
    {
        return [
            'recap' => __('academic_reports.lecturer_edom.templates.recap'),
            'detail' => __('academic_reports.lecturer_edom.templates.detail'),
        ];
    }

    /**
     * Pure helper resolving EDOM score predicate from score & respondent count.
     * Returns '-' when respondentCount is 0 or score is null; supports custom period bands
     * as well as 1-4, 1-5, and 0-100 scales cleanly.
     *
     * @param  list<array{name: string, min_score: float, max_score: float}>  $customBands
     */
    public function resolveEdomPredicate(
        ?float $score,
        int $respondentCount,
        ?float $maxScale = null,
        array $customBands = [],
    ): string {
        if ($respondentCount <= 0 || $score === null) {
            return '-';
        }

        foreach ($customBands as $band) {
            if ($score >= $band['min_score'] && $score <= $band['max_score']) {
                return $band['name'];
            }
        }

        if ($maxScale !== null && $maxScale > 0.0) {
            $normalizedPct = ($score / $maxScale) * 100.0;
        } elseif ($score <= 4.0) {
            $normalizedPct = ($score / 4.0) * 100.0;
        } elseif ($score <= 5.0) {
            $normalizedPct = ($score / 5.0) * 100.0;
        } else {
            $normalizedPct = $score;
        }

        if ($normalizedPct >= 85.0) {
            return __('academic_reports.lecturer_edom.predicates.very_good');
        }

        if ($normalizedPct >= 70.0) {
            return __('academic_reports.lecturer_edom.predicates.good');
        }

        if ($normalizedPct >= 55.0) {
            return __('academic_reports.lecturer_edom.predicates.fair');
        }

        return __('academic_reports.lecturer_edom.predicates.poor');
    }

    /**
     * Build payload for Laporan > Dosen > Kelengkapan Biodata Dosen (rep-kelengkapanbiodosen).
     * Evaluates 12 completeness flags gracefully using Schema::hasColumn guards.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerBiodataCompletenessData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());

        $rawActiveStatus = $filters['active_status'] ?? ($filters['employee_status_id'] ?? null);
        $activeStatus = filled($rawActiveStatus) ? trim((string) $rawActiveStatus) : null;

        $employeeTypeId = is_numeric($filters['employee_type'] ?? null)
            ? (int) $filters['employee_type']
            : (is_numeric($filters['employee_type_id'] ?? null) ? (int) $filters['employee_type_id'] : null);

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $activeStatusOptions = $this->getEmployeeActiveStatusOptions();
        $employeeTypeOptions = $this->getEmployeeTypeOptions();

        $activeStatusLabel = $activeStatus !== null && isset($activeStatusOptions[$activeStatus])
            ? $activeStatusOptions[$activeStatus]
            : __('academic_reports.lecturer_biodata_completeness.defaults.active_status');

        $employeeTypeLabel = $employeeTypeId !== null && isset($employeeTypeOptions[$employeeTypeId])
            ? $employeeTypeOptions[$employeeTypeId]
            : __('academic_reports.lecturer_biodata_completeness.defaults.employee_type');

        $city = trim((string) ($kop['city'] ?? ''));
        $printDateLabel = $this->formatIndonesianDayMonthYear(Carbon::now('Asia/Jakarta'));
        $cityDateLabel = $city !== '' ? sprintf('%s, %s', $city, $printDateLabel) : $printDateLabel;

        $programIds = filled($unitKey) ? $this->resolveStudyProgramIdsForUnit($unitKey) : [];
        $sections = [];

        if (Schema::hasTable('academic_lecturers')) {
            $hasNidnCol = Schema::hasColumn('academic_lecturers', 'nidn');
            $hasBirthPlaceCol = Schema::hasColumn('academic_lecturers', 'birth_place');
            $hasBirthDateCol = Schema::hasColumn('academic_lecturers', 'birth_date');
            $hasReligionIdCol = Schema::hasColumn('academic_lecturers', 'religion_id');
            $hasHomeAddressCol = Schema::hasColumn('academic_lecturers', 'home_address');
            $hasAddressCol = Schema::hasColumn('academic_lecturers', 'address');
            $hasPhoneCol = Schema::hasColumn('academic_lecturers', 'phone');
            $hasMobilePhoneCol = Schema::hasColumn('academic_lecturers', 'mobile_phone');
            $hasCampusEmailCol = Schema::hasColumn('academic_lecturers', 'campus_email');
            $hasEmailCol = Schema::hasColumn('academic_lecturers', 'email');
            $hasPersonalEmailCol = Schema::hasColumn('academic_lecturers', 'personal_email');
            $hasFunctionalPosCol = Schema::hasColumn('academic_lecturers', 'functional_position_id');
            $hasStructuralPosCol = Schema::hasColumn('academic_lecturers', 'structural_position_id');
            $hasLastEduCol = Schema::hasColumn('academic_lecturers', 'last_education_id');
            $hasAlmaMaterCol = Schema::hasColumn('academic_lecturers', 'alma_mater_university');
            $hasOriginUnivCol = Schema::hasColumn('academic_lecturers', 'origin_university');
            $hasUnivAsalCol = Schema::hasColumn('academic_lecturers', 'universitas_asal');
            $hasHomebaseProgramIdCol = Schema::hasColumn('academic_lecturers', 'homebase_program_id');
            $hasHomebaseTypeCol = Schema::hasColumn('academic_lecturers', 'homebase_type');
            $hasHomebaseIdCol = Schema::hasColumn('academic_lecturers', 'homebase_id');
            $hasStudyProgramIdCol = Schema::hasColumn('academic_lecturers', 'study_program_id');

            $query = Employee::query()->withoutUnitScope();

            if ($employeeTypeId !== null && Schema::hasColumn('academic_lecturers', 'employee_type_id')) {
                $query->where('employee_type_id', $employeeTypeId);
            }

            if ($activeStatus !== null) {
                if (is_numeric($activeStatus) && Schema::hasColumn('academic_lecturers', 'employee_status_id')) {
                    $query->where('employee_status_id', (int) $activeStatus);
                } elseif (in_array(strtolower($activeStatus), ['active', 'aktif', '1', 'true'], true) && Schema::hasColumn('academic_lecturers', 'is_active')) {
                    $query->where('is_active', true);
                } elseif (in_array(strtolower($activeStatus), ['inactive', 'tidak_aktif', '0', 'false'], true) && Schema::hasColumn('academic_lecturers', 'is_active')) {
                    $query->where('is_active', false);
                }
            }

            $employees = $query->orderBy('full_name')->orderBy('nip')->orderBy('id')->get();

            $programsById = collect();
            if ($programIds !== [] && Schema::hasTable('ref_study_programs')) {
                $programsById = StudyProgram::query()
                    ->withoutUnitScope()
                    ->whereIn('id', $programIds)
                    ->orderBy('code')
                    ->orderBy('name')
                    ->get()
                    ->keyBy('id');
            }

            $isFacultyRoot = is_string($unitKey) && str_starts_with($unitKey, 'faculty:');
            $selectedFacultyId = $isFacultyRoot ? (int) substr($unitKey, strlen('faculty:')) : null;
            $isUniversityRoot = is_string($unitKey) && str_starts_with($unitKey, 'university:');

            /** @var array<string, array{unit_name: string, employees: list<Employee>}> $buckets */
            $buckets = [];

            foreach ($programsById as $pid => $program) {
                $buckets['prodi:'.$pid] = [
                    'unit_name' => (string) $program->formatted_name,
                    'employees' => [],
                ];
            }

            foreach ($employees as $employee) {
                $resolvedProgramId = null;
                if ($hasHomebaseProgramIdCol && $employee->homebase_program_id !== null) {
                    $resolvedProgramId = (int) $employee->homebase_program_id;
                } elseif ($hasHomebaseTypeCol && $hasHomebaseIdCol && $employee->homebase_type === Employee::HOMEBASE_TYPE_STUDY_PROGRAM && $employee->homebase_id !== null) {
                    $resolvedProgramId = (int) $employee->homebase_id;
                } elseif ($hasStudyProgramIdCol && $employee->getAttribute('study_program_id') !== null) {
                    $resolvedProgramId = (int) $employee->getAttribute('study_program_id');
                }

                if ($resolvedProgramId !== null) {
                    if ($programIds === [] || in_array($resolvedProgramId, $programIds, true)) {
                        $bucketKey = 'prodi:'.$resolvedProgramId;
                        if (! isset($buckets[$bucketKey])) {
                            $buckets[$bucketKey] = [
                                'unit_name' => $employee->homebase_label,
                                'employees' => [],
                            ];
                        }
                        $buckets[$bucketKey]['employees'][] = $employee;
                    }

                    continue;
                }

                // Non-prodi homebase (University / Faculty) matches when the corresponding root is selected
                if ($isUniversityRoot) {
                    $bucketKey = 'unit:root';
                    $buckets[$bucketKey] ??= [
                        'unit_name' => $unitLabel,
                        'employees' => [],
                    ];
                    $buckets[$bucketKey]['employees'][] = $employee;
                } elseif ($isFacultyRoot && $hasHomebaseTypeCol && $hasHomebaseIdCol && $employee->homebase_type === Employee::HOMEBASE_TYPE_FACULTY && (int) $employee->homebase_id === $selectedFacultyId) {
                    $bucketKey = 'faculty:'.$selectedFacultyId;
                    $buckets[$bucketKey] ??= [
                        'unit_name' => $unitLabel,
                        'employees' => [],
                    ];
                    $buckets[$bucketKey]['employees'][] = $employee;
                }
            }

            $isMultiBucket = count($buckets) > 1;

            foreach ($buckets as $bucket) {
                if ($isMultiBucket && $bucket['employees'] === []) {
                    continue;
                }

                $rows = [];
                foreach ($bucket['employees'] as $idx => $employee) {
                    $hasAddress = ($hasHomeAddressCol && trim((string) ($employee->home_address ?? '')) !== '')
                        || ($hasAddressCol && trim((string) ($employee->getAttribute('address') ?? '')) !== '');

                    $hasPhone = ($hasPhoneCol && trim((string) ($employee->phone ?? '')) !== '')
                        || ($hasMobilePhoneCol && trim((string) ($employee->mobile_phone ?? '')) !== '');

                    $hasCampusEmail = $hasCampusEmailCol
                        ? trim((string) ($employee->campus_email ?? '')) !== ''
                        : ($hasEmailCol && trim((string) ($employee->email ?? '')) !== '');

                    $hasOriginUniversity = ($hasAlmaMaterCol && trim((string) ($employee->alma_mater_university ?? '')) !== '')
                        || ($hasOriginUnivCol && trim((string) ($employee->getAttribute('origin_university') ?? '')) !== '')
                        || ($hasUnivAsalCol && trim((string) ($employee->getAttribute('universitas_asal') ?? '')) !== '');

                    $rows[] = [
                        'no' => $idx + 1,
                        'nip' => filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-'),
                        'name' => $employee->full_name_with_titles,
                        'has_nidn' => $hasNidnCol && trim((string) ($employee->nidn ?? '')) !== '',
                        'has_birth_place' => $hasBirthPlaceCol && trim((string) ($employee->birth_place ?? '')) !== '',
                        'has_birth_date' => $hasBirthDateCol && $employee->birth_date !== null,
                        'has_religion' => $hasReligionIdCol && $employee->religion_id !== null,
                        'has_address' => $hasAddress,
                        'has_phone' => $hasPhone,
                        'has_campus_email' => $hasCampusEmail,
                        'has_personal_email' => $hasPersonalEmailCol && trim((string) ($employee->personal_email ?? '')) !== '',
                        'has_functional_position' => $hasFunctionalPosCol && $employee->functional_position_id !== null,
                        'has_structural_position' => $hasStructuralPosCol && $employee->structural_position_id !== null,
                        'has_last_education' => $hasLastEduCol && $employee->last_education_id !== null,
                        'has_origin_university' => $hasOriginUniversity,
                    ];
                }

                $sections[] = [
                    'unit_name' => $bucket['unit_name'],
                    'rows' => $rows,
                ];
            }
        }

        if ($sections === []) {
            $sections[] = [
                'unit_name' => $unitLabel,
                'rows' => [],
            ];
        }

        return [
            'title' => __('academic_reports.lecturer_biodata_completeness.toolbar_title'),
            'heading' => __('academic_reports.lecturer_biodata_completeness.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'unit_name' => $unitLabel,
                'active_status_label' => $activeStatusLabel,
                'employee_type_label' => $employeeTypeLabel,
                'city' => $city,
                'print_date_label' => $printDateLabel,
                'city_date_label' => $cityDateLabel,
            ],
            'sections' => $sections,
            'back_url' => LecturerBiodataCompletenessReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'kelengkapan-biodata-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Detail Presensi Dosen (rep-isiabsensidosen).
     * Reuses the chronological meeting date-stack and att-h / att-abs / att-empty matrix pattern
     * from buildAttendanceFillReportData.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerAttendanceFillData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $prodiInput = filled($filters['study_program_id'] ?? null)
            ? (string) $filters['study_program_id']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);
        $programIds = filled($prodiInput) ? $this->resolveStudyProgramIdsForUnit($prodiInput) : [];

        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $classesPayload = [];

        if (Schema::hasTable('lecture_classes')) {
            $hasLecturersTable = Schema::hasTable('lecture_class_lecturers');
            $hasSessionsTable = Schema::hasTable('lecture_class_sessions');
            $hasSessionLecturersTable = Schema::hasTable('lecture_class_session_lecturers');

            $relations = ['academicPeriod', 'studyProgram', 'course'];
            if ($hasLecturersTable) {
                $relations[] = 'lecturers.employee';
            }
            if ($hasSessionsTable) {
                $relations[] = $hasSessionLecturersTable ? 'sessions.sessionLecturers.employee' : 'sessions';
            }

            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with($relations);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($lecturerId !== null && $hasLecturersTable) {
                $query->where(static function (Builder $sub) use ($lecturerId, $hasSessionsTable, $hasSessionLecturersTable): void {
                    $sub->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
                    if ($hasSessionsTable && $hasSessionLecturersTable) {
                        $sub->orWhereHas(
                            'sessions.sessionLecturers',
                            static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId),
                        );
                    }
                });
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

            foreach ($classes as $class) {
                $orderedSessions = $hasSessionsTable
                    ? $class->sessions
                        ->sortBy(static fn (LectureClassSession $s): string => sprintf(
                            '%s-%04d',
                            $s->session_date?->format('Y-m-d') ?? '9999-12-31',
                            (int) $s->session_number,
                        ))
                        ->values()
                    : collect();

                $meetings = [];
                if ($orderedSessions->isNotEmpty()) {
                    foreach ($orderedSessions as $session) {
                        $date = $session->session_date;
                        $meetings[] = [
                            'session_id' => (int) $session->getKey(),
                            'meeting_number' => (int) $session->session_number,
                            'day' => $date !== null ? $date->format('d') : (string) $session->session_number,
                            'month_short' => $date !== null ? $this->formatShortMonthLabel($date->month) : '',
                            'year' => $date !== null ? $date->format('Y') : '',
                        ];
                    }
                } else {
                    $slotCount = max(1, min(16, (int) ($class->meeting_count ?: 16)));
                    for ($i = 1; $i <= $slotCount; $i++) {
                        $meetings[] = [
                            'session_id' => null,
                            'meeting_number' => $i,
                            'day' => (string) $i,
                            'month_short' => '',
                            'year' => '',
                        ];
                    }
                }

                /** @var array<int, Employee> $assignedLecturers */
                $assignedLecturers = [];
                if ($hasLecturersTable) {
                    foreach ($class->lecturers as $assignment) {
                        $emp = $assignment->employee;
                        if (! $emp instanceof Employee) {
                            continue;
                        }
                        $empId = (int) $emp->getKey();
                        if ($lecturerId !== null && $empId !== $lecturerId) {
                            continue;
                        }
                        $assignedLecturers[$empId] = $emp;
                    }
                }

                if ($hasSessionLecturersTable) {
                    foreach ($orderedSessions as $session) {
                        foreach ($session->sessionLecturers as $sl) {
                            $emp = $sl->employee;
                            if (! $emp instanceof Employee) {
                                continue;
                            }
                            $empId = (int) $emp->getKey();
                            if ($lecturerId !== null && $empId !== $lecturerId) {
                                continue;
                            }
                            $assignedLecturers[$empId] ??= $emp;
                        }
                    }
                }

                uasort($assignedLecturers, static function (Employee $a, Employee $b): int {
                    $nameCmp = strcasecmp((string) $a->full_name, (string) $b->full_name);

                    return $nameCmp !== 0 ? $nameCmp : ((int) $a->getKey() <=> (int) $b->getKey());
                });

                // Index session objects by ID for quick matrix lookup
                $sessionsById = $orderedSessions->keyBy('id');

                $lecturersRows = [];
                $rowNo = 1;
                foreach ($assignedLecturers as $empId => $employee) {
                    $cells = [];
                    foreach ($meetings as $meeting) {
                        $sid = $meeting['session_id'];
                        $code = '';

                        if ($sid !== null) {
                            /** @var ?LectureClassSession $session */
                            $session = $sessionsById->get($sid);
                            if ($session instanceof LectureClassSession) {
                                $match = $hasSessionLecturersTable
                                    ? $session->sessionLecturers->firstWhere('employee_id', $empId)
                                    : null;

                                if ($match instanceof LectureClassSessionLecturer) {
                                    $rawStatus = strtolower(trim($this->stringifyEnumOrScalar($match->attendance_status, '')));
                                    $code = match ($rawStatus) {
                                        LectureClassSessionLecturer::STATUS_PRESENT, 'h', 'hadir' => 'H',
                                        LectureClassSessionLecturer::STATUS_ABSENT, 'a', 'alfa', 'alpha' => 'A',
                                        LectureClassSessionLecturer::STATUS_EXCUSED, 'i', 'izin', 'ijin' => 'I',
                                        LectureClassSessionLecturer::STATUS_SICK, 's', 'sakit' => 'S',
                                        default => '',
                                    };

                                    if ($code === '' && $session->status === LectureClassSession::STATUS_COMPLETED && (int) ($session->topic_filled_by_employee_id ?? 0) === $empId) {
                                        $code = 'H';
                                    }
                                } elseif ($session->status === LectureClassSession::STATUS_COMPLETED && (! $hasSessionLecturersTable || $session->sessionLecturers->isEmpty())) {
                                    $code = 'H';
                                }
                            }
                        }

                        $cssClass = match ($code) {
                            'H' => 'att-h',
                            'A', 'I', 'S' => 'att-abs',
                            default => 'att-empty',
                        };

                        $cells[] = [
                            'code' => $code,
                            'css_class' => $cssClass,
                        ];
                    }

                    $lecturersRows[] = [
                        'no' => $rowNo++,
                        'nip' => filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-'),
                        'name' => $employee->full_name_with_titles,
                        'cells' => $cells,
                    ];
                }

                $meetingColspan = max(1, count($meetings));

                $classesPayload[] = [
                    'study_program_upper' => mb_strtoupper((string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-')),
                    'period_upper' => mb_strtoupper((string) ($class->academicPeriod?->name ?: $this->resolvePeriodName($periodId))),
                    'course_label' => sprintf(
                        '%s - %s',
                        (string) ($class->course?->code ?: '-'),
                        (string) ($class->course?->name ?: '-'),
                    ),
                    'class_name' => (string) $class->name,
                    'meetings' => $meetings,
                    'meeting_colspan' => $meetingColspan,
                    'total_colspan' => 3 + $meetingColspan,
                    'lecturers' => $lecturersRows,
                ];
            }
        }

        return [
            'title' => __('academic_reports.lecturer_attendance_fill.toolbar_title'),
            'heading' => __('academic_reports.lecturer_attendance_fill.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'classes' => $classesPayload,
            'back_url' => LecturerAttendanceFillReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'detail-presensi-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Laporan EDOM Per Dosen (rep-rekapedomdosen).
     * Supports both 'recap' (Rekapitulasi EDOM Dosen, A4 landscape 12 cols) and
     * 'detail' (Laporan EDOM Per Dosen, A4 portrait 1 lecturer/page).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerEdomReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $homebaseUnitKey = filled($filters['homebase_unit_key'] ?? null)
            ? trim((string) $filters['homebase_unit_key'])
            : (filled($filters['unit_key'] ?? null)
                ? trim((string) $filters['unit_key'])
                : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey()));

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;

        $template = strtolower(trim((string) ($filters['template'] ?? 'recap')));
        if (! in_array($template, ['recap', 'detail'], true)) {
            $template = 'recap';
        }

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $homebaseUnitLabel = $this->resolveUnitDisplayLabel($homebaseUnitKey);

        // 1. Discover EDOM categories (reusing edom_categories & questionnaire_questions; fallback to 4 defaults)
        /** @var list<string> $categoryNames */
        $categoryNames = [];
        if (Schema::hasTable('edom_categories')) {
            $categoryNames = EdomCategory::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->pluck('name')
                ->map(static fn (mixed $v): string => trim((string) $v))
                ->filter(static fn (string $v): bool => $v !== '')
                ->unique()
                ->values()
                ->all();
        }

        $hasQuestionsTable = Schema::hasTable('questionnaire_questions');
        $hasAnswersScaleTable = Schema::hasTable('questionnaire_answers');
        $hasResponsesTable = Schema::hasTable('lecture_class_questionnaire_answers');

        $periodQuestions = collect();
        if ($hasQuestionsTable) {
            $qQuery = QuestionnaireQuestion::query()
                ->where('is_active', true);

            if (Schema::hasTable('edom_categories') && Schema::hasColumn('questionnaire_questions', 'edom_category_id')) {
                $qQuery->with('edomCategory');
            }

            if ($periodId !== null) {
                $qQuery->where('ref_academic_period_id', $periodId);
            }

            $periodQuestions = $qQuery->orderBy('sort_order')->orderBy('id')->get();
        }

        // Map each scale (non-essay) question ID to its category name & count scale questions per category
        /** @var array<int, string> $scaleQuestionCategoryById */
        $scaleQuestionCategoryById = [];
        /** @var array<string, int> $scaleQuestionCountByCategory */
        $scaleQuestionCountByCategory = [];

        foreach ($periodQuestions as $question) {
            $catName = trim((string) (
                ($question->relationLoaded('edomCategory') ? $question->edomCategory?->name : null)
                ?: $question->category
                ?: ''
            ));

            if ($catName !== '' && ! in_array($catName, $categoryNames, true)) {
                $categoryNames[] = $catName;
            }

            $isEssay = (bool) ($question->is_essay || $question->question_type === QuestionnaireQuestion::TYPE_OPEN);
            if (! $isEssay && $catName !== '') {
                $scaleQuestionCategoryById[(int) $question->getKey()] = $catName;
                $scaleQuestionCountByCategory[$catName] = ($scaleQuestionCountByCategory[$catName] ?? 0) + 1;
            }
        }

        if ($categoryNames === []) {
            $categoryNames = [
                'Capaian Pembelajaran',
                'Proses Pembelajaran',
                'Penilaian & Profesionalisme',
                'Pertanyaan Terbuka (Kritik / Saran)',
            ];
        }

        $totalScaleQuestionCount = count($scaleQuestionCategoryById);

        // Detect scale ceiling (e.g. 4 or 5) from questionnaire_answers when configured
        $detectedMaxScale = null;
        if ($hasAnswersScaleTable) {
            $scaleQuery = QuestionnaireAnswer::query();
            if ($periodId !== null) {
                $scaleQuery->where('ref_academic_period_id', $periodId);
            }
            $maxScoreVal = $scaleQuery->max('score');
            if (is_numeric($maxScoreVal) && (float) $maxScoreVal > 0.0) {
                $detectedMaxScale = (float) $maxScoreVal;
            }
        }

        // Load period-specific custom predicate bands if configured in ref_lecturer_predicates
        $predicateBands = [];
        if ($periodId !== null && Schema::hasTable('ref_lecturer_predicates')) {
            $predicateBands = RefLecturerPredicate::query()
                ->where('ref_academic_period_id', $periodId)
                ->orderByDesc('min_score')
                ->get()
                ->map(static fn (RefLecturerPredicate $p): array => [
                    'name' => (string) $p->name,
                    'min_score' => (float) $p->min_score,
                    'max_score' => (float) $p->max_score,
                ])
                ->all();
        }

        // 2. Query teaching assignments in the period and filter by lecturer homebase unit
        $homebaseProgramIds = filled($homebaseUnitKey) ? $this->resolveStudyProgramIdsForUnit($homebaseUnitKey) : [];
        $isUniversityRoot = is_string($homebaseUnitKey) && str_starts_with($homebaseUnitKey, 'university:');
        $isFacultyRoot = is_string($homebaseUnitKey) && str_starts_with($homebaseUnitKey, 'faculty:');
        $selectedFacultyId = $isFacultyRoot ? (int) substr($homebaseUnitKey, strlen('faculty:')) : null;

        /** @var array<int, array{employee: Employee, classes: list<LectureClass>}> $lecturersMap */
        $lecturersMap = [];
        $matchedClassIds = [];

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_lecturers')) {
            $relations = ['studyProgram', 'course', 'lecturers.employee.homebaseProgram'];
            if (Schema::hasTable('lecture_class_enrollments')) {
                $relations[] = 'enrollments';
            }

            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with($relations);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($lecturerId !== null) {
                $classQuery->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $classQuery->orderBy('course_id')->orderBy('name')->get();

            foreach ($classes as $class) {
                foreach ($class->lecturers as $assignment) {
                    $emp = $assignment->employee;
                    if (! $emp instanceof Employee) {
                        continue;
                    }

                    $empId = (int) $emp->getKey();
                    if ($lecturerId !== null && $empId !== $lecturerId) {
                        continue;
                    }

                    if (! $this->employeeMatchesHomebaseUnit($emp, $homebaseProgramIds, $isUniversityRoot, $isFacultyRoot, $selectedFacultyId)) {
                        continue;
                    }

                    $lecturersMap[$empId] ??= [
                        'employee' => $emp,
                        'classes' => [],
                    ];
                    $lecturersMap[$empId]['classes'][] = $class;
                    $matchedClassIds[(int) $class->getKey()] = (int) $class->getKey();
                }
            }
        }

        // Fetch questionnaire responses for matched classes & lecturers in one query
        /** @var array<int, array<int, Collection<int, LectureClassQuestionnaireAnswer>>> $responsesByLecturerClass */
        $responsesByLecturerClass = [];
        if ($hasResponsesTable && $matchedClassIds !== [] && $lecturersMap !== []) {
            $responses = LectureClassQuestionnaireAnswer::query()
                ->whereIn('lecture_class_id', array_values($matchedClassIds))
                ->whereIn('employee_id', array_keys($lecturersMap))
                ->get();

            foreach ($responses as $ans) {
                $empId = (int) $ans->employee_id;
                $cid = (int) $ans->lecture_class_id;
                $responsesByLecturerClass[$empId][$cid] ??= collect();
                $responsesByLecturerClass[$empId][$cid]->push($ans);
            }
        }

        // Sort lecturers by full_name ASC
        uasort($lecturersMap, static function (array $a, array $b): int {
            $nameCmp = strcasecmp((string) $a['employee']->full_name, (string) $b['employee']->full_name);

            return $nameCmp !== 0 ? $nameCmp : ((int) $a['employee']->getKey() <=> (int) $b['employee']->getKey());
        });

        // 3. Build payload according to selected template ('recap' vs 'detail')
        $recapRows = [];
        $detailLecturers = [];

        foreach ($lecturersMap as $empId => $entry) {
            /** @var Employee $employee */
            $employee = $entry['employee'];
            /** @var list<LectureClass> $empClasses */
            $empClasses = $entry['classes'];

            // Sort classes by course_code ASC, class_name ASC
            usort($empClasses, static function (LectureClass $a, LectureClass $b): int {
                $codeCmp = strcasecmp((string) ($a->course?->code ?? ''), (string) ($b->course?->code ?? ''));
                if ($codeCmp !== 0) {
                    return $codeCmp;
                }

                return strcasecmp((string) $a->name, (string) $b->name);
            });

            $nip = filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-');
            $lecturerName = $employee->full_name_with_titles;
            $homebaseName = $employee->homebase_label;

            // Accumulators for detail view
            /** @var array<string, float> $lecturerCatScoreSums */
            $lecturerCatScoreSums = [];
            /** @var array<string, int> $lecturerCatAnsweredCount */
            $lecturerCatAnsweredCount = [];
            $lecturerTotalRespondents = 0;
            $classAveragesForLecturer = [];
            $detailClasses = [];

            foreach ($empClasses as $classIdx => $class) {
                $cid = (int) $class->getKey();
                $classResponses = $responsesByLecturerClass[$empId][$cid] ?? collect();
                $respondentCount = $classResponses->pluck('lecture_class_enrollment_id')->filter()->unique()->count();
                $enrolledCount = $class->relationLoaded('enrollments')
                    ? max($class->enrollments->count(), (int) ($class->enrolled_count ?? 0))
                    : (int) ($class->enrolled_count ?? 0);

                $lecturerTotalRespondents += $respondentCount;

                // Aggregate per-category scores for this (lecturer, class)
                $classCatScores = [];
                $classScaleScoreSum = 0.0;
                $answeredScaleQuestionIds = [];

                foreach ($classResponses as $ans) {
                    if ($ans->score === null) {
                        continue;
                    }
                    $qid = (int) $ans->questionnaire_question_id;
                    $catForQ = $scaleQuestionCategoryById[$qid] ?? null;
                    if ($catForQ === null) {
                        continue;
                    }

                    $scoreVal = (float) $ans->score;
                    $classCatScores[$catForQ] = ($classCatScores[$catForQ] ?? 0.0) + $scoreVal;
                    $lecturerCatScoreSums[$catForQ] = ($lecturerCatScoreSums[$catForQ] ?? 0.0) + $scoreVal;
                    $lecturerCatAnsweredCount[$catForQ] = ($lecturerCatAnsweredCount[$catForQ] ?? 0) + 1;
                    $classScaleScoreSum += $scoreVal;
                    $answeredScaleQuestionIds[$qid] = true;
                }

                $effectiveClassScaleQuestions = $totalScaleQuestionCount > 0
                    ? $totalScaleQuestionCount
                    : count($answeredScaleQuestionIds);

                $classAvg = ($respondentCount > 0 && $effectiveClassScaleQuestions > 0)
                    ? round($classScaleScoreSum / $respondentCount / $effectiveClassScaleQuestions, 2)
                    : null;

                if ($classAvg !== null) {
                    $classAveragesForLecturer[] = $classAvg;
                }

                $fillPct = $enrolledCount > 0
                    ? round(($respondentCount / $enrolledCount) * 100.0, 2)
                    : 0.0;

                $detailClasses[] = [
                    'no' => $classIdx + 1,
                    'course_code' => (string) ($class->course?->code ?: '-'),
                    'course_name' => (string) ($class->course?->name ?: '-'),
                    'curriculum_year' => (string) ($class->curriculum_year ?: '-'),
                    'class_name' => (string) $class->name,
                    'class_study_program' => (string) ($class->studyProgram?->formatted_name ?: $class->studyProgram?->name ?: '-'),
                    'respondent_label' => sprintf('%d dari %d', $respondentCount, $enrolledCount),
                    'fill_pct_label' => number_format($fillPct, 2, ',', '.'),
                    'class_avg_label' => $classAvg !== null ? number_format($classAvg, 2, ',', '.') : '-',
                ];

                // Build flat recap rows for this class sorted by category_name ASC
                $sortedRecapCategories = $categoryNames;
                usort($sortedRecapCategories, static fn (string $a, string $b): int => strcasecmp($a, $b));

                foreach ($sortedRecapCategories as $catName) {
                    $qCountInCat = $scaleQuestionCountByCategory[$catName] ?? 0;
                    $scoreSumInCat = $classCatScores[$catName] ?? 0.0;

                    if ($respondentCount > 0 && $qCountInCat > 0 && isset($classCatScores[$catName])) {
                        $catAvg = round($scoreSumInCat / $respondentCount / $qCountInCat, 2);
                        $catAvgLabel = number_format($catAvg, 2, ',', '.');
                        $catPredicate = $this->resolveEdomPredicate($catAvg, $respondentCount, $detectedMaxScale, $predicateBands);
                    } else {
                        $catAvgLabel = '0,00';
                        $catPredicate = '-';
                    }

                    $recapRows[] = [
                        'period_label' => $periodLabel,
                        'nip' => $nip,
                        'lecturer_name' => $lecturerName,
                        'homebase_name' => $homebaseName,
                        'curriculum_year' => (string) ($class->curriculum_year ?: '-'),
                        'course_code' => (string) ($class->course?->code ?: '-'),
                        'course_name' => (string) ($class->course?->name ?: '-'),
                        'class_name' => (string) $class->name,
                        'category_name' => $catName,
                        'category_avg_label' => $catAvgLabel,
                        'category_predicate' => $catPredicate,
                    ];
                }
            }

            // Build per-lecturer Table 1 categories in master sort_order
            $detailCategories = [];
            foreach ($categoryNames as $catIdx => $catName) {
                $qCountInCat = $scaleQuestionCountByCategory[$catName] ?? 0;
                $sumInCat = $lecturerCatScoreSums[$catName] ?? 0.0;
                $hasAnsweredInCat = ($lecturerCatAnsweredCount[$catName] ?? 0) > 0;

                if ($lecturerTotalRespondents > 0 && $qCountInCat > 0 && $hasAnsweredInCat) {
                    $catAvg = round($sumInCat / $lecturerTotalRespondents / $qCountInCat, 2);
                    $avgLabel = number_format($catAvg, 2, ',', '.');
                    $predicate = $this->resolveEdomPredicate($catAvg, $lecturerTotalRespondents, $detectedMaxScale, $predicateBands);
                } else {
                    $avgLabel = '0,00';
                    $predicate = '-';
                }

                $detailCategories[] = [
                    'no' => $catIdx + 1,
                    'category_name' => $catName,
                    'avg_label' => $avgLabel,
                    'predicate' => $predicate,
                ];
            }

            $allClassesAvg = ($lecturerTotalRespondents > 0 && $classAveragesForLecturer !== [])
                ? round(array_sum($classAveragesForLecturer) / count($classAveragesForLecturer), 2)
                : null;

            $detailLecturers[] = [
                'period_label' => $periodLabel,
                'homebase_name' => $homebaseName,
                'nip' => $nip,
                'lecturer_name' => $lecturerName,
                'categories' => $detailCategories,
                'classes' => $detailClasses,
                'all_classes_avg_label' => $allClassesAvg !== null ? number_format($allClassesAvg, 2, ',', '.') : '',
                'overall_predicate' => $allClassesAvg !== null
                    ? $this->resolveEdomPredicate($allClassesAvg, $lecturerTotalRespondents, $detectedMaxScale, $predicateBands)
                    : '',
            ];
        }

        // Enforce exact recap row ordering: lecturer_name ASC, course_code ASC, class_name ASC, category_name ASC
        usort($recapRows, static function (array $a, array $b): int {
            foreach (['lecturer_name', 'course_code', 'class_name', 'category_name'] as $key) {
                $cmp = strcasecmp((string) $a[$key], (string) $b[$key]);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return 0;
        });

        $numberedRecapRows = [];
        foreach ($recapRows as $idx => $row) {
            $numberedRecapRows[] = array_merge(['no' => $idx + 1], $row);
        }

        return [
            'title' => $template === 'detail'
                ? __('academic_reports.lecturer_edom.toolbar_title_detail')
                : __('academic_reports.lecturer_edom.toolbar_title_recap'),
            'heading' => $template === 'detail'
                ? __('academic_reports.lecturer_edom.report_title_detail')
                : __('academic_reports.lecturer_edom.report_title_recap'),
            'template' => $template,
            'orientation' => $template === 'detail' ? 'portrait' : 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'period_label' => $periodLabel,
            'homebase_unit_label' => $homebaseUnitLabel,
            'recap_rows' => $numberedRecapRows,
            'lecturers' => $detailLecturers,
            'back_url' => LecturerEdomReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => $template === 'detail' ? 'laporan-edom-per-dosen' : 'rekapitulasi-edom-dosen',
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Rekap Beban SKS Ajar (rep-bebansksajar).
     * Aggregates teaching SKS per lecturer in the scoped period & hierarchical unit.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerTeachingSksRecapData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);
        $unitLabel = $this->resolveUnitDisplayLabel($unitKey);
        $programIds = filled($unitKey) ? $this->resolveStudyProgramIdsForUnit($unitKey) : [];

        /** @var array<int, array{employee: Employee, total_sks: float}> $aggregates */
        $aggregates = [];

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_lecturers')) {
            $hasSksLoadCol = Schema::hasColumn('lecture_class_lecturers', 'sks_load');
            $hasTeachingSksCol = Schema::hasColumn('lecture_class_lecturers', 'teaching_sks');
            $hasSksAjarCol = Schema::hasColumn('lecture_class_lecturers', 'sks_ajar');

            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with(['course', 'lecturers.employee']);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $classQuery->whereIn('study_program_id', $programIds);
            }

            foreach ($classQuery->get() as $class) {
                $fallbackCourseSks = (float) ($class->effective_credits ?? $class->course?->credits ?? $class->course?->total_credits ?? 0.0);

                foreach ($class->lecturers as $assignment) {
                    $emp = $assignment->employee;
                    if (! $emp instanceof Employee) {
                        continue;
                    }

                    $assignedSks = null;
                    if ($hasSksLoadCol && $assignment->sks_load !== null) {
                        $assignedSks = (float) $assignment->sks_load;
                    } elseif ($hasTeachingSksCol && $assignment->getAttribute('teaching_sks') !== null) {
                        $assignedSks = (float) $assignment->getAttribute('teaching_sks');
                    } elseif ($hasSksAjarCol && $assignment->getAttribute('sks_ajar') !== null) {
                        $assignedSks = (float) $assignment->getAttribute('sks_ajar');
                    }

                    $sksValue = $assignedSks !== null ? $assignedSks : $fallbackCourseSks;
                    $empId = (int) $emp->getKey();

                    if (! isset($aggregates[$empId])) {
                        $aggregates[$empId] = [
                            'employee' => $emp,
                            'total_sks' => 0.0,
                        ];
                    }

                    $aggregates[$empId]['total_sks'] += $sksValue;
                }
            }
        }

        uasort($aggregates, static function (array $a, array $b): int {
            $nameCmp = strcasecmp((string) $a['employee']->full_name, (string) $b['employee']->full_name);

            return $nameCmp !== 0 ? $nameCmp : ((int) $a['employee']->getKey() <=> (int) $b['employee']->getKey());
        });

        $rows = [];
        $no = 1;
        foreach ($aggregates as $item) {
            /** @var Employee $emp */
            $emp = $item['employee'];
            $totalSks = (float) $item['total_sks'];

            $rows[] = [
                'no' => $no++,
                'nip' => filled($emp->nip) ? (string) $emp->nip : '-',
                'nidn' => filled($emp->nidn) ? (string) $emp->nidn : '-',
                'name' => $emp->full_name_with_titles,
                'total_sks' => $totalSks,
                'total_sks_label' => number_format($totalSks, 2, ',', '.'),
            ];
        }

        return [
            'title' => __('academic_reports.lecturer_teaching_sks_recap.toolbar_title'),
            'heading' => __('academic_reports.lecturer_teaching_sks_recap.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'period_label' => $periodLabel,
                'unit_label' => $unitLabel,
            ],
            'rows' => $rows,
            'back_url' => LecturerTeachingSksRecapReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rekap-beban-sks-ajar',
        ];
    }

    /**
     * Check whether an Employee's homebase belongs to the selected hierarchical unit key.
     *
     * @param  list<int>  $homebaseProgramIds
     */
    private function employeeMatchesHomebaseUnit(
        Employee $employee,
        array $homebaseProgramIds,
        bool $isUniversityRoot,
        bool $isFacultyRoot,
        ?int $selectedFacultyId,
    ): bool {
        if ($isUniversityRoot) {
            return true;
        }

        $empProgramId = $employee->homebase_program_id !== null
            ? (int) $employee->homebase_program_id
            : ($employee->homebase_type === Employee::HOMEBASE_TYPE_STUDY_PROGRAM && $employee->homebase_id !== null
                ? (int) $employee->homebase_id
                : null);

        if ($empProgramId !== null) {
            return $homebaseProgramIds === [] || in_array($empProgramId, $homebaseProgramIds, true);
        }

        if ($isFacultyRoot && $selectedFacultyId !== null && $employee->homebase_type === Employee::HOMEBASE_TYPE_FACULTY && (int) $employee->homebase_id === $selectedFacultyId) {
            return true;
        }

        return $homebaseProgramIds === [];
    }

    /**
     * Format a Carbon date as Indonesian long date without weekday (e.g. "14 Oktober 2025").
     */
    public function formatIndonesianDateOnly(?Carbon $date): string
    {
        if (! $date instanceof Carbon) {
            return '-';
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $monthName = $months[$date->month] ?? $date->format('F');

        return sprintf('%d %s %d', $date->day, $monthName, $date->year);
    }

    /**
     * Resolve leaf StudyProgram IDs from either AcademicReportService keys (prodi:X)
     * or FinalThesis/ThesisProposal/Yudisium keys (study_program:X, faculty:X, university:X, numeric X).
     *
     * @return list<int>
     */
    public function resolveStudyProgramIdsFlexible(?string $unitKey): array
    {
        if (blank($unitKey)) {
            return [];
        }

        $trimmed = trim((string) $unitKey);
        if (is_numeric($trimmed)) {
            return [(int) $trimmed];
        }

        if (str_starts_with($trimmed, 'study_program:')) {
            $id = (int) substr($trimmed, strlen('study_program:'));

            return $id > 0 ? [$id] : [];
        }

        if (str_starts_with($trimmed, 'prodi:')) {
            $id = (int) substr($trimmed, strlen('prodi:'));

            return $id > 0 ? [$id] : [];
        }

        if (str_starts_with($trimmed, 'faculty:')) {
            $facultyId = (int) substr($trimmed, strlen('faculty:'));
            if ($facultyId > 0 && Schema::hasTable('ref_study_programs')) {
                return StudyProgram::query()
                    ->withoutUnitScope()
                    ->where('faculty_id', $facultyId)
                    ->pluck('id')
                    ->map(static fn (mixed $v): int => (int) $v)
                    ->all();
            }
        }

        if (str_starts_with($trimmed, 'university:')) {
            if (Schema::hasTable('ref_study_programs')) {
                return StudyProgram::query()
                    ->withoutUnitScope()
                    ->pluck('id')
                    ->map(static fn (mixed $v): int => (int) $v)
                    ->all();
            }
        }

        return $this->resolveStudyProgramIdsForUnit($trimmed);
    }

    /**
     * Resolve a display label for either AcademicReportService or StudyProgramSettingService unit keys.
     */
    public function resolveUnitLabelFlexible(?string $unitKey): string
    {
        if (blank($unitKey)) {
            return __('academic_reports.common.all_label');
        }

        $trimmed = trim((string) $unitKey);
        if (str_starts_with($trimmed, 'study_program:')) {
            $id = (int) substr($trimmed, strlen('study_program:'));
            $program = $id > 0 && Schema::hasTable('ref_study_programs')
                ? StudyProgram::query()->withoutUnitScope()->find($id)
                : null;

            return $program instanceof StudyProgram ? (string) $program->formatted_name : '-';
        }

        if (str_starts_with($trimmed, 'prodi:')) {
            $id = (int) substr($trimmed, strlen('prodi:'));
            $program = $id > 0 && Schema::hasTable('ref_study_programs')
                ? StudyProgram::query()->withoutUnitScope()->find($id)
                : null;

            return $program instanceof StudyProgram ? (string) $program->formatted_name : '-';
        }

        if (str_starts_with($trimmed, 'faculty:')) {
            $id = (int) substr($trimmed, strlen('faculty:'));
            $faculty = $id > 0 && Schema::hasTable('ref_faculties')
                ? Faculty::query()->find($id)
                : null;

            return $faculty instanceof Faculty ? (string) $faculty->name : '-';
        }

        if (str_starts_with($trimmed, 'university:')) {
            $university = $this->resolveUniversityNode();

            return (string) ($university['name'] ?? config('app.name', 'SIAKAD Core'));
        }

        return $this->resolveUnitDisplayLabel($trimmed);
    }

    /**
     * Return active/all Yudisium period options ordered descending by code/id.
     *
     * @return array<int, string>
     */
    public function getYudisiumPeriodOptions(): array
    {
        if (! Schema::hasTable('yudisium_periods')) {
            return [];
        }

        return YudisiumPeriod::query()
            ->with('academicPeriod')
            ->orderByDesc('code')
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(static fn (YudisiumPeriod $period): array => [
                (int) $period->getKey() => $period->display_label,
            ])
            ->all();
    }

    /**
     * Return default active (or latest) Yudisium period ID.
     */
    public function resolveDefaultYudisiumPeriodId(): ?int
    {
        if (! Schema::hasTable('yudisium_periods')) {
            return null;
        }

        $active = YudisiumPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->orderByDesc('id')
            ->first();

        if ($active instanceof YudisiumPeriod) {
            return (int) $active->getKey();
        }

        $latest = YudisiumPeriod::query()
            ->orderByDesc('code')
            ->orderByDesc('id')
            ->first();

        return $latest instanceof YudisiumPeriod ? (int) $latest->getKey() : null;
    }

    /**
     * Return a clean proportional 3:4 inline SVG portrait placeholder data URI (DomPDF & HTML safe).
     */
    public function defaultPhotoPlaceholderDataUri(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="60" height="80" viewBox="0 0 60 80">'
            .'<rect width="60" height="80" fill="#F4F4F5" stroke="#D4D4D8" stroke-width="1"/>'
            .'<circle cx="30" cy="28" r="12" fill="#A1A1AA"/>'
            .'<path d="M12 68 C12 52 20 45 30 45 C40 45 48 52 48 68 Z" fill="#A1A1AA"/>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Resolve plain text thesis title stripped of HTML tags.
     */
    private function sanitizeThesisPlainText(?string $raw): string
    {
        $plain = trim(html_entity_decode(strip_tags((string) $raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $plain !== '' ? preg_replace('/\s+/', ' ', $plain) ?? $plain : '-';
    }

    /**
     * Format lecturer line as "{nip_or_nidn} - {full_name_with_titles}" (or name alone when IDs absent).
     */
    private function formatAdvisorWithIdLine(Employee|Lecturer|null $employee): string
    {
        if (! $employee instanceof Employee && ! $employee instanceof Lecturer) {
            return '-';
        }

        $name = trim((string) $employee->full_name_with_titles);
        $idNumber = filled($employee->nip)
            ? trim((string) $employee->nip)
            : (filled($employee->nidn) ? trim((string) $employee->nidn) : '');

        if ($idNumber !== '' && $name !== '') {
            return $idNumber.' - '.$name;
        }

        return $name !== '' ? $name : '-';
    }

    /**
     * Resolve a student's passed SKS and active semester snapshot safely for proposal reports.
     *
     * @return array{passed_sks: int, semester: int}
     */
    private function resolveStudentCreditsAndSemester(Student $student): array
    {
        $passedSks = (int) ($student->total_credits ?? 0);
        $semester = (int) ($student->current_semester ?? 0);

        if (($passedSks <= 0 || $semester <= 0) && Schema::hasTable('student_semester_statuses')) {
            $latestAkm = StudentSemesterStatus::query()
                ->where('student_id', (int) $student->getKey())
                ->orderByDesc('semester_number')
                ->orderByDesc('id')
                ->first();

            if ($latestAkm instanceof StudentSemesterStatus) {
                if ($semester <= 0 && (int) ($latestAkm->semester_number ?? 0) > 0) {
                    $semester = (int) $latestAkm->semester_number;
                }
                if ($passedSks <= 0 && (int) ($latestAkm->total_credits ?? 0) > 0) {
                    $passedSks = (int) $latestAkm->total_credits;
                }
            }
        }

        return [
            'passed_sks' => $passedSks,
            'semester' => $semester,
        ];
    }

    /**
     * 1. Build payload for Laporan > Tingkat Akhir > Proposal Tugas Akhir (rep-proposalskripsi).
     * Groups proposals per study program with 8-column rows and advisor NIP/NIDN formatting.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisProposalReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null)
                ? trim((string) $filters['unit'])
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? (string) (int) $filters['study_program_id']
                    : $this->resolveDefaultUnitKey()));

        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $supervisorStatus = filled($filters['supervisor_status'] ?? null) ? trim((string) $filters['supervisor_status']) : null;
        $thesisType = filled($filters['thesis_type'] ?? null) ? trim((string) $filters['thesis_type']) : null;
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : null);
        $startDate = filled($filters['start_date'] ?? null) ? trim((string) $filters['start_date']) : null;
        $endDate = filled($filters['end_date'] ?? null) ? trim((string) $filters['end_date']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);

        $grouped = [];
        $excelRows = [];

        if (Schema::hasTable('thesis_proposals') && Schema::hasTable('academic_students')) {
            $hasSupervisorsTable = Schema::hasTable('thesis_proposal_supervisors');
            $withRelations = ['student.studyProgram'];
            if ($hasSupervisorsTable) {
                $withRelations[] = 'supervisors.lecturer';
            }

            $proposals = ThesisProposal::query()
                ->with($withRelations)
                ->whereHas('student', static function (Builder $studentBuilder) use ($programIds, $entryYear): void {
                    $studentBuilder->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        });
                })
                ->when($periodId !== null && $periodId > 0 && Schema::hasColumn('thesis_proposals', 'start_academic_period_id'), static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->when($thesisType !== null, static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->when($startDate !== null, static fn (Builder $q): Builder => $q->whereDate('submission_date', '>=', $startDate))
                ->when($endDate !== null, static fn (Builder $q): Builder => $q->whereDate('submission_date', '<=', $endDate))
                ->when($hasSupervisorsTable && $supervisorStatus === 'assigned', static fn (Builder $q): Builder => $q->has('supervisors'))
                ->when($hasSupervisorsTable && $supervisorStatus === 'unassigned', static fn (Builder $q): Builder => $q->doesntHave('supervisors'))
                ->orderByDesc('submission_date')
                ->orderBy('id')
                ->get();

            foreach ($proposals as $proposal) {
                $student = $proposal->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $program = $student->studyProgram;
                $pid = (int) ($program?->getKey() ?? 0);
                $programName = (string) ($program?->formatted_name ?: ($program?->name ?: $unitLabel));

                if (! isset($grouped[$pid])) {
                    $grouped[$pid] = [
                        'study_program_name' => $programName,
                        'study_program_upper' => mb_strtoupper($programName),
                        'rows' => [],
                    ];
                }

                $metrics = $this->resolveStudentCreditsAndSemester($student);
                $advisors = [];
                if ($hasSupervisorsTable) {
                    foreach ($proposal->supervisors as $supervisor) {
                        /** @var ThesisProposalSupervisor $supervisor */
                        $line = $this->formatAdvisorWithIdLine($supervisor->lecturer);
                        if ($line !== '-') {
                            $advisors[] = $line;
                        }
                    }
                }

                $no = count($grouped[$pid]['rows']) + 1;
                $titlePlain = $this->sanitizeThesisPlainText($proposal->title);
                $submissionDateLabel = $this->formatIndonesianDateOnly($proposal->submission_date);

                $grouped[$pid]['rows'][] = [
                    'no' => $no,
                    'nim' => (string) $student->nim,
                    'student_name' => (string) $student->full_name,
                    'passed_sks' => $metrics['passed_sks'] > 0 ? (string) $metrics['passed_sks'] : '-',
                    'semester' => $metrics['semester'] > 0 ? (string) $metrics['semester'] : '-',
                    'proposal_title' => $titlePlain,
                    'submission_date_label' => $submissionDateLabel,
                    'advisors' => $advisors,
                ];

                $excelRows[] = [
                    (string) (count($excelRows) + 1),
                    (string) $student->nim,
                    (string) $student->full_name,
                    $metrics['passed_sks'] > 0 ? (string) $metrics['passed_sks'] : '-',
                    $metrics['semester'] > 0 ? (string) $metrics['semester'] : '-',
                    $titlePlain,
                    $submissionDateLabel,
                    $advisors !== [] ? implode('; ', $advisors) : '-',
                ];
            }
        }

        if ($grouped === []) {
            $grouped[] = [
                'study_program_name' => $unitLabel,
                'study_program_upper' => mb_strtoupper($unitLabel),
                'rows' => [],
            ];
        }

        return [
            'title' => __('academic_reports.thesis_proposals.toolbar_title'),
            'heading' => __('academic_reports.thesis_proposals.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'groups' => array_values($grouped),
            'back_url' => ThesisProposalListReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                __('academic_reports.thesis_proposals.columns.no'),
                __('academic_reports.thesis_proposals.columns.nim'),
                __('academic_reports.thesis_proposals.columns.student_name'),
                __('academic_reports.thesis_proposals.columns.passed_sks'),
                __('academic_reports.thesis_proposals.columns.semester'),
                __('academic_reports.thesis_proposals.columns.proposal_title'),
                __('academic_reports.thesis_proposals.columns.submission_date'),
                __('academic_reports.thesis_proposals.columns.advisors'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'daftar-proposal-tugas-akhir',
        ];
    }

    /**
     * 2. Build payload for Laporan > Tingkat Akhir > Jadwal Ujian Tugas Akhir (rep-jadwalujita).
     * Reads normalized final_thesis_exams attempts plus legacy direct final_theses exam dates.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisExamScheduleReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null)
                ? trim((string) $filters['unit'])
                : $this->resolveDefaultUnitKey());
        $startDate = filled($filters['start_date'] ?? null) ? trim((string) $filters['start_date']) : null;
        $endDate = filled($filters['end_date'] ?? null) ? trim((string) $filters['end_date']) : null;
        $stage = filled($filters['stage'] ?? null) ? trim((string) $filters['stage']) : null;
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);

        $rawEntries = [];
        $coveredThesisIds = [];

        if (Schema::hasTable('final_thesis_exams') && Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasExamExaminers = Schema::hasTable('final_thesis_exam_examiners');
            $with = ['finalThesis.student.studyProgram', 'finalThesis.advisors.lecturer', 'finalThesis.examiners.lecturer'];
            if ($hasExamExaminers) {
                $with[] = 'examExaminers.lecturer';
            }

            $exams = FinalThesisExam::query()
                ->with($with)
                ->whereHas('finalThesis', static function (Builder $thesisQ) use ($programIds, $periodId): void {
                    $thesisQ
                        ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                        ->whereHas('student', static function (Builder $studentQ) use ($programIds): void {
                            $studentQ->withoutUnitScope()
                                ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds));
                        });
                })
                ->when($startDate !== null, static fn (Builder $q): Builder => $q->whereDate('exam_date', '>=', $startDate))
                ->when($endDate !== null, static fn (Builder $q): Builder => $q->whereDate('exam_date', '<=', $endDate))
                ->when($stage !== null, static fn (Builder $q): Builder => $q->where('stage_name', $stage))
                ->orderBy('exam_date')
                ->orderBy('start_time')
                ->orderBy('id')
                ->get();

            foreach ($exams as $exam) {
                $thesis = $exam->finalThesis;
                $student = $thesis?->student;
                if (! $thesis instanceof FinalThesis || ! $student instanceof Student) {
                    continue;
                }

                $coveredThesisIds[(int) $thesis->getKey()] = true;

                $supervisors = $thesis->advisors
                    ->map(static fn (FinalThesisMember $m): string => trim((string) ($m->lecturer?->full_name_with_titles ?? '')))
                    ->filter(static fn (string $n): bool => $n !== '')
                    ->values()
                    ->all();

                $examiners = [];
                if ($hasExamExaminers && $exam->examExaminers->isNotEmpty()) {
                    $examiners = $exam->examExaminers
                        ->map(static fn ($m): string => trim((string) ($m->lecturer?->full_name_with_titles ?? '')))
                        ->filter(static fn (string $n): bool => $n !== '')
                        ->values()
                        ->all();
                }

                if ($examiners === []) {
                    $examiners = $thesis->examiners
                        ->map(static fn (FinalThesisMember $m): string => trim((string) ($m->lecturer?->full_name_with_titles ?? '')))
                        ->filter(static fn (string $n): bool => $n !== '')
                        ->values()
                        ->all();
                }

                $rawEntries[] = [
                    'sort_date' => $exam->exam_date?->format('Y-m-d') ?? '9999-99-99',
                    'sort_time' => substr((string) ($exam->start_time ?? '00:00'), 0, 5),
                    'exam_date_label' => $this->formatIndonesianDateOnly($exam->exam_date),
                    'time_range' => $exam->time_range,
                    'student_label' => trim((string) $student->nim.' - '.(string) $student->full_name),
                    'stage_label' => (string) ($exam->stage_name ?: ($thesis->current_stage_name ?: '-')),
                    'title' => $this->sanitizeThesisPlainText($thesis->title),
                    'supervisors' => $supervisors,
                    'examiners' => $examiners,
                ];
            }
        }

        if (Schema::hasTable('final_theses') && Schema::hasTable('academic_students') && Schema::hasColumn('final_theses', 'exam_date')) {
            $fallbackTheses = FinalThesis::query()
                ->with(['student.studyProgram', 'advisors.lecturer', 'examiners.lecturer'])
                ->whereNotNull('exam_date')
                ->when($coveredThesisIds !== [], static fn (Builder $q): Builder => $q->whereNotIn('id', array_keys($coveredThesisIds)))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds));
                })
                ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->when($stage !== null, static fn (Builder $q): Builder => $q->where('current_stage_name', $stage))
                ->when($startDate !== null, static fn (Builder $q): Builder => $q->whereDate('exam_date', '>=', $startDate))
                ->when($endDate !== null, static fn (Builder $q): Builder => $q->whereDate('exam_date', '<=', $endDate))
                ->orderBy('exam_date')
                ->orderBy('exam_start_time')
                ->orderBy('id')
                ->get();

            foreach ($fallbackTheses as $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $start = substr((string) ($thesis->exam_start_time ?? ''), 0, 5);
                $end = substr((string) ($thesis->exam_end_time ?? ''), 0, 5);
                $timeRange = ($start !== '' && $end !== '') ? "{$start} - {$end}" : ($start !== '' ? $start : '-');

                $supervisors = $thesis->advisors
                    ->map(static fn (FinalThesisMember $m): string => trim((string) ($m->lecturer?->full_name_with_titles ?? '')))
                    ->filter(static fn (string $n): bool => $n !== '')
                    ->values()
                    ->all();

                $examiners = $thesis->examiners
                    ->map(static fn (FinalThesisMember $m): string => trim((string) ($m->lecturer?->full_name_with_titles ?? '')))
                    ->filter(static fn (string $n): bool => $n !== '')
                    ->values()
                    ->all();

                $rawEntries[] = [
                    'sort_date' => $thesis->exam_date?->format('Y-m-d') ?? '9999-99-99',
                    'sort_time' => $start !== '' ? $start : '00:00',
                    'exam_date_label' => $this->formatIndonesianDateOnly($thesis->exam_date),
                    'time_range' => $timeRange,
                    'student_label' => trim((string) $student->nim.' - '.(string) $student->full_name),
                    'stage_label' => (string) ($thesis->current_stage_name ?: '-'),
                    'title' => $this->sanitizeThesisPlainText($thesis->title),
                    'supervisors' => $supervisors,
                    'examiners' => $examiners,
                ];
            }
        }

        usort($rawEntries, static function (array $a, array $b): int {
            $d = strcmp((string) $a['sort_date'], (string) $b['sort_date']);

            return $d !== 0 ? $d : strcmp((string) $a['sort_time'], (string) $b['sort_time']);
        });

        $rows = [];
        $excelRows = [];
        foreach ($rawEntries as $idx => $entry) {
            $no = $idx + 1;
            $rows[] = [
                'no' => $no,
                'exam_date_label' => $entry['exam_date_label'],
                'time_range' => $entry['time_range'],
                'student_label' => $entry['student_label'],
                'stage_label' => $entry['stage_label'],
                'title' => $entry['title'],
                'supervisors' => $entry['supervisors'],
                'examiners' => $entry['examiners'],
            ];

            $excelRows[] = [
                (string) $no,
                (string) $entry['exam_date_label'],
                (string) $entry['time_range'],
                (string) $entry['student_label'],
                (string) $entry['stage_label'],
                (string) $entry['title'],
                $entry['supervisors'] !== [] ? implode('; ', $entry['supervisors']) : '-',
                $entry['examiners'] !== [] ? implode('; ', $entry['examiners']) : '-',
            ];
        }

        $dateRangeLabel = match (true) {
            $startDate !== null && $endDate !== null => sprintf(
                '%s - %s',
                $this->formatIndonesianDateOnly(Carbon::parse($startDate)),
                $this->formatIndonesianDateOnly(Carbon::parse($endDate)),
            ),
            $startDate !== null => $this->formatIndonesianDateOnly(Carbon::parse($startDate)),
            $endDate !== null => $this->formatIndonesianDateOnly(Carbon::parse($endDate)),
            default => __('academic_reports.thesis_exam_schedule.all_dates'),
        };

        return [
            'title' => __('academic_reports.thesis_exam_schedule.toolbar_title'),
            'heading' => __('academic_reports.thesis_exam_schedule.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'unit_upper' => mb_strtoupper($unitLabel),
            'date_range_label' => $dateRangeLabel,
            'rows' => $rows,
            'back_url' => FinalThesisExamScheduleReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                __('academic_reports.thesis_exam_schedule.columns.no'),
                __('academic_reports.thesis_exam_schedule.columns.exam_date'),
                __('academic_reports.thesis_exam_schedule.columns.time_range'),
                __('academic_reports.thesis_exam_schedule.columns.student'),
                __('academic_reports.thesis_exam_schedule.columns.stage'),
                __('academic_reports.thesis_exam_schedule.columns.title'),
                __('academic_reports.thesis_exam_schedule.columns.supervisors'),
                __('academic_reports.thesis_exam_schedule.columns.examiners'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'jadwal-ujian-tugas-akhir',
        ];
    }

    /**
     * 3. Build payload for Laporan > Tingkat Akhir > Jumlah Mahasiswa Tugas Akhir (rep-totalmhsskripsi).
     * Groups thesis student counts by (study_program_id, entry_year, study_system) ordered by prodi, year, system.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisStudentCountReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : (is_numeric($filters['start_academic_period_id'] ?? null)
                    ? (int) $filters['start_academic_period_id']
                    : $this->resolveDefaultAcademicPeriodId()));

        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $unitKey !== null ? $this->resolveStudyProgramIdsFlexible($unitKey) : [];
        $periodLabel = $periodId !== null ? $this->resolvePeriodName($periodId) : __('academic_reports.common.all_label');
        $unitLabel = $unitKey !== null ? $this->resolveUnitLabelFlexible($unitKey) : __('academic_reports.common.all_label');

        $buckets = [];

        if (Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasLearningSystemTable = Schema::hasTable('ref_learning_systems');
            $with = ['student.studyProgram.faculty'];
            if ($hasLearningSystemTable) {
                $with[] = 'student.lectureSystem';
            }

            $theses = FinalThesis::query()
                ->with($with)
                ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds));
                })
                ->get();

            foreach ($theses as $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $program = $student->studyProgram;
                $pid = (int) ($program?->getKey() ?? 0);
                $facultySort = (int) ($program?->faculty_id ?? 0);
                $programName = (string) ($program?->formatted_name ?: ($program?->name ?: '-'));
                $entryYear = (string) ($student->cohort_year ?: $student->getCohortYear());
                $systemLabel = trim((string) ($student->lectureSystem?->name ?? $student->learning_system ?? ''));
                if ($systemLabel === '') {
                    $systemLabel = '-';
                }

                $bucketKey = $pid.'|'.$entryYear.'|'.mb_strtolower($systemLabel);
                if (! isset($buckets[$bucketKey])) {
                    $buckets[$bucketKey] = [
                        'faculty_sort' => $facultySort,
                        'program_name' => $programName,
                        'entry_year' => $entryYear,
                        'study_system_label' => $systemLabel,
                        'student_count' => 0,
                    ];
                }

                $buckets[$bucketKey]['student_count']++;
            }
        }

        usort($buckets, static function (array $a, array $b): int {
            $f = $a['faculty_sort'] <=> $b['faculty_sort'];
            if ($f !== 0) {
                return $f;
            }
            $p = strcasecmp((string) $a['program_name'], (string) $b['program_name']);
            if ($p !== 0) {
                return $p;
            }
            $y = strcmp((string) $a['entry_year'], (string) $b['entry_year']);
            if ($y !== 0) {
                return $y;
            }

            return strcasecmp((string) $a['study_system_label'], (string) $b['study_system_label']);
        });

        $rows = [];
        $excelRows = [];
        $totalCount = 0;

        foreach ($buckets as $idx => $item) {
            $no = $idx + 1;
            $count = (int) $item['student_count'];
            $totalCount += $count;

            $rows[] = [
                'no' => $no,
                'study_program_name' => (string) $item['program_name'],
                'entry_year' => (string) $item['entry_year'],
                'study_system_label' => (string) $item['study_system_label'],
                'student_count' => $count,
            ];

            $excelRows[] = [
                (string) $no,
                (string) $item['program_name'],
                (string) $item['entry_year'],
                (string) $item['study_system_label'],
                (string) $count,
            ];
        }

        if ($rows !== []) {
            $excelRows[] = [
                '',
                '',
                '',
                __('academic_reports.thesis_student_count.total_label'),
                (string) $totalCount,
            ];
        }

        return [
            'title' => __('academic_reports.thesis_student_count.toolbar_title'),
            'heading' => __('academic_reports.thesis_student_count.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'period_label' => $periodLabel,
                'unit_label' => $unitLabel,
            ],
            'rows' => $rows,
            'total_count' => $totalCount,
            'back_url' => FinalThesisTotalStudentsReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                __('academic_reports.thesis_student_count.columns.no'),
                __('academic_reports.thesis_student_count.columns.study_program'),
                __('academic_reports.thesis_student_count.columns.entry_year'),
                __('academic_reports.thesis_student_count.columns.study_system'),
                __('academic_reports.thesis_student_count.columns.student_count'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'jumlah-mahasiswa-tugas-akhir',
        ];
    }

    /**
     * 4. Build payload for Laporan > Tingkat Akhir > Bimbingan TA (rep-bimbinganta).
     * Returns 1 per-student guidance sheet with 6-item metadata, 5-column consultation log table, and Kaprodi signature.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisGuidanceReportData(array $filters): array
    {
        $reportType = strtolower(trim((string) ($filters['report_type'] ?? $filters['type'] ?? $filters['stage'] ?? 'proposal')));
        if (! in_array($reportType, ['proposal', 'thesis'], true)) {
            $reportType = 'proposal';
        }

        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null)
                ? trim((string) $filters['unit'])
                : (is_numeric($filters['study_program_id'] ?? null) && (int) $filters['study_program_id'] > 0
                    ? (string) (int) $filters['study_program_id']
                    : null));

        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : null);
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) ? (int) $filters['student_id'] : null;
        $studentQuery = filled($filters['student_query'] ?? null) ? trim((string) $filters['student_query']) : null;
        $advisorId = is_numeric($filters['advisor_id'] ?? null)
            ? (int) $filters['advisor_id']
            : (is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $unitKey !== null ? $this->resolveStudyProgramIdsFlexible($unitKey) : [];
        $items = [];
        $excelRows = [];

        $isProposal = $reportType === 'proposal';
        $reportTitle = $isProposal
            ? __('academic_reports.thesis_guidance.report_title_proposal')
            : __('academic_reports.thesis_guidance.report_title_thesis');
        $titleLabel = $isProposal
            ? __('academic_reports.thesis_guidance.meta.title_proposal')
            : __('academic_reports.thesis_guidance.meta.title_thesis');
        $statusLabelKey = $isProposal
            ? __('academic_reports.thesis_guidance.meta.status_proposal')
            : __('academic_reports.thesis_guidance.meta.status_thesis');

        if ($isProposal && Schema::hasTable('thesis_proposals') && Schema::hasTable('academic_students')) {
            $hasSupervisors = Schema::hasTable('thesis_proposal_supervisors');
            $hasSupervisions = Schema::hasTable('thesis_proposal_supervisions');
            $with = ['student.studyProgram'];
            if ($hasSupervisors) {
                $with[] = 'supervisors.lecturer';
            }
            if ($hasSupervisions) {
                $with[] = 'supervisions.lecturer';
            }

            $proposals = ThesisProposal::query()
                ->with($with)
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear, $studentId, $studentQuery): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($studentId !== null && $studentId > 0, static fn (Builder $q): Builder => $q->where('id', $studentId))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        })
                        ->when($studentQuery !== null, static function (Builder $q) use ($studentQuery): void {
                            $like = '%'.$studentQuery.'%';
                            $q->where(static function (Builder $match) use ($like): void {
                                $match->where('nim', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                            });
                        });
                })
                ->when($periodId !== null && $periodId > 0 && Schema::hasColumn('thesis_proposals', 'start_academic_period_id'), static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->when($hasSupervisors && $advisorId !== null && $advisorId > 0, static fn (Builder $q): Builder => $q->whereHas('supervisors', static fn (Builder $sq): Builder => $sq->where('employee_id', $advisorId)))
                ->orderByDesc('submission_date')
                ->orderBy('id')
                ->get();

            foreach ($proposals as $proposal) {
                $student = $proposal->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $program = $student->studyProgram;
                $signatory = $this->resolveProgramHeadSignatory($program, $kop);
                $programShortName = trim((string) ($program?->name ?? ''));
                $headTitle = __('academic_reports.thesis_guidance.head_title', [
                    'program' => $programShortName !== '' ? $programShortName : '-',
                ]);

                $advisors = [];
                if ($hasSupervisors) {
                    foreach ($proposal->supervisors as $sup) {
                        /** @var ThesisProposalSupervisor $sup */
                        $line = $this->formatAdvisorWithIdLine($sup->lecturer);
                        if ($line !== '-') {
                            $advisors[] = $line;
                        }
                    }
                }

                $logs = [];
                if ($hasSupervisions) {
                    foreach ($proposal->supervisions as $idx => $log) {
                        /** @var ThesisProposalSupervision $log */
                        $logRow = [
                            'no' => $idx + 1,
                            'advisor_name' => (string) ($log->lecturer?->full_name_with_titles ?? '-'),
                            'date_label' => $this->formatIndonesianDateOnly($log->supervision_date),
                            'topic' => trim((string) ($log->topic ?? '')) !== '' ? (string) $log->topic : '-',
                            'discussion' => trim((string) ($log->discussion ?? '')) !== '' ? (string) $log->discussion : '-',
                        ];
                        $logs[] = $logRow;

                        $excelRows[] = [
                            (string) (count($excelRows) + 1),
                            (string) $student->nim,
                            (string) $student->full_name,
                            (string) ($program?->formatted_name ?? '-'),
                            $this->sanitizeThesisPlainText($proposal->title),
                            $logRow['advisor_name'],
                            $logRow['date_label'],
                            $logRow['topic'],
                            $logRow['discussion'],
                        ];
                    }
                }

                $items[] = [
                    'report_title' => $reportTitle,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'title_label' => $titleLabel,
                    'title' => $this->sanitizeThesisPlainText($proposal->title),
                    'status_label_key' => $statusLabelKey,
                    'status' => ThesisProposalService::proposalStatusLabel((string) $proposal->status),
                    'study_program_name' => (string) ($program?->formatted_name ?? '-'),
                    'advisors' => $advisors,
                    'logs' => $logs,
                    'city' => $signatory['city'],
                    'print_date_label' => $signatory['print_date_label'],
                    'city_date_label' => $signatory['city_date_label'],
                    'head_title' => $headTitle,
                    'head_name' => $signatory['head_name'],
                    'head_id_label' => $signatory['head_id_label'],
                    'head_id_number' => $signatory['head_id_number'],
                    'signature_data_uri' => $signatory['signature_data_uri'],
                ];
            }
        } elseif (! $isProposal && Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasMembers = Schema::hasTable('final_thesis_members');
            $hasSupervisions = Schema::hasTable('final_thesis_supervisions');
            $with = ['student.studyProgram'];
            if ($hasMembers) {
                $with[] = 'advisors.lecturer';
            }
            if ($hasSupervisions) {
                $with[] = 'supervisions.lecturer';
            }

            $theses = FinalThesis::query()
                ->with($with)
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear, $studentId, $studentQuery): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($studentId !== null && $studentId > 0, static fn (Builder $q): Builder => $q->where('id', $studentId))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        })
                        ->when($studentQuery !== null, static function (Builder $q) use ($studentQuery): void {
                            $like = '%'.$studentQuery.'%';
                            $q->where(static function (Builder $match) use ($like): void {
                                $match->where('nim', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                            });
                        });
                })
                ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->when($hasMembers && $advisorId !== null && $advisorId > 0, static fn (Builder $q): Builder => $q->whereHas('advisors', static fn (Builder $sq): Builder => $sq->where('employee_id', $advisorId)))
                ->orderByDesc('start_date')
                ->orderBy('id')
                ->get();

            foreach ($theses as $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $program = $student->studyProgram;
                $signatory = $this->resolveProgramHeadSignatory($program, $kop);
                $programShortName = trim((string) ($program?->name ?? ''));
                $headTitle = __('academic_reports.thesis_guidance.head_title', [
                    'program' => $programShortName !== '' ? $programShortName : '-',
                ]);

                $advisors = [];
                if ($hasMembers) {
                    foreach ($thesis->advisors as $adv) {
                        /** @var FinalThesisMember $adv */
                        $line = $this->formatAdvisorWithIdLine($adv->lecturer);
                        if ($line !== '-') {
                            $advisors[] = $line;
                        }
                    }
                }

                $logs = [];
                if ($hasSupervisions) {
                    foreach ($thesis->supervisions as $idx => $log) {
                        /** @var FinalThesisSupervision $log */
                        $logRow = [
                            'no' => $idx + 1,
                            'advisor_name' => (string) ($log->lecturer?->full_name_with_titles ?? '-'),
                            'date_label' => $this->formatIndonesianDateOnly($log->supervision_date),
                            'topic' => trim((string) ($log->topic ?? '')) !== '' ? (string) $log->topic : '-',
                            'discussion' => trim((string) ($log->description ?? '')) !== '' ? (string) $log->description : '-',
                        ];
                        $logs[] = $logRow;

                        $excelRows[] = [
                            (string) (count($excelRows) + 1),
                            (string) $student->nim,
                            (string) $student->full_name,
                            (string) ($program?->formatted_name ?? '-'),
                            $this->sanitizeThesisPlainText($thesis->title),
                            $logRow['advisor_name'],
                            $logRow['date_label'],
                            $logRow['topic'],
                            $logRow['discussion'],
                        ];
                    }
                }

                $items[] = [
                    'report_title' => $reportTitle,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'title_label' => $titleLabel,
                    'title' => $this->sanitizeThesisPlainText($thesis->title),
                    'status_label_key' => $statusLabelKey,
                    'status' => FinalThesisService::statusLabel((string) $thesis->status),
                    'study_program_name' => (string) ($program?->formatted_name ?? '-'),
                    'advisors' => $advisors,
                    'logs' => $logs,
                    'city' => $signatory['city'],
                    'print_date_label' => $signatory['print_date_label'],
                    'city_date_label' => $signatory['city_date_label'],
                    'head_title' => $headTitle,
                    'head_name' => $signatory['head_name'],
                    'head_id_label' => $signatory['head_id_label'],
                    'head_id_number' => $signatory['head_id_number'],
                    'signature_data_uri' => $signatory['signature_data_uri'],
                ];
            }
        }

        return [
            'title' => __('academic_reports.thesis_guidance.toolbar_title'),
            'heading' => $reportTitle,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'items' => $items,
            'back_url' => FinalThesisSupervisionReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                __('academic_reports.thesis_guidance.columns.no'),
                __('academic_reports.thesis_guidance.meta.nim'),
                __('academic_reports.thesis_guidance.meta.name'),
                __('academic_reports.thesis_guidance.meta.study_program'),
                $titleLabel,
                __('academic_reports.thesis_guidance.columns.advisor'),
                __('academic_reports.thesis_guidance.columns.date'),
                __('academic_reports.thesis_guidance.columns.topic'),
                __('academic_reports.thesis_guidance.columns.discussion'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'bimbingan-tugas-akhir',
        ];
    }

    /**
     * 5. Build payload for Laporan > Tingkat Akhir > Rekap Mahasiswa Tugas Akhir (rep-mhsskripsi).
     * Returns 5-item metadata block and 6-column student list with study program level & stage.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisStudentRecapReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : null);
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $thesisType = filled($filters['thesis_type'] ?? null) ? trim((string) $filters['thesis_type']) : null;
        $thesisStage = filled($filters['thesis_stage'] ?? null)
            ? trim((string) $filters['thesis_stage'])
            : (filled($filters['stage'] ?? null) ? trim((string) $filters['stage']) : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $rows = [];
        $excelRows = [];

        if (Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $theses = FinalThesis::query()
                ->with(['student.studyProgram'])
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        });
                })
                ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->when($thesisType !== null && $thesisType !== '', static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
                ->when($thesisStage !== null && $thesisStage !== '', static fn (Builder $q): Builder => $q->where('current_stage_name', $thesisStage))
                ->orderBy('id')
                ->get();

            $sorted = $theses->sortBy(static fn (FinalThesis $t): string => (string) ($t->student?->nim ?? ''))->values();

            foreach ($sorted as $idx => $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $program = $student->studyProgram;
                $level = trim((string) ($program?->degree_level ?? ''));
                $prodiName = trim((string) ($program?->name ?? ''));
                $studyProgramLabel = ($level !== '' && $prodiName !== '')
                    ? "{$level} - {$prodiName}"
                    : ($program?->formatted_name ?? '-');
                $cohort = (string) ($student->cohort_year ?: $student->getCohortYear());
                $stageLabel = (string) ($thesis->current_stage_name ?: '-');
                $no = $idx + 1;

                $rows[] = [
                    'no' => $no,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'study_program_label' => $studyProgramLabel,
                    'entry_year' => $cohort,
                    'stage_label' => $stageLabel,
                ];

                $excelRows[] = [
                    (string) $no,
                    (string) $student->nim,
                    (string) $student->full_name,
                    $studyProgramLabel,
                    $cohort,
                    $stageLabel,
                ];
            }
        }

        return [
            'title' => __('academic_reports.thesis_student_recap.toolbar_title'),
            'heading' => __('academic_reports.thesis_student_recap.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'period_label' => $periodId !== null ? $this->resolvePeriodName($periodId) : __('academic_reports.common.all_label'),
                'unit_label' => $this->resolveUnitLabelFlexible($unitKey),
                'entry_year_label' => $entryYear ?: __('academic_reports.common.placeholders.all_cohorts'),
                'thesis_type_label' => $thesisType !== null
                    ? FinalThesisService::thesisTypeLabel($thesisType)
                    : __('academic_reports.common.all_label'),
                'thesis_stage_label' => $thesisStage ?: __('academic_reports.common.all_label'),
            ],
            'rows' => $rows,
            'back_url' => FinalThesisStudentRecapReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                __('academic_reports.thesis_student_recap.columns.no'),
                __('academic_reports.thesis_student_recap.columns.nim'),
                __('academic_reports.thesis_student_recap.columns.name'),
                __('academic_reports.thesis_student_recap.columns.study_program'),
                __('academic_reports.thesis_student_recap.columns.entry_year'),
                __('academic_reports.thesis_student_recap.columns.stage'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'rekap-mahasiswa-tugas-akhir',
        ];
    }

    /**
     * 6. Build payload for Laporan > Tingkat Akhir > Nilai Ujian Tugas Akhir (rep-nilaiujiskripsi).
     * Pre-computes sub_rows and rowspan values in pure PHP so Blade contains zero @php blocks.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisExamScoresReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $periodId = is_numeric($filters['start_academic_period_id'] ?? null)
            ? (int) $filters['start_academic_period_id']
            : (is_numeric($filters['academic_period_id'] ?? null)
                ? (int) $filters['academic_period_id']
                : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : null));
        $entryPeriod = filled($filters['entry_period'] ?? null) ? trim((string) $filters['entry_period']) : null;
        $stage = filled($filters['stage'] ?? null) ? trim((string) $filters['stage']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);

        $entries = [];
        $excelRows = [];

        if (Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasMembers = Schema::hasTable('final_thesis_members');
            $hasExams = Schema::hasTable('final_thesis_exams');
            $hasExamExaminers = Schema::hasTable('final_thesis_exam_examiners');
            $hasStageScores = Schema::hasTable('final_thesis_stage_scores');
            $hasPostponedCol = Schema::hasColumn('final_theses', 'is_postponed');
            $hasDelayedCol = Schema::hasColumn('final_theses', 'is_delayed');
            $hasPassedCol = Schema::hasColumn('final_theses', 'is_passed');

            $with = ['student.studyProgram', 'startAcademicPeriod'];
            if ($hasMembers) {
                $with[] = 'advisors.lecturer';
                $with[] = 'examiners.lecturer';
            }
            if ($hasExams) {
                $with[] = $hasExamExaminers ? 'exams.examExaminers.lecturer' : 'exams';
            }
            if ($hasStageScores) {
                $with[] = 'stageScores';
            }

            $theses = FinalThesis::query()
                ->with($with)
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryPeriod): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($entryPeriod !== null, static function (Builder $q) use ($entryPeriod): void {
                            $q->where(static function (Builder $ep) use ($entryPeriod): void {
                                $ep->where('entry_period_code', $entryPeriod)
                                    ->orWhere('entry_period_code', 'like', $entryPeriod.'%');
                                if (preg_match('/^(\d{4})/', $entryPeriod, $m) === 1) {
                                    $ep->orWhere('cohort_year', (int) $m[1]);
                                }
                            });
                        });
                })
                ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->when($stage !== null, static fn (Builder $q): Builder => $q->where('current_stage_name', $stage))
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->orderByDesc('submission_date')
                ->orderBy('id')
                ->get();

            $no = 1;
            foreach ($theses as $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $program = $student->studyProgram;
                $level = trim((string) ($program?->degree_level ?? ''));
                $prodiName = trim((string) ($program?->name ?? ''));
                $studyProgramLabel = ($level !== '' && $prodiName !== '')
                    ? "{$level} - {$prodiName}"
                    : ($program?->formatted_name ?? '-');
                $advisingPeriodCode = (string) ($thesis->startAcademicPeriod?->code ?: '-');
                $plainTitle = $this->sanitizeThesisPlainText($thesis->title);
                $stageScores = $hasStageScores ? $thesis->stageScores : collect();

                $examAttempts = $hasExams && $thesis->exams->isNotEmpty()
                    ? $thesis->exams->all()
                    : [null];

                foreach ($examAttempts as $attemptModel) {
                    /** @var FinalThesisExam|null $attemptModel */
                    $attemptNumber = $attemptModel instanceof FinalThesisExam
                        ? max(1, (int) $attemptModel->attempt_number)
                        : 1;
                    $examId = $attemptModel instanceof FinalThesisExam ? (int) $attemptModel->getKey() : null;
                    $stageLabel = $attemptModel instanceof FinalThesisExam && filled($attemptModel->stage_name)
                        ? (string) $attemptModel->stage_name
                        : (string) ($thesis->current_stage_name ?: '-');

                    // Resolve examiners list and per-examiner scores
                    $examinerList = [];
                    if ($attemptModel instanceof FinalThesisExam && $hasExamExaminers && $attemptModel->examExaminers->isNotEmpty()) {
                        foreach ($attemptModel->examExaminers as $ex) {
                            $emp = $ex->lecturer;
                            if (! $emp instanceof Employee && ! $emp instanceof Lecturer) {
                                continue;
                            }
                            $examinerList[] = [
                                'name' => (string) $emp->full_name_with_titles,
                                'score_label' => $this->resolveThesisScorerScoreLabel($stageScores, FinalThesisStageScore::ROLE_EXAMINER, (int) $emp->getKey(), $examId),
                            ];
                        }
                    } elseif ($hasMembers) {
                        foreach ($thesis->examiners as $ex) {
                            /** @var FinalThesisMember $ex */
                            $emp = $ex->lecturer;
                            if (! $emp instanceof Employee && ! $emp instanceof Lecturer) {
                                continue;
                            }
                            $examinerList[] = [
                                'name' => (string) $emp->full_name_with_titles,
                                'score_label' => $this->resolveThesisScorerScoreLabel($stageScores, FinalThesisStageScore::ROLE_EXAMINER, (int) $emp->getKey(), $examId),
                            ];
                        }
                    }

                    // Resolve supervisors list and per-supervisor scores
                    $supervisorList = [];
                    if ($hasMembers) {
                        foreach ($thesis->advisors->values() as $sIdx => $sup) {
                            /** @var FinalThesisMember $sup */
                            $emp = $sup->lecturer;
                            if (! $emp instanceof Employee && ! $emp instanceof Lecturer) {
                                continue;
                            }
                            $supervisorList[] = [
                                'label' => ($sIdx + 1).'. '.(string) $emp->full_name_with_titles,
                                'score_label' => $this->resolveThesisScorerScoreLabel($stageScores, FinalThesisStageScore::ROLE_SUPERVISOR, (int) $emp->getKey(), $examId),
                            ];
                        }
                    }

                    $rowSpan = max(1, count($examinerList), count($supervisorList));
                    $subRows = [];
                    for ($i = 0; $i < $rowSpan; $i++) {
                        $subRows[] = [
                            'is_first_row' => $i === 0,
                            'row_span' => $rowSpan,
                            'examiner_name' => $examinerList[$i]['name'] ?? '',
                            'examiner_score_label' => $examinerList[$i]['score_label'] ?? '',
                            'supervisor_label' => $supervisorList[$i]['label'] ?? '',
                            'supervisor_score_label' => $supervisorList[$i]['score_label'] ?? '',
                        ];
                    }

                    $finalScoreLabel = $thesis->final_score !== null
                        ? number_format((float) $thesis->final_score, 2, ',', '.')
                        : '';
                    $gradeLetter = filled($thesis->grade_letter) ? trim((string) $thesis->grade_letter) : '';

                    if ($hasPassedCol && $thesis->getAttribute('is_passed') !== null) {
                        $passedLabel = (bool) $thesis->getAttribute('is_passed')
                            ? __('academic_reports.common.yes')
                            : __('academic_reports.common.no');
                    } elseif ($thesis->final_score === null && $gradeLetter === '') {
                        $passedLabel = __('academic_reports.thesis_exam_scores.not_graded');
                    } elseif (in_array((string) $thesis->status, [FinalThesis::STATUS_FAILED, FinalThesis::STATUS_CANCELLED], true) || in_array(strtoupper($gradeLetter), ['D', 'E', 'F'], true)) {
                        $passedLabel = __('academic_reports.common.no');
                    } else {
                        $passedLabel = __('academic_reports.common.yes');
                    }

                    $isPostponed = ($hasPostponedCol && (bool) $thesis->getAttribute('is_postponed'))
                        || ($hasDelayedCol && (bool) $thesis->getAttribute('is_delayed'))
                        || in_array(strtolower((string) $thesis->status), ['postponed', 'delayed', 'tunda'], true);

                    $postponedLabel = $isPostponed
                        ? __('academic_reports.common.yes')
                        : __('academic_reports.common.no');

                    $examAttemptLabel = __('academic_reports.thesis_exam_scores.attempt_prefix', ['number' => $attemptNumber]);

                    $entries[] = [
                        'no' => $no,
                        'nim' => (string) $student->nim,
                        'name' => (string) $student->full_name,
                        'study_program_label' => $studyProgramLabel,
                        'stage_label' => $stageLabel,
                        'title' => $plainTitle,
                        'exam_attempt_label' => $examAttemptLabel,
                        'advising_period_code' => $advisingPeriodCode,
                        'final_score_label' => $finalScoreLabel,
                        'grade_letter' => $gradeLetter,
                        'passed_label' => $passedLabel,
                        'postponed_label' => $postponedLabel,
                        'sub_rows' => $subRows,
                    ];

                    $excelRows[] = [
                        (string) $no,
                        (string) $student->nim,
                        (string) $student->full_name,
                        $studyProgramLabel,
                        $stageLabel,
                        $plainTitle,
                        $examAttemptLabel,
                        $advisingPeriodCode,
                        implode('; ', array_column($examinerList, 'name')),
                        implode('; ', array_column($examinerList, 'score_label')),
                        implode('; ', array_column($supervisorList, 'label')),
                        implode('; ', array_column($supervisorList, 'score_label')),
                        $finalScoreLabel,
                        $gradeLetter,
                        $passedLabel,
                        $postponedLabel,
                    ];

                    $no++;
                }
            }
        }

        return [
            'title' => __('academic_reports.thesis_exam_scores.toolbar_title'),
            'heading' => __('academic_reports.thesis_exam_scores.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'unit_label' => $unitLabel,
            'unit_upper' => mb_strtoupper($unitLabel),
            'entries' => $entries,
            'back_url' => FinalThesisExamGradesReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                __('academic_reports.thesis_exam_scores.columns.no'),
                __('academic_reports.thesis_exam_scores.columns.nim'),
                __('academic_reports.thesis_exam_scores.columns.name'),
                __('academic_reports.thesis_exam_scores.columns.study_program'),
                __('academic_reports.thesis_exam_scores.columns.stage'),
                __('academic_reports.thesis_exam_scores.columns.title'),
                __('academic_reports.thesis_exam_scores.columns.exam_attempt'),
                __('academic_reports.thesis_exam_scores.columns.advising_period'),
                __('academic_reports.thesis_exam_scores.columns.examiner_name'),
                __('academic_reports.thesis_exam_scores.columns.score'),
                __('academic_reports.thesis_exam_scores.columns.supervisor_name'),
                __('academic_reports.thesis_exam_scores.columns.score'),
                __('academic_reports.thesis_exam_scores.columns.final_score'),
                __('academic_reports.thesis_exam_scores.columns.grade_letter'),
                __('academic_reports.thesis_exam_scores.columns.passed'),
                __('academic_reports.thesis_exam_scores.columns.postponed'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'nilai-ujian-tugas-akhir',
        ];
    }

    /**
     * Resolve formatted comma-decimal score for a scorer (examiner or supervisor) on a thesis exam.
     *
     * @param  Collection<int, FinalThesisStageScore>  $stageScores
     */
    private function resolveThesisScorerScoreLabel(Collection $stageScores, string $role, int $employeeId, ?int $examId): string
    {
        $matching = $stageScores->filter(static fn (FinalThesisStageScore $s): bool => $s->scorer_role === $role
            && (int) $s->employee_id === $employeeId
            && $s->score !== null);

        if ($matching->isEmpty()) {
            return '';
        }

        if ($examId !== null) {
            $examScoped = $matching->where('final_thesis_exam_id', $examId);
            if ($examScoped->isNotEmpty()) {
                $matching = $examScoped;
            }
        }

        $direct = $matching->firstWhere('component_key', FinalThesisStageScore::COMPONENT_KEY_DIRECT);
        if ($direct instanceof FinalThesisStageScore && $direct->score !== null) {
            return number_format((float) $direct->score, 2, ',', '.');
        }

        $avg = (float) $matching->avg('score');

        return number_format($avg, 2, ',', '.');
    }

    /**
     * 7. Build payload for Laporan > Tingkat Akhir > Daftar Wisuda / Yudisium (rep-daftarwisuda).
     * Groups per study program with fixed-width non-stretched photo data URI and 11-leaf-column layout.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGraduationYudisiumListData(array $filters): array
    {
        $yudisiumPeriodId = is_numeric($filters['yudisium_period_id'] ?? null) && (int) $filters['yudisium_period_id'] > 0
            ? (int) $filters['yudisium_period_id']
            : null;
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $isGraduationOnly = $this->resolveBooleanFilter($filters, 'is_graduation_only', 'graduation_only', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);
        $reportTitle = $isGraduationOnly
            ? __('academic_reports.graduation_yudisium_list.report_title_graduation')
            : __('academic_reports.graduation_yudisium_list.report_title_yudisium');

        $selectedPeriod = ($yudisiumPeriodId !== null && Schema::hasTable('yudisium_periods'))
            ? YudisiumPeriod::query()->with('academicPeriod')->find($yudisiumPeriodId)
            : null;
        $selectedPeriodLabel = $selectedPeriod instanceof YudisiumPeriod
            ? $selectedPeriod->display_label
            : __('academic_reports.common.all_label');

        $placeholderUri = $this->defaultPhotoPlaceholderDataUri();
        $grouped = [];

        if (Schema::hasTable('yudisium_applications') && Schema::hasTable('academic_students')) {
            $hasGradParticipantsTable = Schema::hasTable('graduation_participants');
            $hasGradFlagCol = Schema::hasColumn('yudisium_applications', 'is_graduation_participant');
            $hasStudentPhotoCol = Schema::hasColumn('academic_students', 'photo_path');
            $hasAppPhotoCol = Schema::hasColumn('yudisium_applications', 'photo_file_path');

            $query = YudisiumApplication::query()
                ->with(['student.studyProgram', 'yudisiumPeriod.academicPeriod'])
                ->where('is_participant', true)
                ->when($yudisiumPeriodId !== null, static fn (Builder $q): Builder => $q->where('yudisium_period_id', $yudisiumPeriodId))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds));
                });

            if ($isGraduationOnly) {
                $gradAppIds = [];
                $gradStudentIds = [];

                if ($hasGradParticipantsTable) {
                    $gradParticipants = GraduationParticipant::query()->get(['yudisium_application_id', 'student_id']);
                    foreach ($gradParticipants as $gp) {
                        if ($gp->yudisium_application_id !== null) {
                            $gradAppIds[] = (int) $gp->yudisium_application_id;
                        }
                        if ($gp->student_id !== null) {
                            $gradStudentIds[] = (int) $gp->student_id;
                        }
                    }
                }

                $query->where(static function (Builder $inner) use ($gradAppIds, $gradStudentIds, $hasGradFlagCol): void {
                    $applied = false;
                    if ($gradAppIds !== []) {
                        $inner->whereIn('id', array_values(array_unique($gradAppIds)));
                        $applied = true;
                    }
                    if ($gradStudentIds !== []) {
                        if ($applied) {
                            $inner->orWhereIn('student_id', array_values(array_unique($gradStudentIds)));
                        } else {
                            $inner->whereIn('student_id', array_values(array_unique($gradStudentIds)));
                            $applied = true;
                        }
                    }
                    if ($hasGradFlagCol) {
                        if ($applied) {
                            $inner->orWhere('is_graduation_participant', true);
                        } else {
                            $inner->where('is_graduation_participant', true);
                            $applied = true;
                        }
                    }
                    if (! $applied) {
                        $inner->whereRaw('1 = 0');
                    }
                });
            }

            $applications = $query->orderBy('id')->get()
                ->sortBy(static fn (YudisiumApplication $app): string => (string) ($app->student?->nim ?? ''))
                ->values();

            foreach ($applications as $app) {
                $student = $app->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $program = $student->studyProgram;
                $pid = (int) ($program?->getKey() ?? 0);
                $programLabel = (string) ($program?->formatted_name ?: ($program?->name ?: $unitLabel));

                if (! isset($grouped[$pid])) {
                    $grouped[$pid] = [
                        'study_program_label' => $programLabel,
                        'yudisium_period_label' => $selectedPeriodLabel,
                        'report_title' => $reportTitle,
                        'rows' => [],
                    ];
                }

                $yudPeriod = $app->yudisiumPeriod;
                $rowPeriodLabel = $yudPeriod instanceof YudisiumPeriod
                    ? (string) ($yudPeriod->name ?: $yudPeriod->code)
                    : '-';
                $yudDate = $yudPeriod?->yudisium_date ?? $app->graduation_date ?? $app->sk_date;
                $yudDateLabel = $this->formatIndonesianDateOnly($yudDate);

                $phone = trim((string) ($student->phone ?: ($student->mobile_phone ?? '')));
                $thesisTitle = $this->resolveStudentThesisTitle($student);
                $gpaVal = (float) ($student->gpa ?? 0.0);
                if ($gpaVal <= 0.0 && Schema::hasTable('student_semester_statuses')) {
                    $latestIpk = StudentSemesterStatus::query()
                        ->where('student_id', (int) $student->getKey())
                        ->orderByDesc('semester_number')
                        ->value('ipk');
                    $gpaVal = $latestIpk !== null ? (float) $latestIpk : 0.0;
                }
                $gpaLabel = number_format($gpaVal, 2, '.', '');

                $photoUri = null;
                if ($hasAppPhotoCol && filled($app->photo_file_path)) {
                    $photoUri = $this->encodePublicImageDataUri((string) $app->photo_file_path);
                }
                if ($photoUri === null && $hasStudentPhotoCol && filled($student->photo_path)) {
                    $photoUri = $this->encodePublicImageDataUri((string) $student->photo_path);
                }
                if ($photoUri === null) {
                    $photoUri = $placeholderUri;
                }

                $grouped[$pid]['rows'][] = [
                    'no' => count($grouped[$pid]['rows']) + 1,
                    'yudisium_period_label' => $rowPeriodLabel,
                    'yudisium_date_label' => $yudDateLabel,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'phone' => $phone !== '' ? $phone : '-',
                    'thesis_title' => $thesisTitle,
                    'gpa_label' => $gpaLabel,
                    'photo_data_uri' => $photoUri,
                ];
            }
        }

        if ($grouped === []) {
            $grouped[] = [
                'study_program_label' => $unitLabel,
                'yudisium_period_label' => $selectedPeriodLabel,
                'report_title' => $reportTitle,
                'rows' => [],
            ];
        }

        return [
            'title' => __('academic_reports.graduation_yudisium_list.toolbar_title'),
            'heading' => $reportTitle,
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'is_graduation_only' => $isGraduationOnly,
            'groups' => array_values($grouped),
            'back_url' => GraduationYudisiumListReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => $isGraduationOnly ? 'daftar-wisuda' : 'daftar-yudisium-wisuda',
        ];
    }

    /**
     * 8. Build payload for Laporan > Tingkat Akhir > Daftar Yudisium (rep-yudisium).
     * Returns 4-line header metadata and compact 14-column participant table (with PISN & pickup date).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildYudisiumParticipantsReportData(array $filters): array
    {
        $yudisiumPeriodId = is_numeric($filters['yudisium_period_id'] ?? null) && (int) $filters['yudisium_period_id'] > 0
            ? (int) $filters['yudisium_period_id']
            : null;
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $collectionStatus = is_string($filters['diploma_collection_status'] ?? null)
            ? trim($filters['diploma_collection_status'])
            : 'all';
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);

        $selectedPeriod = ($yudisiumPeriodId !== null && Schema::hasTable('yudisium_periods'))
            ? YudisiumPeriod::query()->with('academicPeriod')->find($yudisiumPeriodId)
            : null;
        $periodLabel = $selectedPeriod instanceof YudisiumPeriod
            ? $selectedPeriod->display_label
            : __('academic_reports.common.all_label');
        $cohortLabel = $entryYear !== null
            ? $entryYear
            : __('academic_reports.common.placeholders.all_cohorts');

        $rows = [];
        $excelRows = [];

        if (Schema::hasTable('yudisium_applications') && Schema::hasTable('academic_students')) {
            $query = YudisiumApplication::query()
                ->with(['student.studyProgram', 'yudisiumPeriod.academicPeriod'])
                ->where('is_participant', true)
                ->when($yudisiumPeriodId !== null, static fn (Builder $q): Builder => $q->where('yudisium_period_id', $yudisiumPeriodId))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        });
                });

            if ($collectionStatus === 'collected') {
                $query->where(static function (Builder $inner): void {
                    $inner->where('is_diploma_collected', true)
                        ->orWhereNotNull('diploma_collected_at');
                });
            } elseif ($collectionStatus === 'uncollected') {
                $query->where(static function (Builder $inner): void {
                    $inner->where('is_diploma_collected', false)
                        ->whereNull('diploma_collected_at');
                });
            }

            $applications = $query->orderBy('id')->get()
                ->sortBy(static fn (YudisiumApplication $app): string => (string) ($app->student?->nim ?? ''))
                ->values();

            foreach ($applications as $idx => $app) {
                $student = $app->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $gpaVal = (float) ($student->gpa ?? 0.0);
                if ($gpaVal <= 0.0 && Schema::hasTable('student_semester_statuses')) {
                    $latestIpk = StudentSemesterStatus::query()
                        ->where('student_id', (int) $student->getKey())
                        ->orderByDesc('semester_number')
                        ->value('ipk');
                    $gpaVal = $latestIpk !== null ? (float) $latestIpk : 0.0;
                }
                $gpaLabel = number_format($gpaVal, 2, '.', '');

                $predicateLabel = filled($app->graduation_predicate)
                    ? (string) $app->graduation_predicate
                    : match (true) {
                        $gpaVal >= 3.51 => 'Dengan Pujian',
                        $gpaVal >= 3.01 => 'Sangat Memuaskan',
                        $gpaVal >= 2.76 => 'Memuaskan',
                        default => '-',
                    };

                $no = $idx + 1;
                $row = [
                    'no' => $no,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'sk_date_label' => $this->formatIndonesianDateOnly($app->sk_date),
                    'sk_number' => filled($app->sk_number) ? (string) $app->sk_number : '-',
                    'diploma_date_label' => $this->formatIndonesianDateOnly($app->diploma_date),
                    'diploma_number' => filled($app->diploma_number) ? (string) $app->diploma_number : '-',
                    'transcript_date_label' => $this->formatIndonesianDateOnly($app->transcript_date),
                    'transcript_number' => filled($app->transcript_number) ? (string) $app->transcript_number : '-',
                    'exit_date_label' => $this->formatIndonesianDateOnly($app->graduation_date),
                    'gpa_label' => $gpaLabel,
                    'pisn' => filled($app->pisn_number) ? (string) $app->pisn_number : '-',
                    'diploma_pickup_date_label' => $this->formatIndonesianDateOnly($app->diploma_collected_at),
                    'predicate_label' => $predicateLabel,
                ];
                $rows[] = $row;

                $excelRows[] = [
                    (string) $no,
                    $row['nim'],
                    $row['name'],
                    $row['sk_date_label'],
                    $row['sk_number'],
                    $row['diploma_date_label'],
                    $row['diploma_number'],
                    $row['transcript_date_label'],
                    $row['transcript_number'],
                    $row['exit_date_label'],
                    $row['gpa_label'],
                    $row['pisn'],
                    $row['diploma_pickup_date_label'],
                    $row['predicate_label'],
                ];
            }
        }

        return [
            'title' => __('academic_reports.yudisium_participants.toolbar_title'),
            'heading' => __('academic_reports.yudisium_participants.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'unit_upper' => mb_strtoupper($unitLabel),
            'yudisium_period_label' => $periodLabel,
            'cohort_label' => $cohortLabel,
            'rows' => $rows,
            'back_url' => YudisiumListReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                __('academic_reports.yudisium_participants.columns.no'),
                __('academic_reports.yudisium_participants.columns.nim'),
                __('academic_reports.yudisium_participants.columns.name'),
                __('academic_reports.yudisium_participants.columns.sk_date'),
                __('academic_reports.yudisium_participants.columns.sk_number'),
                __('academic_reports.yudisium_participants.columns.diploma_date'),
                __('academic_reports.yudisium_participants.columns.diploma_number'),
                __('academic_reports.yudisium_participants.columns.transcript_date'),
                __('academic_reports.yudisium_participants.columns.transcript_number'),
                __('academic_reports.yudisium_participants.columns.exit_date'),
                __('academic_reports.yudisium_participants.columns.gpa'),
                __('academic_reports.yudisium_participants.columns.pisn'),
                __('academic_reports.yudisium_participants.columns.diploma_pickup_date'),
                __('academic_reports.yudisium_participants.columns.predicate'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'daftar-yudisium',
        ];
    }

    /**
     * Return graduation ceremony periods (Periode Wisuda) from graduation_periods
     * ordered descending by ID, with graceful fallback to yudisium_periods when absent.
     *
     * @return array<int, string>
     */
    public function getGraduationPeriodOptions(): array
    {
        if (Schema::hasTable('graduation_periods')) {
            return GraduationPeriod::query()
                ->with('academicPeriod')
                ->orderByDesc('id')
                ->get()
                ->mapWithKeys(static function (GraduationPeriod $period): array {
                    $label = trim((string) $period->name);
                    if ($period->academicPeriod !== null) {
                        $apName = trim((string) ($period->academicPeriod->name ?: $period->academicPeriod->code));
                        if ($apName !== '' && ! str_contains($label, $apName)) {
                            $label .= ' ('.$apName.')';
                        }
                    }

                    return [(int) $period->getKey() => $label !== '' ? $label : 'Wisuda #'.$period->getKey()];
                })
                ->all();
        }

        return $this->getYudisiumPeriodOptions();
    }

    /**
     * Return default (latest) graduation period ID from graduation_periods.
     */
    public function resolveDefaultGraduationPeriodId(): ?int
    {
        if (Schema::hasTable('graduation_periods')) {
            $latest = GraduationPeriod::query()->orderByDesc('id')->first();

            return $latest instanceof GraduationPeriod ? (int) $latest->getKey() : null;
        }

        return $this->resolveDefaultYudisiumPeriodId();
    }

    /**
     * Static Jenis Laporan options for Buku Wisuda.
     *
     * @return array<string, string>
     */
    public static function graduationBookReportTypeOptions(): array
    {
        return [
            'book' => __('academic_reports.graduation_book.report_types.book'),
            'photo' => __('academic_reports.graduation_book.report_types.photo'),
        ];
    }

    /**
     * Static Jumlah Mahasiswa per Halaman options for Buku Wisuda.
     *
     * @return array<int, string>
     */
    public static function graduationBookPerPageOptions(): array
    {
        $counts = [4, 6, 8, 9, 12];
        $options = [];
        foreach ($counts as $count) {
            $options[$count] = __('academic_reports.graduation_book.per_page_suffix', ['count' => $count]);
        }

        return $options;
    }

    /**
     * 9. Build payload for Laporan > Tingkat Akhir > Rekap Bimbingan TA (rep-rekappembimbingta).
     * Aggregates distinct advised final-project students per advisor lecturer ordered by
     * study_program_name ASC, lecturer_name ASC.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisAdvisorRecapReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : (filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);
        $cohortLabel = $entryYear !== null
            ? $entryYear
            : __('academic_reports.thesis_advisor_recap.all_cohorts_label');

        /** @var array<int, array{lecturer: Lecturer|Employee, student_ids: array<int, bool>, fallback_prodi: string}> $advisorMap */
        $advisorMap = [];

        if (Schema::hasTable('final_thesis_members') && Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $members = FinalThesisMember::query()
                ->with(['lecturer.homebaseProgram', 'finalThesis.student.studyProgram'])
                ->where('role', FinalThesisMember::ROLE_SUPERVISOR)
                ->whereHas('finalThesis', static function (Builder $thesisQ) use ($programIds, $entryYear): void {
                    $thesisQ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear): void {
                        $studentQ->withoutUnitScope()
                            ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                            ->when($programIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                            ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                                $yearInt = (int) $entryYear;
                                $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                    $yr->where('cohort_year', $yearInt)
                                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                                });
                            });
                    });
                })
                ->get();

            foreach ($members as $member) {
                $lecturer = $member->lecturer;
                $student = $member->finalThesis?->student;
                if (! $lecturer instanceof Lecturer || ! $student instanceof Student) {
                    continue;
                }

                $empId = (int) $lecturer->getKey();
                $studentId = (int) $student->getKey();
                if (! isset($advisorMap[$empId])) {
                    $advisorMap[$empId] = [
                        'lecturer' => $lecturer,
                        'student_ids' => [],
                        'fallback_prodi' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                    ];
                }
                $advisorMap[$empId]['student_ids'][$studentId] = true;
            }
        }

        // Legacy fallback union on academic_final_projects without double-counting the same (lecturer, student) pair
        if (Schema::hasTable('academic_final_projects') && Schema::hasTable('academic_students') && Schema::hasTable('academic_lecturers')) {
            $hasSup1 = Schema::hasColumn('academic_final_projects', 'supervisor_1_id');
            $hasSup2 = Schema::hasColumn('academic_final_projects', 'supervisor_2_id');
            $hasAdv = Schema::hasColumn('academic_final_projects', 'advisor_lecturer_id');

            if ($hasSup1 || $hasSup2 || $hasAdv) {
                $legacyProjects = FinalProject::query()
                    ->with(['student.studyProgram'])
                    ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear): void {
                        $studentQ->withoutUnitScope()
                            ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                            ->when($programIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                            ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                                $yearInt = (int) $entryYear;
                                $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                    $yr->where('cohort_year', $yearInt)
                                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                                });
                            });
                    })
                    ->get();

                $neededLecturerIds = [];
                $pairs = [];
                foreach ($legacyProjects as $proj) {
                    $student = $proj->student;
                    if (! $student instanceof Student) {
                        continue;
                    }
                    $candidateIds = [];
                    if ($hasSup1 && is_numeric($proj->getAttribute('supervisor_1_id'))) {
                        $candidateIds[] = (int) $proj->getAttribute('supervisor_1_id');
                    }
                    if ($hasSup2 && is_numeric($proj->getAttribute('supervisor_2_id'))) {
                        $candidateIds[] = (int) $proj->getAttribute('supervisor_2_id');
                    }
                    if ($hasAdv && is_numeric($proj->getAttribute('advisor_lecturer_id'))) {
                        $candidateIds[] = (int) $proj->getAttribute('advisor_lecturer_id');
                    }
                    foreach (array_unique($candidateIds) as $lid) {
                        if ($lid > 0) {
                            $neededLecturerIds[$lid] = true;
                            $pairs[] = [
                                'lecturer_id' => $lid,
                                'student_id' => (int) $student->getKey(),
                                'prodi' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                            ];
                        }
                    }
                }

                if ($neededLecturerIds !== []) {
                    $lecturersById = Lecturer::query()
                        ->withoutUnitScope()
                        ->with('homebaseProgram')
                        ->whereIn('id', array_keys($neededLecturerIds))
                        ->get()
                        ->keyBy('id');

                    foreach ($pairs as $pair) {
                        $lid = $pair['lecturer_id'];
                        $lecturer = $lecturersById->get($lid);
                        if (! $lecturer instanceof Lecturer) {
                            continue;
                        }
                        if (! isset($advisorMap[$lid])) {
                            $advisorMap[$lid] = [
                                'lecturer' => $lecturer,
                                'student_ids' => [],
                                'fallback_prodi' => $pair['prodi'],
                            ];
                        }
                        $advisorMap[$lid]['student_ids'][$pair['student_id']] = true;
                    }
                }
            }
        }

        $unsorted = [];
        foreach ($advisorMap as $entry) {
            /** @var Lecturer|Employee $lecturer */
            $lecturer = $entry['lecturer'];
            $homebase = $lecturer->homebaseProgram;
            $prodiName = $homebase instanceof StudyProgram
                ? (string) ($homebase->formatted_name ?: $homebase->name)
                : $entry['fallback_prodi'];
            $nip = filled($lecturer->nip)
                ? (string) $lecturer->nip
                : (filled($lecturer->nidn) ? (string) $lecturer->nidn : '-');
            $name = trim((string) $lecturer->full_name_with_titles);

            $unsorted[] = [
                'nip' => $nip,
                'name' => $name !== '' ? $name : (string) $lecturer->full_name,
                'study_program_name' => $prodiName !== '' ? $prodiName : '-',
                'student_count' => count($entry['student_ids']),
            ];
        }

        usort($unsorted, static function (array $a, array $b): int {
            $cmpProdi = strcasecmp($a['study_program_name'], $b['study_program_name']);
            if ($cmpProdi !== 0) {
                return $cmpProdi;
            }

            return strcasecmp($a['name'], $b['name']);
        });

        $rows = [];
        foreach ($unsorted as $idx => $item) {
            $rows[] = array_merge(['no' => $idx + 1], $item);
        }

        return [
            'title' => __('academic_reports.thesis_advisor_recap.toolbar_title'),
            'heading' => __('academic_reports.thesis_advisor_recap.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'unit_label' => $unitLabel,
                'cohort_label' => $cohortLabel,
            ],
            'rows' => $rows,
            'back_url' => ThesisAdvisorRecapReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rekap-pembimbing-ta',
        ];
    }

    /**
     * 10. Build payload for Laporan > Tingkat Akhir > Berita Acara TA (rep-beritaacarata).
     * Reuses FinalThesisExamAndGradeService stage scoring logic (with graceful average fallback
     * when no explicit stage composition is configured) and returns 1 page item per thesis exam.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisDefenseMinutesData(array $filters): array
    {
        $thesisType = filled($filters['thesis_type'] ?? null)
            ? trim((string) $filters['thesis_type'])
            : null;
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $periodId = is_numeric($filters['academic_period_id'] ?? $filters['period_id'] ?? null)
            ? (int) ($filters['academic_period_id'] ?? $filters['period_id'])
            : null;
        $examDate = filled($filters['exam_date'] ?? null) ? trim((string) $filters['exam_date']) : null;
        $startDate = filled($filters['start_date'] ?? null) ? trim((string) $filters['start_date']) : null;
        $endDate = filled($filters['end_date'] ?? null) ? trim((string) $filters['end_date']) : null;
        $stageFilter = filled($filters['stage'] ?? null) ? trim((string) $filters['stage']) : null;
        $studentQuery = filled($filters['student_query'] ?? null) ? trim((string) $filters['student_query']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $thesisId = is_numeric($filters['final_thesis_id'] ?? null) && (int) $filters['final_thesis_id'] > 0
            ? (int) $filters['final_thesis_id']
            : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);
        $city = trim((string) ($kop['city'] ?? ''));

        $items = [];
        $excelRows = [];

        if (Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasExamsTable = Schema::hasTable('final_thesis_exams');
            $hasCompositionsTable = Schema::hasTable('final_thesis_stage_compositions');
            $hasScoresTable = Schema::hasTable('final_thesis_stage_scores');

            $relations = ['student.studyProgram.faculty', 'student.entryPeriod', 'advisors.lecturer', 'examiners.lecturer'];
            if ($hasExamsTable) {
                $relations[] = 'exams.examExaminers.lecturer';
            }
            if ($hasCompositionsTable) {
                $relations[] = 'stageCompositions';
            }
            if ($hasScoresTable) {
                $relations[] = 'stageScores';
            }

            $theses = FinalThesis::query()
                ->with($relations)
                ->when($thesisId !== null, static fn (Builder $q): Builder => $q->where('id', $thesisId))
                ->when($thesisType !== null, static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear, $studentQuery, $studentId): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($programIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                        ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('id', $studentId))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        })
                        ->when($studentQuery !== null, static function (Builder $q) use ($studentQuery): void {
                            $like = '%'.$studentQuery.'%';
                            $q->where(static function (Builder $match) use ($like, $studentQuery): void {
                                $match->where('nim', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                                if (ctype_digit($studentQuery)) {
                                    $match->orWhere('id', (int) $studentQuery);
                                }
                            });
                        });
                })
                ->orderByDesc('exam_date')
                ->orderByDesc('id')
                ->get();

            /** @var FinalThesisExamAndGradeService $gradingService */
            $gradingService = app(FinalThesisExamAndGradeService::class);

            foreach ($theses as $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $exams = $hasExamsTable ? $thesis->exams : collect();
                $examEntries = [];

                if ($exams->isNotEmpty()) {
                    foreach ($exams as $exam) {
                        /** @var FinalThesisExam $exam */
                        $examCarbon = $exam->exam_date;
                        if ($examDate !== null && ($examCarbon === null || $examCarbon->toDateString() !== $examDate)) {
                            continue;
                        }
                        if ($startDate !== null && ($examCarbon === null || $examCarbon->toDateString() < $startDate)) {
                            continue;
                        }
                        if ($endDate !== null && ($examCarbon === null || $examCarbon->toDateString() > $endDate)) {
                            continue;
                        }
                        if ($stageFilter !== null && strcasecmp((string) $exam->stage_name, $stageFilter) !== 0) {
                            continue;
                        }
                        $examEntries[] = $exam;
                    }
                } else {
                    $fallbackDate = $thesis->exam_date;
                    $matchesDate = true;
                    if ($examDate !== null && ($fallbackDate === null || $fallbackDate->toDateString() !== $examDate)) {
                        $matchesDate = false;
                    }
                    if ($startDate !== null && ($fallbackDate === null || $fallbackDate->toDateString() < $startDate)) {
                        $matchesDate = false;
                    }
                    if ($endDate !== null && ($fallbackDate === null || $fallbackDate->toDateString() > $endDate)) {
                        $matchesDate = false;
                    }
                    if ($stageFilter !== null && strcasecmp((string) $thesis->current_stage_name, $stageFilter) !== 0) {
                        $matchesDate = false;
                    }
                    if ($matchesDate) {
                        $examEntries[] = null;
                    }
                }

                $rawType = $thesis->thesis_type instanceof BackedEnum ? (string) $thesis->thesis_type->value : (string) $thesis->thesis_type;
                $thesisTypeLabel = FinalThesisService::thesisTypeLabel($rawType);
                $plainTitle = $this->sanitizeThesisPlainText($thesis->title);
                $prodiFormatted = $this->formatStudentProgramCohortLabel($student);
                $studentLabel = sprintf('%s - %s', (string) $student->nim, (string) $student->full_name);

                $advisors = $thesis->advisors->values()->all();
                $stageScores = $hasScoresTable ? $thesis->stageScores : collect();
                $compositions = $hasCompositionsTable ? $thesis->stageCompositions : collect();

                foreach ($examEntries as $exam) {
                    $examCarbon = $exam instanceof FinalThesisExam ? $exam->exam_date : $thesis->exam_date;
                    $dayDateLabel = $examCarbon instanceof Carbon
                        ? sprintf('%s, %s', $this->formatIndonesianDayName((int) $examCarbon->dayOfWeekIso), $this->formatIndonesianDateOnly($examCarbon))
                        : '-';

                    if ($exam instanceof FinalThesisExam) {
                        $timeRange = $exam->time_range;
                        $stageLabel = trim((string) ($exam->stage_name ?: ($thesis->current_stage_name ?: 'Sidang Skripsi')));
                        $examinerModels = $exam->examExaminers->isNotEmpty()
                            ? $exam->examExaminers->values()->all()
                            : $thesis->examiners->values()->all();
                        $examId = (int) $exam->getKey();
                    } else {
                        $startStr = substr((string) ($thesis->exam_start_time ?? ''), 0, 5);
                        $endStr = substr((string) ($thesis->exam_end_time ?? ''), 0, 5);
                        $timeRange = ($startStr !== '' || $endStr !== '') ? trim($startStr.' - '.$endStr, ' -') : '-';
                        $stageLabel = trim((string) ($thesis->current_stage_name ?: 'Sidang Skripsi'));
                        $examinerModels = $thesis->examiners->values()->all();
                        $examId = null;
                    }

                    $scoringResult = $this->computeThesisDefenseScoreRows(
                        thesis: $thesis,
                        stageLabel: $stageLabel,
                        examId: $examId,
                        advisors: $advisors,
                        examiners: $examinerModels,
                        compositions: $compositions,
                        stageScores: $stageScores,
                        gradingService: $gradingService,
                    );

                    $signatureRows = [];
                    foreach ($advisors as $idx => $adv) {
                        $signatureRows[] = [
                            'role_title' => __('academic_reports.thesis_defense_minutes.roles.sig_supervisor', ['number' => $idx + 1]),
                            'lecturer_label' => $this->formatAdvisorWithIdLine($adv->lecturer),
                        ];
                    }
                    foreach ($examinerModels as $idx => $exm) {
                        $signatureRows[] = [
                            'role_title' => __('academic_reports.thesis_defense_minutes.roles.sig_examiner', ['number' => $idx + 1]),
                            'lecturer_label' => $this->formatAdvisorWithIdLine($exm->lecturer),
                        ];
                    }

                    $signatureDate = $examCarbon instanceof Carbon ? $examCarbon : now();
                    $sigDateLabel = $this->formatIndonesianDateOnly($signatureDate);

                    $items[] = [
                        'thesis_type_label' => $thesisTypeLabel,
                        'day_date_label' => $dayDateLabel,
                        'time_range' => $timeRange,
                        'student_label' => $studentLabel,
                        'program_cohort_label' => $prodiFormatted,
                        'title' => $plainTitle,
                        'stage_label' => $stageLabel,
                        'score_rows' => $scoringResult['score_rows'],
                        'stage_final_score_label' => $scoringResult['stage_final_score_label'],
                        'city' => $city !== '' ? $city : '-',
                        'signature_date_label' => $sigDateLabel,
                        'signature_rows' => $signatureRows,
                        'dotted_lines' => [1, 2, 3, 4],
                        'is_last' => false,
                    ];

                    $excelRows[] = [
                        (string) count($items),
                        (string) $student->nim,
                        (string) $student->full_name,
                        $prodiFormatted,
                        $thesisTypeLabel,
                        $stageLabel,
                        $plainTitle,
                        $dayDateLabel,
                        $timeRange,
                        $scoringResult['stage_final_score_label'],
                    ];
                }
            }
        }

        if ($items !== []) {
            $items[count($items) - 1]['is_last'] = true;
        }

        return [
            'title' => __('academic_reports.thesis_defense_minutes.toolbar_title'),
            'heading' => __('academic_reports.thesis_defense_minutes.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'unit_label' => $unitLabel,
                'thesis_type_label' => $thesisType !== null
                    ? FinalThesisService::thesisTypeLabel($thesisType)
                    : __('academic_reports.common.all_label'),
            ],
            'items' => $items,
            'back_url' => FinalThesisMinutesReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                'No',
                'NIM',
                'Nama Mahasiswa',
                'Program Studi / Angkatan',
                'Jenis TA',
                'Tahap Ujian',
                'Judul',
                'Hari / Tanggal',
                'Waktu',
                'Nilai Tahap',
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'berita-acara-tugas-akhir',
        ];
    }

    /**
     * Compute per-lecturer portion/score rows and Nilai Tahap for Berita Acara TA,
     * reusing FinalThesisStageComposition / FinalThesisExamAndGradeService when configured
     * and falling back to equal role weights (advisor avg & examiner avg) when unconfigured.
     *
     * @param  list<FinalThesisMember>  $advisors
     * @param  list<FinalThesisExamExaminer|FinalThesisMember>  $examiners
     * @param  Collection<int, FinalThesisStageComposition>  $compositions
     * @param  Collection<int, FinalThesisStageScore>  $stageScores
     * @return array{
     *     score_rows: list<array{role_label: string, lecturer_label: string, portion_label: string, score_label: string}>,
     *     stage_final_score_label: string
     * }
     */
    private function computeThesisDefenseScoreRows(
        FinalThesis $thesis,
        string $stageLabel,
        ?int $examId,
        array $advisors,
        array $examiners,
        Collection $compositions,
        Collection $stageScores,
        FinalThesisExamAndGradeService $gradingService,
    ): array {
        $stageSlug = Str::slug($stageLabel, '_');

        /** @var FinalThesisStageComposition|null $composition */
        $composition = $compositions->first(static fn (FinalThesisStageComposition $c): bool => strcasecmp((string) $c->stage_key, $stageLabel) === 0
            || strcasecmp((string) $c->stage_key, $stageSlug) === 0)
            ?? $compositions->firstWhere('stage_key', FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM)
            ?? $compositions->first();

        $hasAdvisors = $advisors !== [];
        $hasExaminers = $examiners !== [];

        $hasConfiguredWeights = $composition instanceof FinalThesisStageComposition
            && ((float) $composition->supervisor_role_weight + (float) $composition->examiner_role_weight) > 0.0;

        if ($hasConfiguredWeights) {
            $supRoleWeight = round((float) $composition->supervisor_role_weight, 2);
            $exmRoleWeight = round((float) $composition->examiner_role_weight, 2);
        } elseif ($hasAdvisors && $hasExaminers) {
            $supRoleWeight = 50.00;
            $exmRoleWeight = 50.00;
        } elseif ($hasAdvisors) {
            $supRoleWeight = 100.00;
            $exmRoleWeight = 0.00;
        } elseif ($hasExaminers) {
            $supRoleWeight = 0.00;
            $exmRoleWeight = 100.00;
        } else {
            $supRoleWeight = 0.00;
            $exmRoleWeight = 0.00;
        }

        $supIds = array_values(array_filter(array_map(static fn ($m): int => (int) ($m->employee_id ?? 0), $advisors)));
        $exmIds = array_values(array_filter(array_map(static fn ($m): int => (int) ($m->employee_id ?? 0), $examiners)));

        $supLecturerInputs = array_map(static fn (int $id, int $idx): array => [
            'employee_id' => $id,
            'slot' => $idx + 1,
            'role_label' => '',
            'name' => '',
            'nip' => '',
        ], $supIds, array_keys($supIds));

        $exmLecturerInputs = array_map(static fn (int $id, int $idx): array => [
            'employee_id' => $id,
            'slot' => $idx + 1,
            'role_label' => '',
            'name' => '',
            'nip' => '',
        ], $exmIds, array_keys($exmIds));

        $supPortions = $gradingService->resolveEffectivePortions($supLecturerInputs, $composition?->supervisor_portions);
        $exmPortions = $gradingService->resolveEffectivePortions($exmLecturerInputs, $composition?->examiner_portions);

        $supComponents = $hasConfiguredWeights ? $gradingService->normalizeComponentsList($composition->supervisor_components) : [];
        $exmComponents = $hasConfiguredWeights ? $gradingService->normalizeComponentsList($composition->examiner_components) : [];

        $scoreRows = [];
        $advisorScoredValues = [];
        $examinerScoredValues = [];
        $supWeightedRoleScore = 0.0;
        $exmWeightedRoleScore = 0.0;
        $anySupScored = false;
        $anyExmScored = false;

        foreach ($advisors as $idx => $adv) {
            $empId = (int) $adv->employee_id;
            $internalPortion = (float) ($supPortions[$empId] ?? 0.0);
            $effectivePortion = round(($supRoleWeight * $internalPortion) / 100.0, 2);

            $numericScore = $this->resolveThesisLecturerNumericScore(
                stageScores: $stageScores,
                role: FinalThesisStageScore::ROLE_SUPERVISOR,
                employeeId: $empId,
                examId: $examId,
                stageLabel: $stageLabel,
                stageSlug: $stageSlug,
                components: $supComponents,
            );

            if ($numericScore !== null) {
                $anySupScored = true;
                $advisorScoredValues[] = $numericScore;
                $supWeightedRoleScore += $numericScore * ($internalPortion / 100.0);
            }

            $scoreRows[] = [
                'role_label' => __('academic_reports.thesis_defense_minutes.roles.supervisor', ['number' => $idx + 1]),
                'lecturer_label' => $this->formatAdvisorWithIdLine($adv->lecturer),
                'portion_label' => number_format($effectivePortion, 2, ',', '.'),
                'score_label' => $numericScore !== null ? number_format($numericScore, 2, ',', '.') : '-',
            ];
        }

        foreach ($examiners as $idx => $exm) {
            $empId = (int) $exm->employee_id;
            $internalPortion = (float) ($exmPortions[$empId] ?? 0.0);
            $effectivePortion = round(($exmRoleWeight * $internalPortion) / 100.0, 2);

            $numericScore = $this->resolveThesisLecturerNumericScore(
                stageScores: $stageScores,
                role: FinalThesisStageScore::ROLE_EXAMINER,
                employeeId: $empId,
                examId: $examId,
                stageLabel: $stageLabel,
                stageSlug: $stageSlug,
                components: $exmComponents,
            );

            if ($numericScore !== null) {
                $anyExmScored = true;
                $examinerScoredValues[] = $numericScore;
                $exmWeightedRoleScore += $numericScore * ($internalPortion / 100.0);
            }

            $scoreRows[] = [
                'role_label' => __('academic_reports.thesis_defense_minutes.roles.examiner', ['number' => $idx + 1]),
                'lecturer_label' => $this->formatAdvisorWithIdLine($exm->lecturer),
                'portion_label' => number_format($effectivePortion, 2, ',', '.'),
                'score_label' => $numericScore !== null ? number_format($numericScore, 2, ',', '.') : '-',
            ];
        }

        $stageFinalScore = null;

        if ($hasConfiguredWeights && ($anySupScored || $anyExmScored)) {
            $supContribution = $anySupScored ? round($supWeightedRoleScore, 2) * ($supRoleWeight / 100.0) : 0.0;
            $exmContribution = $anyExmScored ? round($exmWeightedRoleScore, 2) * ($exmRoleWeight / 100.0) : 0.0;
            $stageFinalScore = round($supContribution + $exmContribution, 2);
        } elseif ($advisorScoredValues !== [] && $examinerScoredValues !== []) {
            $supAvg = array_sum($advisorScoredValues) / count($advisorScoredValues);
            $exmAvg = array_sum($examinerScoredValues) / count($examinerScoredValues);
            $stageFinalScore = round(($supAvg + $exmAvg) / 2.0, 2);
        } elseif ($advisorScoredValues !== []) {
            $stageFinalScore = round(array_sum($advisorScoredValues) / count($advisorScoredValues), 2);
        } elseif ($examinerScoredValues !== []) {
            $stageFinalScore = round(array_sum($examinerScoredValues) / count($examinerScoredValues), 2);
        } else {
            $stageGrades = is_array($thesis->stage_grades) ? $thesis->stage_grades : [];
            if (isset($stageGrades[$stageLabel]) && is_numeric($stageGrades[$stageLabel])) {
                $stageFinalScore = round((float) $stageGrades[$stageLabel], 2);
            } elseif ($thesis->final_score !== null) {
                $stageFinalScore = round((float) $thesis->final_score, 2);
            }
        }

        return [
            'score_rows' => $scoreRows,
            'stage_final_score_label' => $stageFinalScore !== null
                ? number_format($stageFinalScore, 2, ',', '.')
                : '-',
        ];
    }

    /**
     * Resolve a single lecturer's numeric score for a thesis defense stage/exam.
     *
     * @param  Collection<int, FinalThesisStageScore>  $stageScores
     * @param  list<array{no: int, element_id: int, name: string, weight: float, component_key: string, weight_formatted: string}>  $components
     */
    private function resolveThesisLecturerNumericScore(
        Collection $stageScores,
        string $role,
        int $employeeId,
        ?int $examId,
        string $stageLabel,
        string $stageSlug,
        array $components,
    ): ?float {
        $matching = $stageScores->filter(static fn (FinalThesisStageScore $s): bool => $s->scorer_role === $role
            && (int) $s->employee_id === $employeeId
            && $s->score !== null);

        if ($matching->isEmpty()) {
            return null;
        }

        if ($examId !== null) {
            $examScoped = $matching->where('final_thesis_exam_id', $examId);
            if ($examScoped->isNotEmpty()) {
                $matching = $examScoped;
            }
        }

        $stageScoped = $matching->filter(static fn (FinalThesisStageScore $s): bool => strcasecmp((string) $s->stage_key, $stageLabel) === 0
            || strcasecmp((string) $s->stage_key, $stageSlug) === 0
            || (string) $s->stage_key === FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM);

        if ($stageScoped->isNotEmpty()) {
            $matching = $stageScoped;
        }

        if ($components !== []) {
            $weightedSum = 0.0;
            $filled = 0;
            foreach ($components as $comp) {
                $row = $matching->firstWhere('component_key', (string) $comp['component_key']);
                if ($row instanceof FinalThesisStageScore && $row->score !== null) {
                    $weightedSum += ((float) $row->score) * (((float) $comp['weight']) / 100.0);
                    $filled++;
                }
            }
            if ($filled > 0) {
                return round($weightedSum, 2);
            }
        }

        $direct = $matching->firstWhere('component_key', FinalThesisStageScore::COMPONENT_KEY_DIRECT);
        if ($direct instanceof FinalThesisStageScore && $direct->score !== null) {
            return round((float) $direct->score, 2);
        }

        return round((float) $matching->avg('score'), 2);
    }

    /**
     * Format student "{degree_level} - {study_program} / {entry_year}" label safely.
     */
    private function formatStudentProgramCohortLabel(Student $student): string
    {
        $program = $student->studyProgram;
        $prodiName = $program instanceof StudyProgram
            ? (string) ($program->formatted_name ?: trim(implode(' - ', array_filter([(string) ($program->degree_level ?? ''), (string) $program->name]))))
            : '-';

        $entryYear = filled($student->cohort_year) ? (string) $student->cohort_year : '';
        if ($entryYear === '') {
            $code = (string) ($student->entry_period_code ?: ($student->entryPeriod?->code ?? ''));
            if (preg_match('/^(\d{4})/', $code, $matches) === 1) {
                $entryYear = $matches[1];
            }
        }

        return sprintf('%s / %s', $prodiName !== '' ? $prodiName : '-', $entryYear !== '' ? $entryYear : '-');
    }

    /**
     * 11. Build payload for Laporan > Tingkat Akhir > Berita Acara Proposal TA (rep-beritaacaraajuta).
     * Returns 1 page item per proposal exam (items 1..5, examiner signatures, no score table).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildProposalDefenseMinutesData(array $filters): array
    {
        $thesisType = filled($filters['thesis_type'] ?? null)
            ? trim((string) $filters['thesis_type'])
            : null;
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $examDate = filled($filters['exam_date'] ?? null) ? trim((string) $filters['exam_date']) : null;
        $startDate = filled($filters['start_date'] ?? null) ? trim((string) $filters['start_date']) : null;
        $endDate = filled($filters['end_date'] ?? null) ? trim((string) $filters['end_date']) : null;
        $studentQuery = filled($filters['student_query'] ?? null) ? trim((string) $filters['student_query']) : null;
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);
        $city = trim((string) ($kop['city'] ?? ''));

        $items = [];
        $excelRows = [];

        if (Schema::hasTable('thesis_proposals') && Schema::hasTable('academic_students')) {
            $hasProposalExams = Schema::hasTable('thesis_proposal_exams');
            $relations = ['student.studyProgram.faculty', 'student.entryPeriod', 'supervisors.lecturer'];
            if ($hasProposalExams) {
                $relations[] = 'exams.examExaminers.lecturer';
            }

            $proposals = ThesisProposal::query()
                ->with($relations)
                ->when($thesisType !== null, static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear, $studentQuery, $studentId): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($programIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                        ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('id', $studentId))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        })
                        ->when($studentQuery !== null, static function (Builder $q) use ($studentQuery): void {
                            $like = '%'.$studentQuery.'%';
                            $q->where(static function (Builder $match) use ($like, $studentQuery): void {
                                $match->where('nim', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                                if (ctype_digit($studentQuery)) {
                                    $match->orWhere('id', (int) $studentQuery);
                                }
                            });
                        });
                })
                ->orderByDesc('submission_date')
                ->orderByDesc('id')
                ->get();

            foreach ($proposals as $proposal) {
                $student = $proposal->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $exams = $hasProposalExams ? $proposal->exams : collect();
                $examEntries = [];

                if ($exams->isNotEmpty()) {
                    foreach ($exams as $exam) {
                        /** @var ThesisProposalExam $exam */
                        $examCarbon = $exam->exam_date;
                        if ($examDate !== null && ($examCarbon === null || $examCarbon->toDateString() !== $examDate)) {
                            continue;
                        }
                        if ($startDate !== null && ($examCarbon === null || $examCarbon->toDateString() < $startDate)) {
                            continue;
                        }
                        if ($endDate !== null && ($examCarbon === null || $examCarbon->toDateString() > $endDate)) {
                            continue;
                        }
                        $examEntries[] = $exam;
                    }
                } else {
                    $fallbackDate = $proposal->exam_date;
                    $matchesDate = true;
                    if ($examDate !== null && ($fallbackDate === null || $fallbackDate->toDateString() !== $examDate)) {
                        $matchesDate = false;
                    }
                    if ($startDate !== null && ($fallbackDate === null || $fallbackDate->toDateString() < $startDate)) {
                        $matchesDate = false;
                    }
                    if ($endDate !== null && ($fallbackDate === null || $fallbackDate->toDateString() > $endDate)) {
                        $matchesDate = false;
                    }
                    if ($matchesDate) {
                        $examEntries[] = null;
                    }
                }

                $rawType = $proposal->thesis_type instanceof BackedEnum ? (string) $proposal->thesis_type->value : (string) $proposal->thesis_type;
                $thesisTypeLabel = ThesisProposalService::thesisTypeLabel($rawType);
                $plainTitle = $this->sanitizeThesisPlainText($proposal->title);
                $prodiFormatted = $this->formatStudentProgramCohortLabel($student);
                $studentLabel = sprintf('%s - %s', (string) $student->nim, (string) $student->full_name);

                foreach ($examEntries as $exam) {
                    $examCarbon = $exam instanceof ThesisProposalExam ? $exam->exam_date : $proposal->exam_date;
                    $dayDateLabel = $examCarbon instanceof Carbon
                        ? sprintf('%s, %s', $this->formatIndonesianDayName((int) $examCarbon->dayOfWeekIso), $this->formatIndonesianDateOnly($examCarbon))
                        : '-';
                    $timeRange = $exam instanceof ThesisProposalExam ? $exam->time_range : '-';

                    $signatureRows = [];
                    if ($exam instanceof ThesisProposalExam && $exam->examExaminers->isNotEmpty()) {
                        foreach ($exam->examExaminers->values() as $idx => $examiner) {
                            $signatureRows[] = [
                                'role_title' => __('academic_reports.proposal_defense_minutes.roles.sig_examiner', ['number' => $idx + 1]),
                                'lecturer_label' => $this->formatAdvisorWithIdLine($examiner->lecturer),
                            ];
                        }
                    } else {
                        $signatureRows = [
                            [
                                'role_title' => __('academic_reports.proposal_defense_minutes.roles.sig_examiner', ['number' => 1]),
                                'lecturer_label' => '-',
                            ],
                            [
                                'role_title' => __('academic_reports.proposal_defense_minutes.roles.sig_examiner', ['number' => 2]),
                                'lecturer_label' => '-',
                            ],
                        ];
                    }

                    $signatureDate = $examCarbon instanceof Carbon ? $examCarbon : now();
                    $sigDateLabel = $this->formatIndonesianDateOnly($signatureDate);

                    $items[] = [
                        'thesis_type_label' => $thesisTypeLabel,
                        'day_date_label' => $dayDateLabel,
                        'time_range' => $timeRange,
                        'student_label' => $studentLabel,
                        'program_cohort_label' => $prodiFormatted,
                        'title' => $plainTitle,
                        'city' => $city !== '' ? $city : '-',
                        'signature_date_label' => $sigDateLabel,
                        'signature_rows' => $signatureRows,
                        'dotted_lines' => [1, 2, 3, 4],
                        'is_last' => false,
                    ];

                    $excelRows[] = [
                        (string) count($items),
                        (string) $student->nim,
                        (string) $student->full_name,
                        $prodiFormatted,
                        $thesisTypeLabel,
                        $plainTitle,
                        $dayDateLabel,
                        $timeRange,
                    ];
                }
            }
        }

        if ($items !== []) {
            $items[count($items) - 1]['is_last'] = true;
        }

        return [
            'title' => __('academic_reports.proposal_defense_minutes.toolbar_title'),
            'heading' => __('academic_reports.proposal_defense_minutes.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'unit_label' => $unitLabel,
                'thesis_type_label' => $thesisType !== null
                    ? ThesisProposalService::thesisTypeLabel($thesisType)
                    : __('academic_reports.common.all_label'),
            ],
            'items' => $items,
            'back_url' => ThesisProposalMinutesReportPage::getUrl([], panel: 'academic'),
            'excel_headers' => [
                'No',
                'NIM',
                'Nama Mahasiswa',
                'Program Studi / Angkatan',
                'Jenis TA',
                'Judul',
                'Hari / Tanggal',
                'Waktu',
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'berita-acara-proposal-ta',
        ];
    }

    /**
     * 12. Build payload for Laporan > Tingkat Akhir > Buku Wisuda (rep-bukuwisuda).
     * Pre-chunks participants by per_page into pages & DomPDF-safe table grid rows (zero @php in Blade).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGraduationBookReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $graduationPeriodId = is_numeric($filters['graduation_period_id'] ?? null) && (int) $filters['graduation_period_id'] > 0
            ? (int) $filters['graduation_period_id']
            : null;
        $reportType = in_array((string) ($filters['report_type'] ?? 'book'), ['book', 'photo'], true)
            ? (string) $filters['report_type']
            : 'book';
        $perPageRaw = is_numeric($filters['per_page'] ?? null) ? (int) $filters['per_page'] : 6;
        $perPage = in_array($perPageRaw, [4, 6, 8, 9, 12], true) ? $perPageRaw : 6;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);

        $periodLabel = __('academic_reports.common.all_label');
        if ($graduationPeriodId !== null && Schema::hasTable('graduation_periods')) {
            $gp = GraduationPeriod::query()->with('academicPeriod')->find($graduationPeriodId);
            if ($gp instanceof GraduationPeriod) {
                $periodLabel = trim((string) $gp->name);
            }
        }

        $reportHeading = $reportType === 'photo'
            ? __('academic_reports.graduation_book.report_title_photo')
            : __('academic_reports.graduation_book.report_title_book');

        $placeholderUri = $this->defaultPhotoPlaceholderDataUri();
        $participantsData = [];

        if (Schema::hasTable('graduation_participants') && Schema::hasTable('academic_students')) {
            $hasStudentPhotoCol = Schema::hasColumn('academic_students', 'photo_path');
            $hasAppPhotoCol = Schema::hasTable('yudisium_applications') && Schema::hasColumn('yudisium_applications', 'photo_file_path');

            $records = GraduationParticipant::query()
                ->with(['student.studyProgram.faculty', 'yudisiumApplication.yudisiumPeriod', 'graduationPeriod'])
                ->when($graduationPeriodId !== null, static fn (Builder $q): Builder => $q->where('graduation_period_id', $graduationPeriodId))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($programIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'));
                })
                ->orderBy('id')
                ->get()
                ->sortBy(static fn (GraduationParticipant $p): string => (string) ($p->student?->nim ?? ''))
                ->values();

            foreach ($records as $idx => $participant) {
                $student = $participant->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $app = $participant->yudisiumApplication;
                $program = $student->studyProgram;

                $birthPlace = trim((string) ($student->birth_place ?? ''));
                $birthDateCarbon = $student->birth_date instanceof Carbon
                    ? $student->birth_date
                    : (filled($student->birth_date) ? Carbon::parse((string) $student->birth_date) : null);
                $birthDateLabel = $birthDateCarbon instanceof Carbon ? $this->formatIndonesianDateOnly($birthDateCarbon) : '';
                $birthInfo = trim(implode(', ', array_filter([$birthPlace, $birthDateLabel])));

                $gpaVal = (float) ($student->gpa ?? 0.0);
                if ($gpaVal <= 0.0 && Schema::hasTable('student_semester_statuses')) {
                    $latestIpk = StudentSemesterStatus::query()
                        ->where('student_id', (int) $student->getKey())
                        ->orderByDesc('semester_number')
                        ->value('ipk');
                    $gpaVal = $latestIpk !== null ? (float) $latestIpk : 0.0;
                }
                $gpaLabel = number_format($gpaVal, 2, ',', '.');

                $predicateLabel = filled($app?->graduation_predicate)
                    ? (string) $app->graduation_predicate
                    : match (true) {
                        $gpaVal >= 3.51 => 'Dengan Pujian',
                        $gpaVal >= 3.01 => 'Sangat Memuaskan',
                        $gpaVal >= 2.76 => 'Memuaskan',
                        default => '-',
                    };

                $yudDate = $app?->yudisiumPeriod?->yudisium_date ?? $app?->graduation_date ?? $app?->sk_date;
                $yudDateLabel = $this->formatIndonesianDateOnly($yudDate);
                $thesisTitle = $this->resolveStudentThesisTitle($student);
                $phone = trim((string) ($student->phone ?: ($student->mobile_phone ?? '')));
                $email = trim((string) ($student->email ?? ''));

                $photoUri = null;
                if ($hasAppPhotoCol && filled($app?->photo_file_path)) {
                    $photoUri = $this->encodePublicImageDataUri((string) $app->photo_file_path);
                }
                if ($photoUri === null && $hasStudentPhotoCol && filled($student->photo_path)) {
                    $photoUri = $this->encodePublicImageDataUri((string) $student->photo_path);
                }
                if ($photoUri === null) {
                    $photoUri = $placeholderUri;
                }

                $participantsData[] = [
                    'is_empty' => false,
                    'no' => $idx + 1,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'birth_info' => $birthInfo !== '' ? $birthInfo : '-',
                    'study_program_label' => (string) ($program?->formatted_name ?: ($program?->name ?: '-')),
                    'faculty_name' => (string) ($program?->faculty?->name ?: '-'),
                    'gpa_label' => $gpaLabel,
                    'predicate_label' => $predicateLabel,
                    'yudisium_date_label' => $yudDateLabel,
                    'thesis_title' => $thesisTitle,
                    'phone' => $phone !== '' ? $phone : '-',
                    'email' => $email !== '' ? $email : '-',
                    'photo_data_uri' => $photoUri,
                ];
            }
        }

        $columnsPerRow = $reportType === 'photo' ? 3 : 2;
        $pages = [];
        $chunks = $participantsData !== [] ? array_chunk($participantsData, $perPage) : [];
        $totalPages = count($chunks);

        foreach ($chunks as $pageIdx => $chunk) {
            $gridRows = [];
            foreach (array_chunk($chunk, $columnsPerRow) as $rowCells) {
                while (count($rowCells) < $columnsPerRow) {
                    $rowCells[] = ['is_empty' => true];
                }
                $gridRows[] = $rowCells;
            }

            $pages[] = [
                'page_number' => $pageIdx + 1,
                'total_pages' => $totalPages,
                'is_last' => $pageIdx === $totalPages - 1,
                'participants' => $chunk,
                'grid_rows' => $gridRows,
            ];
        }

        return [
            'title' => __('academic_reports.graduation_book.toolbar_title'),
            'heading' => $reportHeading,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'report_type' => $reportType,
            'per_page' => $perPage,
            'meta' => [
                'study_program_label' => $unitLabel,
                'graduation_period_label' => $periodLabel,
            ],
            'pages' => $pages,
            'has_data' => $pages !== [],
            'back_url' => GraduationBookReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => $reportType === 'photo' ? 'foto-peserta-wisuda' : 'buku-wisuda',
        ];
    }

    /**
     * 13. Build payload for Laporan > Tingkat Akhir > Distribusi Dosen Tugas Akhir (rep-distgsakhir).
     * Counts distinct final-project assignments per lecturer within [start_date, end_date]
     * across 6 slot columns (Pembimbing 1/2/3 & Penguji 1/2/3).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisLecturerDistributionData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) && (int) $filters['lecturer_id'] > 0
            ? (int) $filters['lecturer_id']
            : null;
        $thesisStatus = filled($filters['thesis_status'] ?? null)
            ? trim((string) $filters['thesis_status'])
            : (filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null);
        $startDate = filled($filters['start_date'] ?? null) ? trim((string) $filters['start_date']) : now()->startOfYear()->toDateString();
        $endDate = filled($filters['end_date'] ?? null) ? trim((string) $filters['end_date']) : now()->toDateString();
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);

        $selectedLecturerLabel = '-';
        if ($lecturerId !== null && Schema::hasTable('academic_lecturers')) {
            $selectedLec = Lecturer::query()->withoutUnitScope()->find($lecturerId);
            if ($selectedLec instanceof Lecturer) {
                $selectedLecturerLabel = $this->formatAdvisorWithIdLine($selectedLec);
            }
        }

        $statusLabel = $thesisStatus !== null
            ? FinalThesisService::statusLabel($thesisStatus)
            : __('academic_reports.thesis_lecturer_distribution.meta.all_statuses');

        $startLabel = $this->formatIndonesianDateOnly(Carbon::parse($startDate));
        $endLabel = $this->formatIndonesianDateOnly(Carbon::parse($endDate));
        $dateRangeLabel = sprintf('%s s/d %s', $startLabel, $endLabel);

        /** @var array<int, array{name: string, label: string, sup: array<int, array<int, bool>>, ex: array<int, array<int, bool>>}> $distMap */
        $distMap = [];

        $registerLecturer = function (Lecturer|Employee $lecturer) use (&$distMap): int {
            $id = (int) $lecturer->getKey();
            if (! isset($distMap[$id])) {
                $distMap[$id] = [
                    'name' => trim((string) $lecturer->full_name_with_titles) ?: (string) $lecturer->full_name,
                    'label' => $this->formatAdvisorWithIdLine($lecturer),
                    'sup' => [1 => [], 2 => [], 3 => []],
                    'ex' => [1 => [], 2 => [], 3 => []],
                ];
            }

            return $id;
        };

        if (Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasExamsTable = Schema::hasTable('final_thesis_exams');
            $hasMembersTable = Schema::hasTable('final_thesis_members');
            $hasStartCol = Schema::hasColumn('final_theses', 'start_date');
            $hasSubCol = Schema::hasColumn('final_theses', 'submission_date');
            $hasExamCol = Schema::hasColumn('final_theses', 'exam_date');

            $relations = [];
            if ($hasMembersTable) {
                $relations[] = 'advisors.lecturer';
                $relations[] = 'examiners.lecturer';
            }
            if ($hasExamsTable) {
                $relations[] = 'exams.examExaminers.lecturer';
            }

            $theses = FinalThesis::query()
                ->with($relations)
                ->when($thesisStatus !== null, static fn (Builder $q): Builder => $q->where('status', $thesisStatus))
                ->whereHas('student', static function (Builder $studentQ) use ($programIds): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($programIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'));
                })
                ->where(static function (Builder $dateQ) use ($startDate, $endDate, $hasStartCol, $hasSubCol, $hasExamCol, $hasExamsTable): void {
                    $applied = false;
                    if ($hasStartCol) {
                        $dateQ->whereBetween('start_date', [$startDate, $endDate]);
                        $applied = true;
                    }
                    if ($hasSubCol) {
                        $applied
                            ? $dateQ->orWhereBetween('submission_date', [$startDate, $endDate])
                            : $dateQ->whereBetween('submission_date', [$startDate, $endDate]);
                        $applied = true;
                    }
                    if ($hasExamCol) {
                        $applied
                            ? $dateQ->orWhereBetween('exam_date', [$startDate, $endDate])
                            : $dateQ->whereBetween('exam_date', [$startDate, $endDate]);
                        $applied = true;
                    }
                    if ($hasExamsTable) {
                        $callback = static function (Builder $eq) use ($startDate, $endDate): void {
                            $eq->whereBetween('exam_date', [$startDate, $endDate]);
                        };
                        $applied ? $dateQ->orWhereHas('exams', $callback) : $dateQ->whereHas('exams', $callback);
                    }
                })
                ->get();

            foreach ($theses as $thesis) {
                $tid = (int) $thesis->getKey();

                if ($hasMembersTable) {
                    foreach ($thesis->advisors->values() as $idx => $adv) {
                        $lec = $adv->lecturer;
                        if (! $lec instanceof Lecturer) {
                            continue;
                        }
                        if ($lecturerId !== null && (int) $lec->getKey() !== $lecturerId) {
                            continue;
                        }
                        $slot = (int) ($adv->sort_order ?: ($idx + 1));
                        if ($slot >= 1 && $slot <= 3) {
                            $lid = $registerLecturer($lec);
                            $distMap[$lid]['sup'][$slot][$tid] = true;
                        }
                    }

                    foreach ($thesis->examiners->values() as $idx => $exm) {
                        $lec = $exm->lecturer;
                        if (! $lec instanceof Lecturer) {
                            continue;
                        }
                        if ($lecturerId !== null && (int) $lec->getKey() !== $lecturerId) {
                            continue;
                        }
                        $slot = (int) ($exm->sort_order ?: ($idx + 1));
                        if ($slot >= 1 && $slot <= 3) {
                            $lid = $registerLecturer($lec);
                            $distMap[$lid]['ex'][$slot][$tid] = true;
                        }
                    }
                }

                if ($hasExamsTable) {
                    foreach ($thesis->exams as $exam) {
                        foreach ($exam->examExaminers->values() as $idx => $exm) {
                            $lec = $exm->lecturer;
                            if (! $lec instanceof Lecturer) {
                                continue;
                            }
                            if ($lecturerId !== null && (int) $lec->getKey() !== $lecturerId) {
                                continue;
                            }
                            $slot = (int) ($exm->sort_order ?: ($idx + 1));
                            if ($slot >= 1 && $slot <= 3) {
                                $lid = $registerLecturer($lec);
                                $distMap[$lid]['ex'][$slot][$tid] = true;
                            }
                        }
                    }
                }
            }
        }

        $unsorted = array_values($distMap);
        usort($unsorted, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        $rows = [];
        foreach ($unsorted as $idx => $entry) {
            $rows[] = [
                'no' => $idx + 1,
                'lecturer_label' => $entry['label'],
                'sup_1' => count($entry['sup'][1]),
                'sup_2' => count($entry['sup'][2]),
                'sup_3' => count($entry['sup'][3]),
                'ex_1' => count($entry['ex'][1]),
                'ex_2' => count($entry['ex'][2]),
                'ex_3' => count($entry['ex'][3]),
            ];
        }

        return [
            'title' => __('academic_reports.thesis_lecturer_distribution.toolbar_title'),
            'heading' => __('academic_reports.thesis_lecturer_distribution.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'unit_upper' => mb_strtoupper($unitLabel),
                'lecturer_label' => $selectedLecturerLabel,
                'status_label' => $statusLabel,
                'date_range_label' => $dateRangeLabel,
            ],
            'rows' => $rows,
            'back_url' => ThesisLecturerDistributionReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'distribusi-dosen-tugas-akhir',
        ];
    }

    /**
     * 14. Build payload for Laporan > Tingkat Akhir > Nilai Uji Proposal Tugas Akhir (rep-nilaiproposalta).
     * Pre-computes sub_rows per proposal student for clean rowspan rendering (zero @php in Blade).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildProposalExamScoresReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : (filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);
        $cohortLabel = $entryYear !== null
            ? $entryYear
            : __('academic_reports.proposal_exam_scores.meta.all_cohorts');

        $students = [];

        if (Schema::hasTable('thesis_proposals') && Schema::hasTable('academic_students')) {
            $hasProposalExams = Schema::hasTable('thesis_proposal_exams');
            $hasProposalScores = Schema::hasTable('thesis_proposal_scores');

            $relations = ['student.studyProgram', 'supervisors.lecturer'];
            if ($hasProposalExams) {
                $relations[] = 'exams.examExaminers.lecturer';
            }
            if ($hasProposalScores) {
                $relations[] = 'scores.gradeComponent';
            }

            $proposals = ThesisProposal::query()
                ->with($relations)
                ->whereHas('student', static function (Builder $studentQ) use ($programIds, $entryYear): void {
                    $studentQ->withoutUnitScope()
                        ->when($programIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
                        ->when($programIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        });
                })
                ->orderBy('id')
                ->get()
                ->sortBy(static fn (ThesisProposal $p): string => (string) ($p->student?->nim ?? ''))
                ->values();

            foreach ($proposals as $idx => $proposal) {
                $student = $proposal->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $scores = $hasProposalScores ? $proposal->scores : collect();
                $latestExam = $hasProposalExams ? $proposal->exams->last() : null;
                $examId = $latestExam instanceof ThesisProposalExam ? (int) $latestExam->getKey() : null;

                $examinerRows = [];
                if ($latestExam instanceof ThesisProposalExam) {
                    foreach ($latestExam->examExaminers->values() as $exm) {
                        $lec = $exm->lecturer;
                        if (! $lec instanceof Lecturer) {
                            continue;
                        }
                        $examinerRows[] = [
                            'name' => $this->formatAdvisorWithIdLine($lec),
                            'score_label' => $this->resolveProposalScorerScoreLabel(
                                scores: $scores,
                                role: ThesisProposalScore::ROLE_EXAMINER,
                                employeeId: (int) $lec->getKey(),
                                examId: $examId,
                            ),
                        ];
                    }
                }

                $supervisorRows = [];
                foreach ($proposal->supervisors->values() as $sup) {
                    $lec = $sup->lecturer;
                    if (! $lec instanceof Lecturer) {
                        continue;
                    }
                    $supervisorRows[] = [
                        'name' => $this->formatAdvisorWithIdLine($lec),
                        'score_label' => $this->resolveProposalScorerScoreLabel(
                            scores: $scores,
                            role: ThesisProposalScore::ROLE_SUPERVISOR,
                            employeeId: (int) $lec->getKey(),
                            examId: null,
                        ),
                    ];
                }

                $rowSpan = max(1, count($examinerRows), count($supervisorRows));
                $subRows = [];

                for ($r = 0; $r < $rowSpan; $r++) {
                    $subRows[] = [
                        'is_first_row' => $r === 0,
                        'row_span' => $rowSpan,
                        'examiner_name' => $examinerRows[$r]['name'] ?? '',
                        'examiner_score_label' => $examinerRows[$r]['score_label'] ?? '',
                        'supervisor_name' => $supervisorRows[$r]['name'] ?? '',
                        'supervisor_score_label' => $supervisorRows[$r]['score_label'] ?? '',
                    ];
                }

                $students[] = [
                    'no' => $idx + 1,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'title' => $this->sanitizeThesisPlainText($proposal->title),
                    'sub_rows' => $subRows,
                ];
            }
        }

        return [
            'title' => __('academic_reports.proposal_exam_scores.toolbar_title'),
            'heading' => __('academic_reports.proposal_exam_scores.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'unit_label' => $unitLabel,
                'cohort_label' => $cohortLabel,
            ],
            'students' => $students,
            'has_data' => $students !== [],
            'back_url' => ProposalExamScoresReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'nilai-uji-proposal-tugas-akhir',
        ];
    }

    /**
     * Resolve comma-decimal score label for a proposal examiner or supervisor from ThesisProposalScore.
     *
     * @param  Collection<int, ThesisProposalScore>  $scores
     */
    private function resolveProposalScorerScoreLabel(
        Collection $scores,
        string $role,
        int $employeeId,
        ?int $examId,
    ): string {
        $matching = $scores->filter(static fn (ThesisProposalScore $s): bool => $s->scorer_role === $role
            && (int) $s->employee_id === $employeeId
            && $s->score !== null);

        if ($matching->isEmpty()) {
            return '';
        }

        if ($examId !== null) {
            $examScoped = $matching->where('thesis_proposal_exam_id', $examId);
            if ($examScoped->isNotEmpty()) {
                $matching = $examScoped;
            }
        }

        $totalWeight = 0.0;
        $weightedSum = 0.0;
        foreach ($matching as $row) {
            $weight = (float) ($row->gradeComponent?->weight ?? 0.0);
            if ($weight > 0.0) {
                $totalWeight += $weight;
                $weightedSum += ((float) $row->score) * ($weight / 100.0);
            }
        }

        if ($totalWeight > 0.0) {
            $finalScore = abs($totalWeight - 100.0) <= 0.01
                ? $weightedSum
                : ($weightedSum / ($totalWeight / 100.0));

            return number_format(round($finalScore, 2), 2, ',', '.');
        }

        return number_format(round((float) $matching->avg('score'), 2), 2, ',', '.');
    }

    /**
     * Return stage dropdown options for thesis or proposal requirement monitoring filters.
     *
     * @return array<int|string, string>
     */
    public function getThesisStageFilterOptions(string $scope = 'thesis'): array
    {
        $options = [];

        if ($scope === 'proposal') {
            if (Schema::hasTable('thesis_proposal_stages')) {
                foreach (ThesisProposalStage::query()->orderBy('sort_order')->orderBy('name')->get() as $stage) {
                    $name = trim((string) $stage->name);
                    if ($name !== '') {
                        $options[(int) $stage->getKey()] = $name;
                    }
                }
            }

            return $options;
        }

        if (Schema::hasTable('final_thesis_stages')) {
            foreach (FinalThesisStage::query()->orderBy('sort_order')->orderBy('name')->get() as $stage) {
                $name = trim((string) $stage->name);
                if ($name !== '') {
                    $options[(int) $stage->getKey()] = $name;
                }
            }
        }

        if ($options === [] && Schema::hasTable('final_theses')) {
            foreach (FinalThesis::query()
                ->whereNotNull('current_stage_name')
                ->where('current_stage_name', '!=', '')
                ->distinct()
                ->orderBy('current_stage_name')
                ->pluck('current_stage_name') as $name) {
                $trimmed = trim((string) $name);
                if ($trimmed !== '') {
                    $options[$trimmed] = $trimmed;
                }
            }
        }

        return $options;
    }

    /**
     * Format a Carbon date as zero-padded Indonesian long date (e.g. "01 Januari 2027"), or blank if null.
     */
    public function formatIndonesianLongDatePadded(?Carbon $date): string
    {
        if (! $date instanceof Carbon) {
            return '';
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $monthName = $months[$date->month] ?? $date->format('F');

        return sprintf('%02d %s %d', $date->day, $monthName, $date->year);
    }

    /**
     * 16. Build payload for Laporan > Tingkat Akhir > SK Penetapan Pembimbing (rep-skpembimbingta).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisAdvisorSkData(array $filters): array
    {
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $periodId = is_numeric($filters['academic_period_id'] ?? null) && (int) $filters['academic_period_id'] > 0
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) && (int) $filters['period_id'] > 0
                ? (int) $filters['period_id']
                : null);
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $skType = in_array((string) ($filters['sk_type'] ?? 'proposal'), ['proposal', 'thesis'], true)
            ? (string) $filters['sk_type']
            : 'proposal';
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $studentId === null ? $this->resolveStudyProgramIdsFlexible($unitKey) : [];

        $period = null;
        $periodUpper = '';
        if ($periodId !== null && Schema::hasTable('ref_academic_periods')) {
            $period = AcademicPeriod::query()->find($periodId);
            if ($period instanceof AcademicPeriod) {
                $periodUpper = mb_strtoupper(trim((string) $period->name));
            }
        }

        $headingPrefix = $skType === 'proposal'
            ? __('academic_reports.thesis_advisor_sk.heading_proposal')
            : __('academic_reports.thesis_advisor_sk.heading_thesis');
        $heading = trim($headingPrefix.($periodUpper !== '' ? ' '.$periodUpper : ''));

        $city = trim((string) ($kop['city'] ?? ''));
        if ($city === '') {
            $city = $this->resolveInstitutionCity((string) ($kop['address'] ?? ''));
        }
        $printDateLabel = $this->formatIndonesianLongDatePadded(Carbon::now());

        $items = [];

        if ($skType === 'proposal' && Schema::hasTable('thesis_proposals') && Schema::hasTable('academic_students')) {
            $hasSupervisorsTable = Schema::hasTable('thesis_proposal_supervisors');
            $relations = ['student.studyProgram'];
            if ($hasSupervisorsTable) {
                $relations[] = 'supervisors.lecturer';
            }

            $proposals = ThesisProposal::query()
                ->with($relations)
                ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('student_id', $studentId))
                ->when($studentId === null, static function (Builder $q) use ($programIds): void {
                    $q->whereHas('student', static function (Builder $sq) use ($programIds): void {
                        $sq->withoutUnitScope()
                            ->when($programIds !== [], static fn (Builder $b): Builder => $b->whereIn('study_program_id', $programIds))
                            ->when($programIds === [], static fn (Builder $b): Builder => $b->whereRaw('1 = 0'));
                    });
                })
                ->when($periodId !== null && Schema::hasColumn('thesis_proposals', 'start_academic_period_id'), static function (Builder $q) use ($periodId, $period): void {
                    $q->where(static function (Builder $pq) use ($periodId, $period): void {
                        $pq->where('start_academic_period_id', $periodId);
                        if ($period instanceof AcademicPeriod && $period->start_date !== null && $period->end_date !== null) {
                            $pq->orWhere(static function (Builder $dq) use ($period): void {
                                $dq->whereNull('start_academic_period_id')
                                    ->whereBetween('submission_date', [
                                        $period->start_date->toDateString(),
                                        $period->end_date->toDateString(),
                                    ]);
                            });
                        }
                    });
                })
                ->get()
                ->sortBy(static fn (ThesisProposal $p): string => (string) ($p->student?->nim ?? ''))
                ->values();

            foreach ($proposals as $proposal) {
                $student = $proposal->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $rows = [];
                if ($hasSupervisorsTable) {
                    foreach ($proposal->supervisors->values() as $idx => $sup) {
                        $lec = $sup->lecturer;
                        if (! $lec instanceof Lecturer) {
                            continue;
                        }
                        $rows[] = [
                            'no' => count($rows) + 1,
                            'nip' => (string) ($lec->nip ?: ($lec->nidn ?: '-')),
                            'lecturer_name' => trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name,
                            'advisor_order' => (int) ($sup->sort_order ?: ($idx + 1)),
                        ];
                    }
                }

                $items[] = [
                    'name' => (string) $student->full_name,
                    'nim' => (string) $student->nim,
                    'title' => $this->sanitizeThesisPlainText($proposal->title),
                    'unit_name' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                    'rows' => $rows,
                    'is_last' => false,
                ];
            }
        } elseif ($skType === 'thesis' && Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasMembersTable = Schema::hasTable('final_thesis_members');
            $relations = ['student.studyProgram'];
            if ($hasMembersTable) {
                $relations[] = 'advisors.lecturer';
            }

            $theses = FinalThesis::query()
                ->with($relations)
                ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('student_id', $studentId))
                ->when($studentId === null, static function (Builder $q) use ($programIds): void {
                    $q->whereHas('student', static function (Builder $sq) use ($programIds): void {
                        $sq->withoutUnitScope()
                            ->when($programIds !== [], static fn (Builder $b): Builder => $b->whereIn('study_program_id', $programIds))
                            ->when($programIds === [], static fn (Builder $b): Builder => $b->whereRaw('1 = 0'));
                    });
                })
                ->when($periodId !== null, static function (Builder $q) use ($periodId): void {
                    $hasStart = Schema::hasColumn('final_theses', 'start_academic_period_id');
                    $hasEnd = Schema::hasColumn('final_theses', 'end_academic_period_id');
                    if ($hasStart || $hasEnd) {
                        $q->where(static function (Builder $pq) use ($periodId, $hasStart, $hasEnd): void {
                            if ($hasStart) {
                                $pq->where('start_academic_period_id', $periodId);
                            }
                            if ($hasEnd) {
                                $hasStart
                                    ? $pq->orWhere('end_academic_period_id', $periodId)
                                    : $pq->where('end_academic_period_id', $periodId);
                            }
                        });
                    }
                })
                ->get()
                ->sortBy(static fn (FinalThesis $t): string => (string) ($t->student?->nim ?? ''))
                ->values();

            foreach ($theses as $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $rows = [];
                if ($hasMembersTable) {
                    foreach ($thesis->advisors->values() as $idx => $adv) {
                        $lec = $adv->lecturer;
                        if (! $lec instanceof Lecturer) {
                            continue;
                        }
                        $rows[] = [
                            'no' => count($rows) + 1,
                            'nip' => (string) ($lec->nip ?: ($lec->nidn ?: '-')),
                            'lecturer_name' => trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name,
                            'advisor_order' => (int) ($adv->sort_order ?: ($idx + 1)),
                        ];
                    }
                }

                $items[] = [
                    'name' => (string) $student->full_name,
                    'nim' => (string) $student->nim,
                    'title' => $this->sanitizeThesisPlainText($thesis->title),
                    'unit_name' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                    'rows' => $rows,
                    'is_last' => false,
                ];
            }
        }

        if ($items !== []) {
            $items[count($items) - 1]['is_last'] = true;
        }

        return [
            'title' => __('academic_reports.thesis_advisor_sk.toolbar_title'),
            'heading' => $heading,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'sk_type' => $skType,
            'items' => $items,
            'has_data' => $items !== [],
            'back_url' => ThesisAdvisorSkReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'sk-penetapan-pembimbing-'.$skType,
        ];
    }

    /**
     * 17. Build payload for Laporan > Tingkat Akhir > SK Penguji Tugas Akhir (rep-skpengujita).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisExaminerSkData(array $filters): array
    {
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $periodId = is_numeric($filters['academic_period_id'] ?? null) && (int) $filters['academic_period_id'] > 0
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) && (int) $filters['period_id'] > 0
                ? (int) $filters['period_id']
                : null);
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());
        $skType = in_array((string) ($filters['sk_type'] ?? 'proposal'), ['proposal', 'thesis'], true)
            ? (string) $filters['sk_type']
            : 'proposal';
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $programIds = $studentId === null ? $this->resolveStudyProgramIdsFlexible($unitKey) : [];

        $period = null;
        $periodUpper = '';
        if ($periodId !== null && Schema::hasTable('ref_academic_periods')) {
            $period = AcademicPeriod::query()->find($periodId);
            if ($period instanceof AcademicPeriod) {
                $periodUpper = mb_strtoupper(trim((string) $period->name));
            }
        }

        $headingPrefix = __('academic_reports.thesis_examiner_sk.heading');
        $heading = trim($headingPrefix.($periodUpper !== '' ? ' '.$periodUpper : ''));

        $city = trim((string) ($kop['city'] ?? ''));
        if ($city === '') {
            $city = $this->resolveInstitutionCity((string) ($kop['address'] ?? ''));
        }
        $printDateLabel = $this->formatIndonesianLongDatePadded(Carbon::now());

        $items = [];

        if ($skType === 'proposal' && Schema::hasTable('thesis_proposals') && Schema::hasTable('academic_students')) {
            $hasExamsTable = Schema::hasTable('thesis_proposal_exams');
            $hasExamExaminersTable = Schema::hasTable('thesis_proposal_exam_examiners');
            $relations = ['student.studyProgram'];
            if ($hasExamsTable && $hasExamExaminersTable) {
                $relations[] = 'exams.examExaminers.lecturer';
            }

            $proposals = ThesisProposal::query()
                ->with($relations)
                ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('student_id', $studentId))
                ->when($studentId === null, static function (Builder $q) use ($programIds): void {
                    $q->whereHas('student', static function (Builder $sq) use ($programIds): void {
                        $sq->withoutUnitScope()
                            ->when($programIds !== [], static fn (Builder $b): Builder => $b->whereIn('study_program_id', $programIds))
                            ->when($programIds === [], static fn (Builder $b): Builder => $b->whereRaw('1 = 0'));
                    });
                })
                ->when($periodId !== null && Schema::hasColumn('thesis_proposals', 'start_academic_period_id'), static function (Builder $q) use ($periodId, $period): void {
                    $q->where(static function (Builder $pq) use ($periodId, $period): void {
                        $pq->where('start_academic_period_id', $periodId);
                        if ($period instanceof AcademicPeriod && $period->start_date !== null && $period->end_date !== null) {
                            $pq->orWhere(static function (Builder $dq) use ($period): void {
                                $dq->whereNull('start_academic_period_id')
                                    ->whereBetween('submission_date', [
                                        $period->start_date->toDateString(),
                                        $period->end_date->toDateString(),
                                    ]);
                            });
                        }
                    });
                })
                ->get()
                ->sortBy(static fn (ThesisProposal $p): string => (string) ($p->student?->nim ?? ''))
                ->values();

            foreach ($proposals as $proposal) {
                $student = $proposal->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $rows = [];
                if ($hasExamsTable && $hasExamExaminersTable) {
                    foreach ($proposal->exams as $exam) {
                        $examDateCarbon = $exam->exam_date instanceof Carbon
                            ? $exam->exam_date
                            : (filled($exam->exam_date) ? Carbon::parse((string) $exam->exam_date) : null);
                        $examDateLabel = $this->formatIndonesianLongDatePadded($examDateCarbon);
                        $notesList = is_array($exam->examiner_notes) ? $exam->examiner_notes : [];

                        foreach ($exam->examExaminers->values() as $idx => $exm) {
                            $lec = $exm->lecturer;
                            if (! $lec instanceof Lecturer) {
                                continue;
                            }
                            $lecturerName = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                            $rows[] = [
                                'no' => count($rows) + 1,
                                'nip' => (string) ($lec->nip ?: ($lec->nidn ?: '-')),
                                'lecturer_name' => $lecturerName,
                                'examiner_order' => (int) ($exm->sort_order ?: ($idx + 1)),
                                'exam_date_label' => $examDateLabel,
                                'notes' => $this->resolveExaminerNoteText($notesList, (int) $lec->getKey(), $lecturerName),
                            ];
                        }
                    }
                }

                $items[] = [
                    'name' => (string) $student->full_name,
                    'nim' => (string) $student->nim,
                    'title' => $this->sanitizeThesisPlainText($proposal->title),
                    'unit_name' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                    'rows' => $rows,
                    'is_last' => false,
                ];
            }
        } elseif ($skType === 'thesis' && Schema::hasTable('final_theses') && Schema::hasTable('academic_students')) {
            $hasMembersTable = Schema::hasTable('final_thesis_members');
            $hasExamsTable = Schema::hasTable('final_thesis_exams');
            $hasExamExaminersTable = Schema::hasTable('final_thesis_exam_examiners');
            $relations = ['student.studyProgram'];
            if ($hasMembersTable) {
                $relations[] = 'examiners.lecturer';
            }
            if ($hasExamsTable && $hasExamExaminersTable) {
                $relations[] = 'exams.examExaminers.lecturer';
            }

            $theses = FinalThesis::query()
                ->with($relations)
                ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('student_id', $studentId))
                ->when($studentId === null, static function (Builder $q) use ($programIds): void {
                    $q->whereHas('student', static function (Builder $sq) use ($programIds): void {
                        $sq->withoutUnitScope()
                            ->when($programIds !== [], static fn (Builder $b): Builder => $b->whereIn('study_program_id', $programIds))
                            ->when($programIds === [], static fn (Builder $b): Builder => $b->whereRaw('1 = 0'));
                    });
                })
                ->when($periodId !== null, static function (Builder $q) use ($periodId): void {
                    $hasStart = Schema::hasColumn('final_theses', 'start_academic_period_id');
                    $hasEnd = Schema::hasColumn('final_theses', 'end_academic_period_id');
                    if ($hasStart || $hasEnd) {
                        $q->where(static function (Builder $pq) use ($periodId, $hasStart, $hasEnd): void {
                            if ($hasStart) {
                                $pq->where('start_academic_period_id', $periodId);
                            }
                            if ($hasEnd) {
                                $hasStart
                                    ? $pq->orWhere('end_academic_period_id', $periodId)
                                    : $pq->where('end_academic_period_id', $periodId);
                            }
                        });
                    }
                })
                ->get()
                ->sortBy(static fn (FinalThesis $t): string => (string) ($t->student?->nim ?? ''))
                ->values();

            foreach ($theses as $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $rows = [];
                $seenLecturerIds = [];

                if ($hasExamsTable && $hasExamExaminersTable) {
                    foreach ($thesis->exams as $exam) {
                        $examDateCarbon = $exam->exam_date instanceof Carbon
                            ? $exam->exam_date
                            : (filled($exam->exam_date) ? Carbon::parse((string) $exam->exam_date) : null);
                        $examDateLabel = $this->formatIndonesianLongDatePadded($examDateCarbon);
                        $notesList = is_array($exam->examiner_notes) ? $exam->examiner_notes : [];

                        foreach ($exam->examExaminers->values() as $idx => $exm) {
                            $lec = $exm->lecturer;
                            if (! $lec instanceof Lecturer) {
                                continue;
                            }
                            $lecturerName = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                            $seenLecturerIds[(int) $lec->getKey()] = true;
                            $rows[] = [
                                'no' => count($rows) + 1,
                                'nip' => (string) ($lec->nip ?: ($lec->nidn ?: '-')),
                                'lecturer_name' => $lecturerName,
                                'examiner_order' => (int) ($exm->sort_order ?: ($idx + 1)),
                                'exam_date_label' => $examDateLabel,
                                'notes' => $this->resolveExaminerNoteText($notesList, (int) $lec->getKey(), $lecturerName),
                            ];
                        }
                    }
                }

                if ($hasMembersTable) {
                    $thesisExamDateCarbon = $thesis->exam_date instanceof Carbon
                        ? $thesis->exam_date
                        : (filled($thesis->exam_date) ? Carbon::parse((string) $thesis->exam_date) : null);
                    $thesisExamDateLabel = $this->formatIndonesianLongDatePadded($thesisExamDateCarbon);

                    foreach ($thesis->examiners->values() as $idx => $exm) {
                        $lec = $exm->lecturer;
                        if (! $lec instanceof Lecturer || isset($seenLecturerIds[(int) $lec->getKey()])) {
                            continue;
                        }
                        $lecturerName = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                        $rows[] = [
                            'no' => count($rows) + 1,
                            'nip' => (string) ($lec->nip ?: ($lec->nidn ?: '-')),
                            'lecturer_name' => $lecturerName,
                            'examiner_order' => (int) ($exm->sort_order ?: ($idx + 1)),
                            'exam_date_label' => $thesisExamDateLabel,
                            'notes' => '',
                        ];
                    }
                }

                $items[] = [
                    'name' => (string) $student->full_name,
                    'nim' => (string) $student->nim,
                    'title' => $this->sanitizeThesisPlainText($thesis->title),
                    'unit_name' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                    'rows' => $rows,
                    'is_last' => false,
                ];
            }
        }

        if ($items !== []) {
            $items[count($items) - 1]['is_last'] = true;
        }

        return [
            'title' => __('academic_reports.thesis_examiner_sk.toolbar_title'),
            'heading' => $heading,
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'sk_type' => $skType,
            'items' => $items,
            'has_data' => $items !== [],
            'back_url' => ThesisExaminerSkReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'sk-penetapan-penguji-'.$skType,
        ];
    }

    /**
     * 18 & 19. Shared builder for:
     * - Monitoring Syarat dan Validasi Syarat TA ($scope = 'thesis', rep-monitoringsyaratta)
     * - Monitoring Syarat Validasi Proposal Tugas Akhir ($scope = 'proposal', rep-monitoringproposalta)
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildThesisRequirementMonitoringData(array $filters, string $scope = 'thesis'): array
    {
        $isProposal = $scope === 'proposal';
        $allLabel = __('academic_reports.thesis_requirement_monitoring.meta.all');

        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;

        $startPeriodIds = [];
        if (! $isProposal && isset($filters['start_period_ids'])) {
            $rawPeriods = is_array($filters['start_period_ids'])
                ? $filters['start_period_ids']
                : [$filters['start_period_ids']];
            $startPeriodIds = array_values(array_slice(
                array_unique(array_filter(array_map('intval', $rawPeriods), static fn (int $id): bool => $id > 0)),
                0,
                2,
            ));
        }

        $studyProgramIds = [];
        if (isset($filters['study_program_ids'])) {
            $rawPrograms = is_array($filters['study_program_ids'])
                ? $filters['study_program_ids']
                : [$filters['study_program_ids']];
            $studyProgramIds = array_values(array_unique(array_filter(
                array_map('intval', $rawPrograms),
                static fn (int $id): bool => $id > 0,
            )));
        }

        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : (filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null);

        $requirementStatusRaw = strtolower(trim((string) ($filters['requirement_status'] ?? 'all')));
        $requirementStatus = in_array($requirementStatusRaw, ['complete', 'incomplete'], true)
            ? $requirementStatusRaw
            : 'all';

        $thesisType = filled($filters['thesis_type'] ?? null) ? trim((string) $filters['thesis_type']) : null;
        $thesisStatus = filled($filters['thesis_status'] ?? null) ? trim((string) $filters['thesis_status']) : null;
        $stageFilterRaw = filled($filters['stage_id'] ?? null) ? trim((string) $filters['stage_id']) : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();

        // Resolve human-readable meta labels
        $startPeriodLabel = $allLabel;
        if (! $isProposal && $startPeriodIds !== [] && Schema::hasTable('ref_academic_periods')) {
            $names = AcademicPeriod::query()
                ->whereIn('id', $startPeriodIds)
                ->orderByDesc('code')
                ->pluck('name')
                ->map(static fn (mixed $v): string => trim((string) $v))
                ->filter()
                ->all();
            if ($names !== []) {
                $startPeriodLabel = implode(', ', $names);
            }
        }

        $studyProgramLabel = $allLabel;
        if ($studyProgramIds !== [] && Schema::hasTable('ref_study_programs')) {
            $names = StudyProgram::query()
                ->whereIn('id', $studyProgramIds)
                ->orderBy('degree_level')
                ->orderBy('name')
                ->get()
                ->map(static fn (StudyProgram $p): string => (string) ($p->formatted_name ?: $p->name))
                ->all();
            if ($names !== []) {
                $studyProgramLabel = implode(', ', $names);
            }
        }

        $entryYearLabel = $entryYear !== null ? $entryYear : $allLabel;

        $statusLabel = $allLabel;
        if ($thesisStatus !== null) {
            $statusLabel = $isProposal
                ? ThesisProposalService::proposalStatusLabel($thesisStatus)
                : FinalThesisService::statusLabel($thesisStatus);
        }

        $requirementStatusLabel = match ($requirementStatus) {
            'complete' => __('academic_reports.thesis_requirement_monitoring.requirement_statuses.complete'),
            'incomplete' => __('academic_reports.thesis_requirement_monitoring.requirement_statuses.incomplete'),
            default => $allLabel,
        };

        $thesisTypeLabel = $allLabel;
        if ($thesisType !== null) {
            $thesisTypeLabel = $isProposal
                ? ThesisProposalService::thesisTypeLabel($thesisType)
                : FinalThesisService::thesisTypeLabel($thesisType);
        }

        $stageFilterId = null;
        $stageFilterName = null;
        if ($stageFilterRaw !== null) {
            if ($isProposal && Schema::hasTable('thesis_proposal_stages')) {
                $stage = is_numeric($stageFilterRaw)
                    ? ThesisProposalStage::query()->find((int) $stageFilterRaw)
                    : ThesisProposalStage::query()->where('name', $stageFilterRaw)->first();
                if ($stage instanceof ThesisProposalStage) {
                    $stageFilterId = (int) $stage->getKey();
                    $stageFilterName = trim((string) $stage->name);
                } else {
                    $stageFilterName = $stageFilterRaw;
                }
            } elseif (! $isProposal && Schema::hasTable('final_thesis_stages')) {
                $stage = is_numeric($stageFilterRaw)
                    ? FinalThesisStage::query()->find((int) $stageFilterRaw)
                    : FinalThesisStage::query()->where('name', $stageFilterRaw)->first();
                if ($stage instanceof FinalThesisStage) {
                    $stageFilterId = (int) $stage->getKey();
                    $stageFilterName = trim((string) $stage->name);
                } else {
                    $stageFilterName = $stageFilterRaw;
                }
            } else {
                $stageFilterName = $stageFilterRaw;
            }
        }
        $stageLabel = $stageFilterName !== null ? $stageFilterName : $allLabel;

        $rows = $isProposal
            ? $this->collectProposalRequirementMonitoringRows(
                studentId: $studentId,
                studyProgramIds: $studyProgramIds,
                entryYear: $entryYear,
                requirementStatus: $requirementStatus,
                thesisType: $thesisType,
                thesisStatus: $thesisStatus,
                stageFilterId: $stageFilterId,
                stageFilterName: $stageFilterName,
            )
            : $this->collectFinalThesisRequirementMonitoringRows(
                studentId: $studentId,
                startPeriodIds: $startPeriodIds,
                studyProgramIds: $studyProgramIds,
                entryYear: $entryYear,
                requirementStatus: $requirementStatus,
                thesisType: $thesisType,
                thesisStatus: $thesisStatus,
                stageFilterName: $stageFilterName,
            );

        $reportTitle = $isProposal
            ? __('academic_reports.proposal_requirement_monitoring.report_title')
            : __('academic_reports.thesis_requirement_monitoring.report_title');

        return [
            'title' => $isProposal
                ? __('academic_reports.proposal_requirement_monitoring.toolbar_title')
                : __('academic_reports.thesis_requirement_monitoring.toolbar_title'),
            'report_title' => $reportTitle,
            'heading' => $reportTitle,
            'scope' => $scope,
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'meta' => [
                'start_period_label' => $startPeriodLabel,
                'study_program_label' => $studyProgramLabel,
                'entry_year_label' => $entryYearLabel,
                'status_label' => $statusLabel,
                'status_meta_heading' => $isProposal
                    ? __('academic_reports.thesis_requirement_monitoring.meta.status_proposal')
                    : __('academic_reports.thesis_requirement_monitoring.meta.status_thesis'),
                'requirement_status_label' => $requirementStatusLabel,
                'thesis_type_label' => $thesisTypeLabel,
                'stage_label' => $stageLabel,
            ],
            'rows' => $rows,
            'has_data' => $rows !== [],
            'back_url' => $isProposal
                ? ProposalRequirementMonitoringReportPage::getUrl([], panel: 'academic')
                : ThesisRequirementMonitoringReportPage::getUrl([], panel: 'academic'),
            'back_label' => __('academic_reports.thesis_requirement_monitoring.back_to_list'),
            'filename_slug' => $isProposal
                ? 'monitoring-syarat-validasi-proposal-ta'
                : 'monitoring-syarat-validasi-ta',
        ];
    }

    /**
     * Collect and evaluate monitoring rows for FinalThesis records.
     *
     * @param  list<int>  $startPeriodIds
     * @param  list<int>  $studyProgramIds
     * @return list<array<string, mixed>>
     */
    private function collectFinalThesisRequirementMonitoringRows(
        ?int $studentId,
        array $startPeriodIds,
        array $studyProgramIds,
        ?string $entryYear,
        string $requirementStatus,
        ?string $thesisType,
        ?string $thesisStatus,
        ?string $stageFilterName,
    ): array {
        if (! Schema::hasTable('final_theses') || ! Schema::hasTable('academic_students')) {
            return [];
        }

        $hasMembers = Schema::hasTable('final_thesis_members');
        $hasExams = Schema::hasTable('final_thesis_exams');
        $hasExamExaminers = Schema::hasTable('final_thesis_exam_examiners');
        $hasExamReqs = Schema::hasTable('final_thesis_exam_requirements');
        $hasReqChecks = Schema::hasTable('final_thesis_requirement_checks');
        $hasStageRules = Schema::hasTable('final_thesis_stage_rules')
            && Schema::hasTable('final_thesis_stage_rule_items')
            && Schema::hasTable('final_thesis_stage_rule_requirements')
            && Schema::hasTable('final_thesis_stages');

        $relations = ['student.studyProgram', 'startAcademicPeriod', 'endAcademicPeriod'];
        if ($hasMembers) {
            $relations[] = 'advisors.lecturer';
            $relations[] = 'examiners.lecturer';
        }
        if ($hasExams) {
            $relations[] = $hasExamExaminers ? 'exams.examExaminers.lecturer' : 'exams';
        }
        if ($hasReqChecks) {
            $relations[] = 'requirementChecks';
        }

        $theses = FinalThesis::query()
            ->with($relations)
            ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('student_id', $studentId))
            ->when($startPeriodIds !== [] && Schema::hasColumn('final_theses', 'start_academic_period_id'), static fn (Builder $q): Builder => $q->whereIn('start_academic_period_id', $startPeriodIds))
            ->when($thesisType !== null, static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
            ->when($thesisStatus !== null, static fn (Builder $q): Builder => $q->where('status', $thesisStatus))
            ->whereHas('student', static function (Builder $sq) use ($studyProgramIds, $entryYear): void {
                $sq->withoutUnitScope()
                    ->when($studyProgramIds !== [], static fn (Builder $b): Builder => $b->whereIn('study_program_id', $studyProgramIds))
                    ->when($entryYear !== null, static function (Builder $b) use ($entryYear): void {
                        $yearInt = (int) $entryYear;
                        $b->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                            if (Schema::hasColumn('academic_students', 'cohort_year')) {
                                $yr->where('cohort_year', $yearInt);
                            }
                            if (Schema::hasColumn('academic_students', 'entry_period_code')) {
                                Schema::hasColumn('academic_students', 'cohort_year')
                                    ? $yr->orWhere('entry_period_code', 'like', $entryYear.'%')
                                    : $yr->where('entry_period_code', 'like', $entryYear.'%');
                            }
                        });
                    });
            })
            ->get()
            ->sortBy(static fn (FinalThesis $t): string => (string) ($t->student?->nim ?? ''))
            ->values();

        // Preload master exam requirements grouped by lowercase stage_name
        $examReqsByStage = collect();
        if ($hasExamReqs) {
            $examReqsByStage = FinalThesisExamRequirement::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy(static fn (FinalThesisExamRequirement $req): string => mb_strtolower(trim((string) $req->stage_name)));
        }

        // Preload stage rules with items, stages, and active requirements
        $stageRules = $hasStageRules
            ? FinalThesisStageRule::query()
                ->with(['items.stage', 'items.requirements' => static fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
                ->get()
            : collect();

        $rows = [];

        foreach ($theses as $thesis) {
            $student = $thesis->student;
            if (! $student instanceof Student) {
                continue;
            }

            $stageName = trim((string) ($thesis->current_stage_name ?? ''));
            if ($stageName === '' && $hasExams) {
                $stageName = trim((string) ($thesis->exams->last()?->stage_name ?? ''));
            }

            if ($stageFilterName !== null && strcasecmp($stageName, $stageFilterName) !== 0) {
                continue;
            }

            $stageKey = mb_strtolower($stageName);
            /** @var Collection<int, FinalThesisExamRequirement> $stageExamReqs */
            $stageExamReqs = $stageKey !== '' ? $examReqsByStage->get($stageKey, collect()) : collect();

            // Resolve matching stage rule requirements (for upload vs non-upload classification & unlinked rules)
            $ruleReqs = $this->resolveMatchingFinalThesisRuleRequirements($stageRules, $thesis, $stageKey);
            $ruleReqsByName = $ruleReqs->keyBy(static fn (FinalThesisStageRuleRequirement $r): string => mb_strtolower(trim((string) $r->name)));

            $checksByReqId = $hasReqChecks
                ? $thesis->requirementChecks->keyBy('final_thesis_exam_requirement_id')
                : collect();

            $totalCount = 0;
            $uploadCount = 0;
            $nonUploadCount = 0;
            $validatedCount = 0;
            $seenNames = [];

            foreach ($stageExamReqs as $req) {
                $normName = mb_strtolower(trim((string) $req->name));
                $seenNames[$normName] = true;
                $totalCount++;

                /** @var FinalThesisRequirementCheck|null $check */
                $check = $checksByReqId->get((int) $req->getKey());
                if ($check !== null && (bool) $check->is_validated) {
                    $validatedCount++;
                }

                /** @var FinalThesisStageRuleRequirement|null $matchedRuleReq */
                $matchedRuleReq = $ruleReqsByName->get($normName);
                $isUpload = $matchedRuleReq !== null
                    ? $matchedRuleReq->requirement_type === FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE
                    : (filled($check?->file_path) || (bool) $req->is_required);

                if ($isUpload) {
                    $uploadCount++;
                } else {
                    $nonUploadCount++;
                }
            }

            foreach ($ruleReqs as $ruleReq) {
                $normName = mb_strtolower(trim((string) $ruleReq->name));
                if (isset($seenNames[$normName])) {
                    continue;
                }
                $seenNames[$normName] = true;
                $totalCount++;

                if ($ruleReq->requirement_type === FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE) {
                    $uploadCount++;
                } else {
                    $nonUploadCount++;
                }
            }

            $isAllValidated = $totalCount > 0 && $validatedCount >= $totalCount;

            if ($requirementStatus === 'complete' && ! $isAllValidated) {
                continue;
            }
            if ($requirementStatus === 'incomplete' && $isAllValidated) {
                continue;
            }

            $examiners = [];
            $seenExaminerIds = [];
            if ($hasExams && $hasExamExaminers) {
                foreach ($thesis->exams as $exam) {
                    foreach ($exam->examExaminers as $exm) {
                        $lec = $exm->lecturer;
                        if ($lec instanceof Lecturer && ! isset($seenExaminerIds[(int) $lec->getKey()])) {
                            $seenExaminerIds[(int) $lec->getKey()] = true;
                            $examiners[] = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                        }
                    }
                }
            }
            if ($hasMembers) {
                foreach ($thesis->examiners as $exm) {
                    $lec = $exm->lecturer;
                    if ($lec instanceof Lecturer && ! isset($seenExaminerIds[(int) $lec->getKey()])) {
                        $seenExaminerIds[(int) $lec->getKey()] = true;
                        $examiners[] = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                    }
                }
            }

            $advisors = [];
            if ($hasMembers) {
                foreach ($thesis->advisors as $adv) {
                    $lec = $adv->lecturer;
                    if ($lec instanceof Lecturer) {
                        $advisors[] = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                    }
                }
            }

            $studentCohort = filled($student->cohort_year)
                ? (string) $student->cohort_year
                : (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-');

            $rows[] = [
                'no' => count($rows) + 1,
                'entry_year' => $studentCohort !== '' ? $studentCohort : '-',
                'start_period' => (string) ($thesis->startAcademicPeriod?->name ?: '-'),
                'end_period' => (string) ($thesis->endAcademicPeriod?->name ?: '-'),
                'nim' => (string) $student->nim,
                'name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                'thesis_type' => FinalThesisService::thesisTypeLabel($thesis->thesis_type),
                'thesis_status' => FinalThesisService::statusLabel($thesis->status),
                'stage' => $stageName !== '' ? $stageName : '-',
                'total_requirements' => $totalCount,
                'upload_requirements_count' => $uploadCount,
                'non_upload_requirements_count' => $nonUploadCount,
                'validated_count' => $validatedCount,
                'validated_ratio_label' => sprintf('%d / %d', $validatedCount, $totalCount),
                'is_all_validated' => $isAllValidated,
                'is_all_validated_label' => $isAllValidated
                    ? __('academic_reports.thesis_requirement_monitoring.yes')
                    : __('academic_reports.thesis_requirement_monitoring.no'),
                'examiners' => $examiners,
                'advisors' => $advisors,
            ];
        }

        return $rows;
    }

    /**
     * Collect and evaluate monitoring rows for ThesisProposal records.
     *
     * @param  list<int>  $studyProgramIds
     * @return list<array<string, mixed>>
     */
    private function collectProposalRequirementMonitoringRows(
        ?int $studentId,
        array $studyProgramIds,
        ?string $entryYear,
        string $requirementStatus,
        ?string $thesisType,
        ?string $thesisStatus,
        ?int $stageFilterId,
        ?string $stageFilterName,
    ): array {
        if (! Schema::hasTable('thesis_proposals') || ! Schema::hasTable('academic_students')) {
            return [];
        }

        $hasSupervisors = Schema::hasTable('thesis_proposal_supervisors');
        $hasExams = Schema::hasTable('thesis_proposal_exams');
        $hasExamExaminers = Schema::hasTable('thesis_proposal_exam_examiners');
        $hasStages = Schema::hasTable('thesis_proposal_stages');
        $hasExamReqs = Schema::hasTable('thesis_proposal_exam_requirements');
        $hasReqChecks = Schema::hasTable('thesis_proposal_requirement_checks');
        $hasStageRules = Schema::hasTable('thesis_proposal_stage_rules')
            && Schema::hasTable('thesis_proposal_stage_rule_items')
            && Schema::hasTable('thesis_proposal_stage_rule_requirements')
            && $hasStages;

        $relations = ['student.studyProgram', 'startAcademicPeriod'];
        if ($hasSupervisors) {
            $relations[] = 'supervisors.lecturer';
        }
        if ($hasExams) {
            $relations[] = $hasStages ? 'exams.stage' : 'exams';
            if ($hasExamExaminers) {
                $relations[] = 'exams.examExaminers.lecturer';
            }
        }
        if ($hasReqChecks) {
            $relations[] = $hasExamReqs ? 'requirementChecks.requirement.stage' : 'requirementChecks';
        }

        $proposals = ThesisProposal::query()
            ->with($relations)
            ->when($studentId !== null, static fn (Builder $q): Builder => $q->where('student_id', $studentId))
            ->when($thesisType !== null, static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
            ->when($thesisStatus !== null, static fn (Builder $q): Builder => $q->where('status', $thesisStatus))
            ->whereHas('student', static function (Builder $sq) use ($studyProgramIds, $entryYear): void {
                $sq->withoutUnitScope()
                    ->when($studyProgramIds !== [], static fn (Builder $b): Builder => $b->whereIn('study_program_id', $studyProgramIds))
                    ->when($entryYear !== null, static function (Builder $b) use ($entryYear): void {
                        $yearInt = (int) $entryYear;
                        $b->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                            if (Schema::hasColumn('academic_students', 'cohort_year')) {
                                $yr->where('cohort_year', $yearInt);
                            }
                            if (Schema::hasColumn('academic_students', 'entry_period_code')) {
                                Schema::hasColumn('academic_students', 'cohort_year')
                                    ? $yr->orWhere('entry_period_code', 'like', $entryYear.'%')
                                    : $yr->where('entry_period_code', 'like', $entryYear.'%');
                            }
                        });
                    });
            })
            ->get()
            ->sortBy(static fn (ThesisProposal $p): string => (string) ($p->student?->nim ?? ''))
            ->values();

        $defaultStage = $hasStages
            ? ThesisProposalStage::query()->orderBy('sort_order')->orderBy('id')->first()
            : null;

        $examReqsByStageId = collect();
        if ($hasExamReqs) {
            $examReqsByStageId = ThesisProposalExamRequirement::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('thesis_proposal_stage_id');
        }

        $stageRules = $hasStageRules
            ? ThesisProposalStageRule::query()
                ->with(['items.stage', 'items.requirements' => static fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
                ->get()
            : collect();

        $rows = [];

        foreach ($proposals as $proposal) {
            $student = $proposal->student;
            if (! $student instanceof Student) {
                continue;
            }

            // Resolve proposal's active stage (latest exam stage -> checked requirement stage -> first configured stage)
            $resolvedStageId = null;
            $resolvedStageName = '';

            if ($hasExams && $proposal->exams->isNotEmpty()) {
                $latestExam = $proposal->exams->last();
                if ($latestExam instanceof ThesisProposalExam) {
                    $resolvedStageId = (int) $latestExam->thesis_proposal_stage_id;
                    $resolvedStageName = trim((string) ($latestExam->stage?->name ?? ''));
                }
            }

            if ($resolvedStageId === null && $hasReqChecks && $hasExamReqs && $proposal->requirementChecks->isNotEmpty()) {
                foreach ($proposal->requirementChecks as $chk) {
                    $reqStage = $chk->requirement?->stage;
                    if ($reqStage instanceof ThesisProposalStage) {
                        $resolvedStageId = (int) $reqStage->getKey();
                        $resolvedStageName = trim((string) $reqStage->name);
                        break;
                    }
                }
            }

            if ($resolvedStageId === null && $defaultStage instanceof ThesisProposalStage) {
                $resolvedStageId = (int) $defaultStage->getKey();
                $resolvedStageName = trim((string) $defaultStage->name);
            }

            if ($stageFilterId !== null && $resolvedStageId !== $stageFilterId) {
                continue;
            }
            if ($stageFilterId === null && $stageFilterName !== null && strcasecmp($resolvedStageName, $stageFilterName) !== 0) {
                continue;
            }

            /** @var Collection<int, ThesisProposalExamRequirement> $stageExamReqs */
            $stageExamReqs = $resolvedStageId !== null
                ? $examReqsByStageId->get($resolvedStageId, collect())
                : collect();

            $ruleReqs = $this->resolveMatchingProposalRuleRequirements($stageRules, $proposal, $resolvedStageId);
            $ruleReqsByName = $ruleReqs->keyBy(static fn (ThesisProposalStageRuleRequirement $r): string => mb_strtolower(trim((string) $r->name)));

            $checksByReqId = $hasReqChecks
                ? $proposal->requirementChecks->keyBy('thesis_proposal_exam_requirement_id')
                : collect();

            $totalCount = 0;
            $uploadCount = 0;
            $nonUploadCount = 0;
            $validatedCount = 0;
            $seenNames = [];

            foreach ($stageExamReqs as $req) {
                $normName = mb_strtolower(trim((string) $req->name));
                $seenNames[$normName] = true;
                $totalCount++;

                /** @var ThesisProposalRequirementCheck|null $check */
                $check = $checksByReqId->get((int) $req->getKey());
                if ($check !== null && (bool) $check->is_validated) {
                    $validatedCount++;
                }

                /** @var ThesisProposalStageRuleRequirement|null $matchedRuleReq */
                $matchedRuleReq = $ruleReqsByName->get($normName);
                $isUpload = $matchedRuleReq !== null
                    ? $matchedRuleReq->requirement_type === ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE
                    : (filled($check?->file_path) || (bool) $req->is_required);

                if ($isUpload) {
                    $uploadCount++;
                } else {
                    $nonUploadCount++;
                }
            }

            foreach ($ruleReqs as $ruleReq) {
                $normName = mb_strtolower(trim((string) $ruleReq->name));
                if (isset($seenNames[$normName])) {
                    continue;
                }
                $seenNames[$normName] = true;
                $totalCount++;

                if ($ruleReq->requirement_type === ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE) {
                    $uploadCount++;
                } else {
                    $nonUploadCount++;
                }
            }

            $isAllValidated = $totalCount > 0 && $validatedCount >= $totalCount;

            if ($requirementStatus === 'complete' && ! $isAllValidated) {
                continue;
            }
            if ($requirementStatus === 'incomplete' && $isAllValidated) {
                continue;
            }

            $examiners = [];
            $seenExaminerIds = [];
            if ($hasExams && $hasExamExaminers) {
                foreach ($proposal->exams as $exam) {
                    foreach ($exam->examExaminers as $exm) {
                        $lec = $exm->lecturer;
                        if ($lec instanceof Lecturer && ! isset($seenExaminerIds[(int) $lec->getKey()])) {
                            $seenExaminerIds[(int) $lec->getKey()] = true;
                            $examiners[] = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                        }
                    }
                }
            }

            $advisors = [];
            if ($hasSupervisors) {
                foreach ($proposal->supervisors as $sup) {
                    $lec = $sup->lecturer;
                    if ($lec instanceof Lecturer) {
                        $advisors[] = trim((string) $lec->full_name_with_titles) ?: (string) $lec->full_name;
                    }
                }
            }

            $studentCohort = filled($student->cohort_year)
                ? (string) $student->cohort_year
                : (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-');

            $rows[] = [
                'no' => count($rows) + 1,
                'entry_year' => $studentCohort !== '' ? $studentCohort : '-',
                'start_period' => (string) ($proposal->startAcademicPeriod?->name ?: '-'),
                'end_period' => '-',
                'nim' => (string) $student->nim,
                'name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?: ($student->studyProgram?->name ?: '-')),
                'thesis_type' => ThesisProposalService::thesisTypeLabel($proposal->thesis_type),
                'thesis_status' => ThesisProposalService::proposalStatusLabel($proposal->status),
                'stage' => $resolvedStageName !== '' ? $resolvedStageName : '-',
                'total_requirements' => $totalCount,
                'upload_requirements_count' => $uploadCount,
                'non_upload_requirements_count' => $nonUploadCount,
                'validated_count' => $validatedCount,
                'validated_ratio_label' => sprintf('%d / %d', $validatedCount, $totalCount),
                'is_all_validated' => $isAllValidated,
                'is_all_validated_label' => $isAllValidated
                    ? __('academic_reports.thesis_requirement_monitoring.yes')
                    : __('academic_reports.thesis_requirement_monitoring.no'),
                'examiners' => $examiners,
                'advisors' => $advisors,
            ];
        }

        return $rows;
    }

    /**
     * Resolve examiner note text from an exam's examiner_notes JSON payload by lecturer ID or name.
     *
     * @param  array<int, mixed>  $notesList
     */
    private function resolveExaminerNoteText(array $notesList, int $employeeId, string $lecturerName): string
    {
        foreach ($notesList as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $note = trim((string) ($entry['note'] ?? ''));
            if ($note === '') {
                continue;
            }
            if (is_numeric($entry['employee_id'] ?? null) && (int) $entry['employee_id'] === $employeeId) {
                return $note;
            }
            if (filled($entry['lecturer_name'] ?? null) && strcasecmp(trim((string) $entry['lecturer_name']), $lecturerName) === 0) {
                return $note;
            }
        }

        return '';
    }

    /**
     * Resolve active FinalThesisStageRuleRequirement rows matching a thesis's unit hierarchy, type, and stage.
     *
     * @param  Collection<int, FinalThesisStageRule>  $rules
     * @return Collection<int, FinalThesisStageRuleRequirement>
     */
    private function resolveMatchingFinalThesisRuleRequirements(
        Collection $rules,
        FinalThesis $thesis,
        string $stageKey,
    ): Collection {
        if ($rules->isEmpty() || $stageKey === '') {
            return collect();
        }

        $candidateUnits = $this->candidateUnitKeysForStudent($thesis->student);
        $typedRules = $rules->where('thesis_type', $thesis->thesis_type);

        $matchedRule = null;
        foreach ($candidateUnits as $uk) {
            $found = $typedRules->firstWhere('unit_key', $uk);
            if ($found instanceof FinalThesisStageRule) {
                $matchedRule = $found;
                break;
            }
        }
        $matchedRule ??= $typedRules->first();

        if (! $matchedRule instanceof FinalThesisStageRule) {
            return collect();
        }

        foreach ($matchedRule->items as $item) {
            $itemStageName = mb_strtolower(trim((string) ($item->stage?->name ?? '')));
            if ($itemStageName === $stageKey) {
                return $item->requirements;
            }
        }

        return collect();
    }

    /**
     * Resolve active ThesisProposalStageRuleRequirement rows matching a proposal's unit hierarchy, type, and stage.
     *
     * @param  Collection<int, ThesisProposalStageRule>  $rules
     * @return Collection<int, ThesisProposalStageRuleRequirement>
     */
    private function resolveMatchingProposalRuleRequirements(
        Collection $rules,
        ThesisProposal $proposal,
        ?int $stageId,
    ): Collection {
        if ($rules->isEmpty() || $stageId === null) {
            return collect();
        }

        $candidateUnits = $this->candidateUnitKeysForStudent($proposal->student);
        $typedRules = $rules->where('thesis_type', $proposal->thesis_type);

        $matchedRule = null;
        foreach ($candidateUnits as $uk) {
            $found = $typedRules->firstWhere('unit_key', $uk);
            if ($found instanceof ThesisProposalStageRule) {
                $matchedRule = $found;
                break;
            }
        }
        $matchedRule ??= $typedRules->first();

        if (! $matchedRule instanceof ThesisProposalStageRule) {
            return collect();
        }

        foreach ($matchedRule->items as $item) {
            if ((int) $item->thesis_proposal_stage_id === $stageId) {
                return $item->requirements;
            }
        }

        return collect();
    }

    /**
     * Ordered unit keys from most specific (study program) to broadest (university).
     *
     * @return list<string>
     */
    private function candidateUnitKeysForStudent(?Student $student): array
    {
        $keys = [];
        $prodi = $student?->studyProgram;
        if ($prodi instanceof StudyProgram) {
            $keys[] = 'study_program:'.$prodi->getKey();
            $keys[] = 'prodi:'.$prodi->getKey();
            if ($prodi->faculty_id !== null) {
                $keys[] = 'faculty:'.$prodi->faculty_id;
            }
        }
        $keys[] = 'university:1';

        return $keys;
    }

    /**
     * Return university education level options (Jenjang) from ref_university_education_levels.
     *
     * @return array<int, string>
     */
    public function getUniversityEducationLevelOptions(): array
    {
        if (! Schema::hasTable('ref_university_education_levels')) {
            return [];
        }

        return RefUniversityEducationLevel::query()
            ->orderBy('degree_code')
            ->get()
            ->mapWithKeys(static fn (RefUniversityEducationLevel $level): array => [
                (int) $level->getKey() => sprintf('%s - %s', (string) $level->degree_code, (string) $level->degree_name),
            ])
            ->all();
    }

    /**
     * Return GPA display type options for Laporan > Nilai > IPK Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function gpaDisplayTypeOptions(): array
    {
        return [
            'ipk_lulus' => __('academic_reports.student_gpa.gpa_types.ipk_lulus'),
            'ipk' => __('academic_reports.student_gpa.gpa_types.ipk'),
            'ips' => __('academic_reports.student_gpa.gpa_types.ips'),
        ];
    }

    /**
     * Return target options for Laporan > Nilai > IPK Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function gpaTargetOptions(): array
    {
        return [
            'student' => __('academic_reports.student_gpa.targets.student'),
        ];
    }

    /**
     * Return grade filled status options for Laporan > Nilai > Distribusi Nilai.
     *
     * @return array<string, string>
     */
    public static function gradeFilledStatusOptions(): array
    {
        return [
            '' => __('academic_reports.grade_distribution.filled_options.all'),
            'filled' => __('academic_reports.grade_distribution.filled_options.filled'),
            'empty' => __('academic_reports.grade_distribution.filled_options.empty'),
        ];
    }

    /**
     * Return grade lock status options for Laporan > Nilai > Distribusi Nilai.
     *
     * @return array<string, string>
     */
    public static function gradeLockStatusOptions(): array
    {
        return [
            '' => __('academic_reports.grade_distribution.lock_options.all'),
            'locked' => __('academic_reports.grade_distribution.lock_options.locked'),
            'unlocked' => __('academic_reports.grade_distribution.lock_options.unlocked'),
        ];
    }

    /**
     * Build payload for Laporan > Nilai > IPK Mahasiswa (GET /academic/rep-ipk).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentGpaReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : $this->resolveDefaultAcademicPeriodId());

        $studyProgramId = is_numeric($filters['study_program_id'] ?? null)
            ? (int) $filters['study_program_id']
            : null;

        if ($studyProgramId === null && filled($filters['unit_key'] ?? ($filters['unit'] ?? null))) {
            $ids = $this->resolveStudyProgramIdsFlexible((string) ($filters['unit_key'] ?? $filters['unit']));
            $studyProgramId = $ids[0] ?? null;
        }
        $studyProgramId ??= $this->resolveDefaultStudyProgramId();

        $entryPeriodId = is_numeric($filters['entry_period_id'] ?? null) ? (int) $filters['entry_period_id'] : null;
        $admissionPath = filled($filters['admission_path'] ?? null)
            ? trim((string) $filters['admission_path'])
            : (filled($filters['admission_track_id'] ?? null) ? trim((string) $filters['admission_track_id']) : null);
        $admissionWave = filled($filters['admission_wave'] ?? null)
            ? trim((string) $filters['admission_wave'])
            : (filled($filters['admission_wave_id'] ?? null) ? trim((string) $filters['admission_wave_id']) : null);
        $studySystem = filled($filters['study_system'] ?? null)
            ? trim((string) $filters['study_system'])
            : (filled($filters['lecture_system_id'] ?? null) ? trim((string) $filters['lecture_system_id']) : null);

        $minGpa = ($filters['min_gpa'] ?? null) !== null && $filters['min_gpa'] !== '' && is_numeric($filters['min_gpa'])
            ? round((float) $filters['min_gpa'], 2)
            : null;
        $maxGpa = ($filters['max_gpa'] ?? null) !== null && $filters['max_gpa'] !== '' && is_numeric($filters['max_gpa'])
            ? round((float) $filters['max_gpa'], 2)
            : null;

        $studentStatus = filled($filters['student_status'] ?? null) ? trim((string) $filters['student_status']) : null;
        $semesterStatus = filled($filters['semester_status'] ?? null) ? trim((string) $filters['semester_status']) : null;
        $gpaType = in_array((string) ($filters['gpa_type'] ?? 'ipk_lulus'), ['ipk_lulus', 'ipk', 'ips'], true)
            ? (string) ($filters['gpa_type'] ?? 'ipk_lulus')
            : 'ipk_lulus';
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $studyProgram = $studyProgramId !== null && Schema::hasTable('ref_study_programs')
            ? StudyProgram::query()->withoutUnitScope()->find($studyProgramId)
            : null;

        $kop = $this->buildInstitutionKop();
        $rows = [];

        if ($studyProgramId !== null && Schema::hasTable('academic_students')) {
            $hasSssTable = Schema::hasTable('student_semester_statuses');
            $hasIpkLulusCol = $hasSssTable && Schema::hasColumn('student_semester_statuses', 'ipk_lulus');
            $hasPassedIpkCol = $hasSssTable && Schema::hasColumn('student_semester_statuses', 'passed_ipk');
            $hasStatusCodeCol = Schema::hasColumn('academic_students', 'status_code');

            $studentQuery = Student::query()
                ->withoutUnitScope()
                ->with(['admissionTrack', 'admissionWave', 'lectureSystem', 'entryPeriod'])
                ->where('study_program_id', $studyProgramId);

            if ($entryPeriodId !== null && Schema::hasColumn('academic_students', 'entry_period_id')) {
                $studentQuery->where('entry_period_id', $entryPeriodId);
            }

            if ($admissionPath !== null && is_numeric($admissionPath) && Schema::hasColumn('academic_students', 'admission_track_id')) {
                $studentQuery->where('admission_track_id', (int) $admissionPath);
            }

            if ($admissionWave !== null && is_numeric($admissionWave) && Schema::hasColumn('academic_students', 'admission_wave_id')) {
                $studentQuery->where('admission_wave_id', (int) $admissionWave);
            }

            if ($studySystem !== null && is_numeric($studySystem) && Schema::hasColumn('academic_students', 'lecture_system_id')) {
                $studentQuery->where('lecture_system_id', (int) $studySystem);
            }

            if ($studentStatus !== null) {
                $studentQuery->where(static function (Builder $q) use ($studentStatus, $hasStatusCodeCol): void {
                    if ($hasStatusCodeCol) {
                        $q->where('status_code', $studentStatus);
                        $enum = StudentStatusCode::tryFrom($studentStatus);
                        if ($enum !== null) {
                            $q->orWhere('status', $enum->toLegacyStudentStatus()->value);
                        }
                    } else {
                        $q->where('status', $studentStatus);
                    }
                });
            }

            $students = $studentQuery->orderBy('nim')->get();

            $statusMap = collect();
            if ($hasSssTable && $students->isNotEmpty()) {
                $sssQuery = StudentSemesterStatus::query()
                    ->whereIn('student_id', $students->pluck('id')->all());

                if ($periodId !== null) {
                    $sssQuery->where('ref_academic_period_id', $periodId);
                }

                $statusMap = $sssQuery
                    ->orderByDesc('id')
                    ->get()
                    ->unique('student_id')
                    ->keyBy('student_id');
            }

            $passedEnrollmentsByStudent = collect();
            if (
                $gpaType === 'ipk_lulus'
                && $students->isNotEmpty()
                && Schema::hasTable('lecture_class_enrollments')
            ) {
                $passedEnrollmentsByStudent = LectureClassEnrollment::query()
                    ->with('lectureClass.course')
                    ->whereIn('student_id', $students->pluck('id')->all())
                    ->where('is_passed', true)
                    ->whereNotNull('grade_point')
                    ->get()
                    ->groupBy('student_id');
            }

            foreach ($students as $student) {
                /** @var StudentSemesterStatus|null $sss */
                $sss = $statusMap->get($student->getKey());

                if ($hasSssTable && $periodId !== null && ! $sss instanceof StudentSemesterStatus) {
                    continue;
                }

                if ($semesterStatus !== null) {
                    if (! $sss instanceof StudentSemesterStatus || ! $this->matchesSemesterStatusFilter($sss, $semesterStatus)) {
                        continue;
                    }
                }

                $gpaValue = $this->resolveStudentDisplayedGpa(
                    $student,
                    $sss,
                    $gpaType,
                    $hasIpkLulusCol,
                    $hasPassedIpkCol,
                    $passedEnrollmentsByStudent->get($student->getKey()),
                );

                if ($minGpa !== null && $gpaValue < $minGpa) {
                    continue;
                }
                if ($maxGpa !== null && $gpaValue > $maxGpa) {
                    continue;
                }

                $rows[] = [
                    'no' => count($rows) + 1,
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'admission_path' => (string) ($student->admissionTrack?->name ?: '-'),
                    'admission_wave' => (string) ($student->admissionWave?->name ?: '-'),
                    'study_system' => (string) ($student->lectureSystem?->name ?: ($student->learning_system ?: '-')),
                    'gpa' => $gpaValue,
                    'gpa_label' => number_format($gpaValue, 2, '.', ''),
                ];
            }
        }

        $periodName = (string) ($period?->name ?: '-');
        $periodUpper = mb_strtoupper($periodName);
        $prodiName = $studyProgram instanceof StudyProgram
            ? (string) ($studyProgram->formatted_name ?: $studyProgram->name)
            : '-';

        $entryPeriodLabel = $entryPeriodId !== null && Schema::hasTable('ref_academic_periods')
            ? (string) (AcademicPeriod::query()->whereKey($entryPeriodId)->value('name') ?: '-')
            : __('academic_reports.common.all_label');

        $trackOptions = $this->getAdmissionTrackOptions();
        $waveOptions = $this->getAdmissionWaveOptions();
        $systemOptions = $this->getLectureSystemOptions();
        $studentStatusOptions = $this->getStudentStatusOptions();
        $semesterStatusOptions = $this->getSemesterStatusOptions();
        $gpaTypeOptions = self::gpaDisplayTypeOptions();

        $city = (string) ($kop['city'] ?: 'Indonesia');
        $printDateLabel = $this->formatIndonesianDateOnly(now('Asia/Jakarta'));

        $params = array_filter([
            'academic_period_id' => $periodId,
            'study_program_id' => $studyProgramId,
            'entry_period_id' => $entryPeriodId,
            'admission_path' => $admissionPath,
            'admission_wave' => $admissionWave,
            'study_system' => $studySystem,
            'min_gpa' => $minGpa !== null ? number_format($minGpa, 2, '.', '') : null,
            'max_gpa' => $maxGpa !== null ? number_format($maxGpa, 2, '.', '') : null,
            'student_status' => $studentStatus,
            'semester_status' => $semesterStatus,
            'gpa_type' => $gpaType,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.student_gpa.toolbar_title'),
            'heading' => __('academic_reports.student_gpa.heading', ['period' => $periodUpper]),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => StudentGpaReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.student-gpa', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'period_upper' => $periodUpper,
                'study_program_name' => $prodiName,
                'entry_period_label' => $entryPeriodLabel,
                'admission_path_label' => $admissionPath !== null ? ($trackOptions[(int) $admissionPath] ?? $admissionPath) : __('academic_reports.common.all_label'),
                'admission_wave_label' => $admissionWave !== null ? ($waveOptions[(int) $admissionWave] ?? $admissionWave) : __('academic_reports.common.all_label'),
                'study_system_label' => $studySystem !== null ? ($systemOptions[(int) $studySystem] ?? $studySystem) : __('academic_reports.common.all_label'),
                'student_status_label' => $studentStatus !== null ? ($studentStatusOptions[$studentStatus] ?? $studentStatus) : __('academic_reports.common.all_label'),
                'semester_status_label' => $semesterStatus !== null ? ($semesterStatusOptions[$semesterStatus] ?? $semesterStatus) : __('academic_reports.common.all_label'),
                'gpa_column_label' => $gpaTypeOptions[$gpaType] ?? $gpaTypeOptions['ipk_lulus'],
            ],
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'city_date_label' => sprintf('%s, %s', $city, $printDateLabel),
            'rows' => $rows,
            'filename_slug' => 'ipk-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Rekap Laporan IPK (GET /academic/rep-rekapipk).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGpaRecapReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $filters['study_program_id'])
                    : $this->resolveDefaultUnitKey()));

        $curriculumYear = filled($filters['curriculum_year'] ?? null) ? trim((string) $filters['curriculum_year']) : null;
        $educationLevelRaw = filled($filters['education_level_id'] ?? null) ? trim((string) $filters['education_level_id']) : null;
        $entryPeriodId = is_numeric($filters['entry_period_id'] ?? null) ? (int) $filters['entry_period_id'] : null;
        $admissionPath = filled($filters['admission_path'] ?? null)
            ? trim((string) $filters['admission_path'])
            : (filled($filters['admission_track_id'] ?? null) ? trim((string) $filters['admission_track_id']) : null);
        $admissionWave = filled($filters['admission_wave'] ?? null)
            ? trim((string) $filters['admission_wave'])
            : (filled($filters['admission_wave_id'] ?? null) ? trim((string) $filters['admission_wave_id']) : null);
        $studySystem = filled($filters['study_system'] ?? null)
            ? trim((string) $filters['study_system'])
            : (filled($filters['lecture_system_id'] ?? null) ? trim((string) $filters['lecture_system_id']) : null);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $periodName = (string) ($period?->name ?: '-');
        $periodUpper = mb_strtoupper($periodName);

        $educationLevelCode = null;
        $educationLevelLabel = __('academic_reports.common.all_label');
        if ($educationLevelRaw !== null) {
            if (is_numeric($educationLevelRaw) && Schema::hasTable('ref_university_education_levels')) {
                $level = RefUniversityEducationLevel::query()->find((int) $educationLevelRaw);
                if ($level instanceof RefUniversityEducationLevel) {
                    $educationLevelCode = (string) $level->degree_code;
                    $educationLevelLabel = sprintf('%s - %s', (string) $level->degree_code, (string) $level->degree_name);
                }
            } else {
                $educationLevelCode = $educationLevelRaw;
                $educationLevelLabel = $educationLevelRaw;
            }
        }

        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $programs = collect();

        if ($programIds !== [] && Schema::hasTable('ref_study_programs')) {
            $progQuery = StudyProgram::query()
                ->withoutUnitScope()
                ->whereIn('id', $programIds);

            if ($educationLevelCode !== null && Schema::hasColumn('ref_study_programs', 'degree_level')) {
                $progQuery->whereRaw('LOWER(degree_level) = ?', [mb_strtolower($educationLevelCode)]);
            }

            $programs = $progQuery->orderBy('code')->orderBy('name')->get()->keyBy('id');
            $programIds = $programs->keys()->map(static fn (mixed $k): int => (int) $k)->all();
        }

        $rows = [];
        $totalB1 = 0;
        $totalB2 = 0;
        $totalB3 = 0;
        $totalB4 = 0;
        $grandTotalStudents = 0;
        $grandGpaSum = 0.0;

        if ($programIds !== [] && Schema::hasTable('academic_students')) {
            $hasSssTable = Schema::hasTable('student_semester_statuses');

            $studentQuery = Student::query()
                ->withoutUnitScope()
                ->whereIn('study_program_id', $programIds);

            if ($curriculumYear !== null && Schema::hasColumn('academic_students', 'curriculum_year')) {
                $studentQuery->where('curriculum_year', $curriculumYear);
            }

            if ($entryPeriodId !== null && Schema::hasColumn('academic_students', 'entry_period_id')) {
                $studentQuery->where('entry_period_id', $entryPeriodId);
            }

            if ($admissionPath !== null && is_numeric($admissionPath) && Schema::hasColumn('academic_students', 'admission_track_id')) {
                $studentQuery->where('admission_track_id', (int) $admissionPath);
            }

            if ($admissionWave !== null && is_numeric($admissionWave) && Schema::hasColumn('academic_students', 'admission_wave_id')) {
                $studentQuery->where('admission_wave_id', (int) $admissionWave);
            }

            if ($studySystem !== null && is_numeric($studySystem) && Schema::hasColumn('academic_students', 'lecture_system_id')) {
                $studentQuery->where('lecture_system_id', (int) $studySystem);
            }

            $students = $studentQuery->get();

            $statusMap = collect();
            if ($hasSssTable && $students->isNotEmpty()) {
                $sssQuery = StudentSemesterStatus::query()
                    ->whereIn('student_id', $students->pluck('id')->all());

                if ($periodId !== null) {
                    $sssQuery->where('ref_academic_period_id', $periodId);
                }

                $statusMap = $sssQuery
                    ->orderByDesc('id')
                    ->get()
                    ->unique('student_id')
                    ->keyBy('student_id');
            }

            /** @var array<int, array{b1: int, b2: int, b3: int, b4: int, count: int, sum: float}> $grouped */
            $grouped = [];

            foreach ($students as $student) {
                /** @var StudentSemesterStatus|null $sss */
                $sss = $statusMap->get($student->getKey());

                if ($hasSssTable && $periodId !== null && ! $sss instanceof StudentSemesterStatus) {
                    continue;
                }

                $rawGpa = $sss instanceof StudentSemesterStatus
                    ? ($sss->ipk !== null ? (float) $sss->ipk : ($sss->total_ipk !== null ? (float) $sss->total_ipk : (float) ($student->gpa ?? 0.0)))
                    : (float) ($student->gpa ?? 0.0);

                $gpa = round(max(0.0, min(4.0, $rawGpa)), 2);
                $pid = (int) $student->study_program_id;

                if (! isset($grouped[$pid])) {
                    $grouped[$pid] = [
                        'b1' => 0,
                        'b2' => 0,
                        'b3' => 0,
                        'b4' => 0,
                        'count' => 0,
                        'sum' => 0.0,
                    ];
                }

                if ($gpa <= 2.00) {
                    $grouped[$pid]['b1']++;
                } elseif ($gpa <= 3.00) {
                    $grouped[$pid]['b2']++;
                } elseif ($gpa <= 3.50) {
                    $grouped[$pid]['b3']++;
                } else {
                    $grouped[$pid]['b4']++;
                }

                $grouped[$pid]['count']++;
                $grouped[$pid]['sum'] += $gpa;
            }

            foreach ($programs as $pid => $program) {
                if (! isset($grouped[$pid]) || $grouped[$pid]['count'] === 0) {
                    continue;
                }

                $bucket = $grouped[$pid];
                $avg = $bucket['count'] > 0 ? round($bucket['sum'] / $bucket['count'], 2) : 0.0;

                $rows[] = [
                    'no' => count($rows) + 1,
                    'study_program_id' => (int) $pid,
                    'label' => (string) ($program->formatted_name ?: $program->name),
                    'b1' => $bucket['b1'],
                    'b2' => $bucket['b2'],
                    'b3' => $bucket['b3'],
                    'b4' => $bucket['b4'],
                    'total_students' => $bucket['count'],
                    'avg_gpa_label' => number_format($avg, 2, '.', ''),
                ];

                $totalB1 += $bucket['b1'];
                $totalB2 += $bucket['b2'];
                $totalB3 += $bucket['b3'];
                $totalB4 += $bucket['b4'];
                $grandTotalStudents += $bucket['count'];
                $grandGpaSum += $bucket['sum'];
            }
        }

        $overallAvg = $grandTotalStudents > 0 ? round($grandGpaSum / $grandTotalStudents, 2) : 0.0;
        $kop = $this->buildInstitutionKop();
        $city = (string) ($kop['city'] ?: 'Indonesia');
        $printDateLabel = $this->formatIndonesianDateOnly(now('Asia/Jakarta'));

        $unitDisplay = $this->resolveUnitLabelFlexible($unitKey);
        $entryPeriodLabel = $entryPeriodId !== null && Schema::hasTable('ref_academic_periods')
            ? (string) (AcademicPeriod::query()->whereKey($entryPeriodId)->value('name') ?: '-')
            : __('academic_reports.common.all_label');

        $trackOptions = $this->getAdmissionTrackOptions();
        $waveOptions = $this->getAdmissionWaveOptions();
        $systemOptions = $this->getLectureSystemOptions();

        $params = array_filter([
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'education_level_id' => $educationLevelRaw,
            'entry_period_id' => $entryPeriodId,
            'admission_path' => $admissionPath,
            'admission_wave' => $admissionWave,
            'study_system' => $studySystem,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.gpa_recap.toolbar_title'),
            'heading' => __('academic_reports.gpa_recap.heading', ['period' => $periodUpper]),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => GpaRecapReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.gpa-recap', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'period_upper' => $periodUpper,
                'study_program_name' => $unitDisplay,
                'curriculum_label' => $curriculumYear ?? __('academic_reports.common.all_label'),
                'education_level_label' => $educationLevelLabel,
                'entry_period_label' => $entryPeriodLabel,
                'admission_path_label' => $admissionPath !== null ? ($trackOptions[(int) $admissionPath] ?? $admissionPath) : __('academic_reports.common.all_label'),
                'admission_wave_label' => $admissionWave !== null ? ($waveOptions[(int) $admissionWave] ?? $admissionWave) : __('academic_reports.common.all_label'),
                'study_system_label' => $studySystem !== null ? ($systemOptions[(int) $studySystem] ?? $studySystem) : __('academic_reports.common.all_label'),
            ],
            'show_row_labels' => count($rows) > 1,
            'rows' => $rows,
            'totals' => [
                'total_b1' => $totalB1,
                'total_b2' => $totalB2,
                'total_b3' => $totalB3,
                'total_b4' => $totalB4,
                'grand_total_students' => $grandTotalStudents,
                'overall_avg_gpa_label' => number_format($overallAvg, 2, '.', ''),
            ],
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'city_date_label' => sprintf('%s, %s', $city, $printDateLabel),
            'filename_slug' => 'rekap-laporan-ipk',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Distribusi Nilai (GET /academic/rep-distribusinilai).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGradeDistributionReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $filters['study_program_id'])
                    : $this->resolveDefaultUnitKey()));

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $filledFilterRaw = $filters['is_filled'] ?? ($filters['filled_status'] ?? '');
        $lockedFilterRaw = $filters['is_locked'] ?? ($filters['lock_status'] ?? '');
        $filledFilter = $this->normalizeTriStateFilter($filledFilterRaw, ['filled', '1', 'true', 'yes'], ['empty', 'unfilled', '0', 'false', 'no']);
        $lockedFilter = $this->normalizeTriStateFilter($lockedFilterRaw, ['locked', '1', 'true', 'yes'], ['unlocked', '0', 'false', 'no']);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $rows = [];
        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);

        if (Schema::hasTable('lecture_classes')) {
            $query = LectureClass::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'course', 'lecturers.employee', 'enrollments']);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            } elseif (filled($unitKey)) {
                $query->whereRaw('1 = 0');
            }

            if ($lecturerId !== null) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            if ($lockedFilter === true && Schema::hasColumn('lecture_classes', 'is_grade_locked')) {
                $query->where('is_grade_locked', true);
            } elseif ($lockedFilter === false && Schema::hasColumn('lecture_classes', 'is_grade_locked')) {
                $query->where('is_grade_locked', false);
            }

            $classes = $query
                ->orderBy('study_program_id')
                ->orderBy('curriculum_year', 'desc')
                ->orderBy('course_id')
                ->orderBy('name')
                ->get();

            foreach ($classes as $class) {
                $enrollments = $class->enrollments;
                $enrolledCount = $enrollments->count() > 0
                    ? $enrollments->count()
                    : (int) ($class->enrolled_count ?? 0);

                $gradedCount = $enrollments->filter(
                    static fn (LectureClassEnrollment $e): bool => $e->final_score !== null || filled($e->grade_letter),
                )->count();

                $isFilled = $gradedCount > 0;
                $isLocked = (bool) ($class->is_grade_locked ?? false);

                if ($filledFilter === true && ! $isFilled) {
                    continue;
                }
                if ($filledFilter === false && $isFilled) {
                    continue;
                }
                if ($lockedFilter === true && ! $isLocked) {
                    continue;
                }
                if ($lockedFilter === false && $isLocked) {
                    continue;
                }

                $percentage = $enrolledCount > 0
                    ? round(($gradedCount / $enrolledCount) * 100, 2)
                    : 0.0;

                $courseCode = (string) ($class->course?->code ?? '-');
                $courseName = (string) ($class->course?->name ?? '-');
                $sksLabel = $this->formatCleanDecimalNumber($class->effective_credits);
                $courseLabel = sprintf('%s - %s - %s SKS', $courseCode, $courseName, $sksLabel);

                $lecturers = $class->lecturers
                    ->map(static function (LectureClassLecturer $item): ?string {
                        $emp = $item->employee;
                        if (! $emp instanceof Employee) {
                            return null;
                        }

                        $idCode = trim((string) ($emp->nip ?: ($emp->nidn ?: '')));
                        $name = trim((string) $emp->full_name_with_titles) ?: (string) $emp->full_name;

                        return $idCode !== '' ? sprintf('%s - %s', $idCode, $name) : $name;
                    })
                    ->filter(static fn (?string $line): bool => $line !== null && $line !== '')
                    ->values()
                    ->all();

                $rows[] = [
                    'no' => count($rows) + 1,
                    'curriculum_year' => (string) ($class->curriculum_year ?: ($class->course?->curriculum_year ?: '-')),
                    'course_label' => $courseLabel,
                    'class_name' => (string) $class->name,
                    'lecturers' => $lecturers,
                    'graded_count' => $gradedCount,
                    'enrolled_count' => $enrolledCount,
                    'is_filled' => $isFilled,
                    'filled_percentage' => $this->formatCleanDecimalNumber($percentage),
                    'filled_percentage_label' => $this->formatCleanDecimalNumber($percentage).'%',
                    'is_locked' => $isLocked,
                ];
            }
        }

        $periodName = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? (string) (AcademicPeriod::query()->whereKey($periodId)->value('name') ?: '-')
            : '-';
        $lecturerLabel = $lecturerId !== null && Schema::hasTable('academic_lecturers')
            ? (static function (int $id): string {
                $emp = Employee::query()->withoutUnitScope()->find($id);

                return $emp instanceof Employee ? (string) ($emp->full_name_with_titles ?: $emp->full_name) : '-';
            })($lecturerId)
            : __('academic_reports.common.all_label');

        $filledLabel = match ($filledFilter) {
            true => __('academic_reports.grade_distribution.filled_options.filled'),
            false => __('academic_reports.grade_distribution.filled_options.empty'),
            default => __('academic_reports.grade_distribution.filled_options.all'),
        };
        $lockedLabel = match ($lockedFilter) {
            true => __('academic_reports.grade_distribution.lock_options.locked'),
            false => __('academic_reports.grade_distribution.lock_options.unlocked'),
            default => __('academic_reports.grade_distribution.lock_options.all'),
        };

        $kop = $this->buildInstitutionKop();
        $city = (string) ($kop['city'] ?: 'Indonesia');
        $printDateLabel = $this->formatIndonesianDateOnly(now('Asia/Jakarta'));
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);

        $params = array_filter([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'lecturer_id' => $lecturerId,
            'filled_status' => is_string($filledFilterRaw) && $filledFilterRaw !== '' ? $filledFilterRaw : null,
            'lock_status' => is_string($lockedFilterRaw) && $lockedFilterRaw !== '' ? $lockedFilterRaw : null,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.grade_distribution.toolbar_title'),
            'heading' => __('academic_reports.grade_distribution.heading'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => GradeDistributionReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.grade-distribution', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'period_label' => $periodName,
                'unit_label' => $unitLabel,
                'lecturer_label' => $lecturerLabel,
                'filled_label' => $filledLabel,
                'locked_label' => $lockedLabel,
            ],
            'rows' => $rows,
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'city_date_label' => sprintf('%s, %s', $city, $printDateLabel),
            'filename_slug' => 'distribusi-nilai',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Nilai KKN (GET /academic/rep-nilaikkn).
     *
     * Matches KKN enrollments from academic_courses (by KKN course type/code/name)
     * and merges any unlinked SupportingActivity (A01) KKN participants cleanly.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildKknGradeReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : $this->resolveDefaultAcademicPeriodId());

        $studyProgramId = is_numeric($filters['study_program_id'] ?? null)
            ? (int) $filters['study_program_id']
            : null;
        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null) ? (string) $filters['unit'] : null);

        $programIds = [];
        if ($studyProgramId !== null) {
            $programIds = [$studyProgramId];
        } elseif ($unitKey !== null) {
            $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        }

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);
        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $periodName = (string) ($period?->name ?: '-');
        $periodUpper = mb_strtoupper($periodName);

        $studyProgramName = __('academic_reports.common.all_label');
        if ($studyProgramId !== null && Schema::hasTable('ref_study_programs')) {
            $prog = StudyProgram::query()->withoutUnitScope()->find($studyProgramId);
            if ($prog instanceof StudyProgram) {
                $studyProgramName = (string) ($prog->formatted_name ?: $prog->name);
            }
        } elseif ($unitKey !== null) {
            $studyProgramName = $this->resolveUnitLabelFlexible($unitKey);
        }

        $rows = [];
        $seenStudentKeys = [];

        if (
            Schema::hasTable('academic_courses')
            && Schema::hasTable('lecture_classes')
            && Schema::hasTable('lecture_class_enrollments')
        ) {
            $kknTypeIds = [];
            if (Schema::hasTable('ref_course_types')) {
                $kknTypeIds = RefCourseType::query()
                    ->where(static function (Builder $q): void {
                        $q->whereRaw('LOWER(code) = ?', ['kkn'])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%kkn%'])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%kuliah kerja nyata%']);
                    })
                    ->pluck('id')
                    ->map(static fn (mixed $v): int => (int) $v)
                    ->all();
            }

            $kknCourseIds = Course::query()
                ->withoutUnitScope()
                ->where(static function (Builder $q) use ($kknTypeIds): void {
                    $q->whereRaw('LOWER(name) LIKE ?', ['%kkn%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%kuliah kerja nyata%'])
                        ->orWhereRaw('LOWER(code) LIKE ?', ['%kkn%']);

                    if ($kknTypeIds !== [] && Schema::hasColumn('academic_courses', 'course_type_id')) {
                        $q->orWhereIn('course_type_id', $kknTypeIds);
                    }
                })
                ->pluck('id')
                ->map(static fn (mixed $v): int => (int) $v)
                ->all();

            if ($kknCourseIds !== []) {
                $classQuery = LectureClass::query()
                    ->withoutUnitScope()
                    ->with(['course', 'enrollments.student'])
                    ->whereIn('course_id', $kknCourseIds);

                if ($periodId !== null) {
                    $classQuery->where('ref_academic_period_id', $periodId);
                }

                if ($programIds !== []) {
                    $classQuery->where(static function (Builder $q) use ($programIds): void {
                        $q->whereIn('study_program_id', $programIds)
                            ->orWhereHas('enrollments', static fn (Builder $eq): Builder => $eq->whereIn('study_program_id', $programIds));
                    });
                }

                $kknClasses = $classQuery->orderBy('id')->get();
                $collected = [];

                foreach ($kknClasses as $class) {
                    $sksLabel = $this->formatCleanDecimalNumber($class->effective_credits);

                    foreach ($class->enrollments as $enrollment) {
                        $enrProgramId = $enrollment->study_program_id ?: $enrollment->student?->study_program_id ?: $class->study_program_id;
                        if ($programIds !== [] && ! in_array((int) $enrProgramId, $programIds, true)) {
                            continue;
                        }

                        $nim = (string) ($enrollment->student_nim ?: ($enrollment->student?->nim ?: ''));
                        $name = (string) ($enrollment->student_name ?: ($enrollment->student?->full_name ?: '-'));
                        $dedupeKey = $enrollment->student_id !== null ? 'id:'.$enrollment->student_id : 'nim:'.$nim;

                        if (isset($seenStudentKeys[$dedupeKey])) {
                            continue;
                        }
                        $seenStudentKeys[$dedupeKey] = true;

                        $collected[] = [
                            'nim' => $nim,
                            'name' => $name,
                            'sks' => $sksLabel,
                            'numeric_score_label' => $enrollment->final_score !== null
                                ? number_format((float) $enrollment->final_score, 2, '.', '')
                                : '',
                            'letter_grade' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '',
                            'grade_point_label' => $enrollment->grade_point !== null
                                ? number_format((float) $enrollment->grade_point, 2, '.', '')
                                : '',
                        ];
                    }
                }

                usort($collected, static fn (array $a, array $b): int => strcmp($a['nim'], $b['nim']));
                foreach ($collected as $item) {
                    $rows[] = array_merge(['no' => count($rows) + 1], $item);
                }
            }
        }

        // Merge any KKN SupportingActivity (A01) participants not yet present in course enrollments
        if (
            Schema::hasTable('supporting_activities')
            && Schema::hasTable('supporting_activity_participants')
        ) {
            $activityQuery = SupportingActivity::query()
                ->with(['participants.student'])
                ->where('activity_type_code', SupportingActivity::TYPE_KKN);

            if ($periodId !== null) {
                $activityQuery->where('ref_academic_period_id', $periodId);
            }

            foreach ($activityQuery->get() as $activity) {
                foreach ($activity->participants as $participant) {
                    $student = $participant->student;
                    if (! $student instanceof Student) {
                        continue;
                    }
                    if ($programIds !== [] && ! in_array((int) $student->study_program_id, $programIds, true)) {
                        continue;
                    }
                    $dedupeKey = 'id:'.$student->getKey();
                    if (isset($seenStudentKeys[$dedupeKey])) {
                        continue;
                    }
                    $seenStudentKeys[$dedupeKey] = true;

                    $rows[] = [
                        'no' => count($rows) + 1,
                        'nim' => (string) $student->nim,
                        'name' => (string) $student->full_name,
                        'sks' => '-',
                        'numeric_score_label' => '',
                        'letter_grade' => '',
                        'grade_point_label' => '',
                    ];
                }
            }
        }

        $kop = $this->buildInstitutionKop();
        $city = (string) ($kop['city'] ?: 'Indonesia');
        $printDateLabel = $this->formatIndonesianDateOnly(now('Asia/Jakarta'));

        $params = array_filter([
            'study_program_id' => $studyProgramId,
            'academic_period_id' => $periodId,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.kkn_grades.toolbar_title'),
            'heading' => __('academic_reports.kkn_grades.heading'),
            'subheading' => __('academic_reports.kkn_grades.subheading', ['period' => $periodUpper]),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => KknGradeReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.kkn-grades', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'study_program_name' => $studyProgramName,
                'period_upper' => $periodUpper,
            ],
            'rows' => $rows,
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'city_date_label' => sprintf('%s, %s', $city, $printDateLabel),
            'filename_slug' => 'nilai-kkn',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Cetak Nilai Perkuliahan (GET /academic/rep-nilaikuliah)
     * with dynamic grade components from lecture_class_evaluation_components / course_evaluation_components.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLectureGradesReportData(array $filters): array
    {
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null)
            ? (int) $filters['lecture_class_id']
            : (is_numeric($filters['class_id'] ?? null) ? (int) $filters['class_id'] : null);

        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : ($lectureClassId !== null ? null : $this->resolveDefaultAcademicPeriodId()));

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $filters['study_program_id'])
                    : ($lectureClassId !== null ? null : $this->resolveDefaultUnitKey())));

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $studentClassId = is_numeric($filters['student_class_id'] ?? null) ? (int) $filters['student_class_id'] : null;
        $gradeStatus = (string) ($filters['grade_status'] ?? 'all');
        $passStatus = (string) ($filters['pass_status'] ?? 'all');
        $useSignature = $this->resolveBooleanFilter($filters, 'use_signature', 'use_signature', false);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $hasClassEvalTable = Schema::hasTable('lecture_class_evaluation_components');
        $hasCourseEvalTable = Schema::hasTable('course_evaluation_components');
        $hasStudentScoresTable = Schema::hasTable('lecture_class_student_scores');

        $classes = collect();
        if (Schema::hasTable('lecture_classes')) {
            $relations = [
                'academicPeriod',
                'studyProgram',
                'course',
                'studentClass',
                'lecturers.employee',
                'enrollments',
            ];
            if ($hasClassEvalTable) {
                $relations[] = 'evaluationComponents.gradeElement';
            }
            if ($hasCourseEvalTable) {
                $relations[] = 'course.evaluationComponents.gradeElement';
            }
            if ($hasStudentScoresTable) {
                $relations[] = 'enrollments.scores';
            }

            $query = LectureClass::query()->withoutUnitScope()->with($relations);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($unitKey !== null) {
                $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
                if ($programIds !== []) {
                    $query->whereIn('study_program_id', $programIds);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($lecturerId !== null) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            if ($studentClassId !== null && Schema::hasColumn('lecture_classes', 'student_class_id')) {
                $query->where('student_class_id', $studentClassId);
            }

            if (Schema::hasColumn('lecture_classes', 'is_grade_locked')) {
                if ($gradeStatus === 'locked') {
                    $query->where('is_grade_locked', true);
                } elseif ($gradeStatus === 'unlocked') {
                    $query->where('is_grade_locked', false);
                }
            }
            if (Schema::hasColumn('lecture_classes', 'is_grade_published')) {
                if ($gradeStatus === 'published') {
                    $query->where('is_grade_published', true);
                } elseif ($gradeStatus === 'hidden') {
                    $query->where('is_grade_published', false);
                }
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
        }

        $now = now('Asia/Jakarta');
        $printedAtLabel = sprintf(
            '%s, %s, %s',
            $this->formatIndonesianDayName((int) $now->isoWeekday()),
            $this->formatIndonesianDateOnly($now),
            $now->format('H:i:s'),
        );

        $formattedClasses = [];
        $maxComponentCount = 0;

        foreach ($classes as $class) {
            $components = $this->resolveLectureClassGradeComponents($class, $hasClassEvalTable, $hasCourseEvalTable);

            $maxComponentCount = max($maxComponentCount, count($components));

            $enrollments = $class->enrollments
                ->sortBy(static fn (LectureClassEnrollment $e): string => (string) $e->student_nim)
                ->values();

            if ($passStatus === 'passed') {
                $enrollments = $enrollments->filter(static fn (LectureClassEnrollment $e): bool => $e->is_passed === true)->values();
            } elseif ($passStatus === 'failed') {
                $enrollments = $enrollments->filter(static fn (LectureClassEnrollment $e): bool => $e->is_passed === false)->values();
            }

            $studentRows = [];
            foreach ($enrollments as $enrollment) {
                $componentScores = $this->resolveEnrollmentComponentScores(
                    $enrollment,
                    $components,
                    $hasStudentScoresTable,
                    '-',
                );

                $infoParts = [];
                if ((bool) ($class->is_grade_locked ?? false)) {
                    $infoParts[] = __('academic_reports.lecture_grades.notes.locked');
                }
                if ((bool) ($enrollment->is_krs_edited ?? false)) {
                    $infoParts[] = __('academic_reports.lecture_grades.notes.krs_edited');
                }
                if (filled($enrollment->notes)) {
                    $infoParts[] = (string) $enrollment->notes;
                }

                $studentRows[] = [
                    'no' => count($studentRows) + 1,
                    'nim' => (string) $enrollment->student_nim,
                    'name' => (string) $enrollment->student_name,
                    'component_scores' => $componentScores,
                    'final_score_label' => $enrollment->final_score !== null
                        ? number_format((float) $enrollment->final_score, 2, '.', '')
                        : '-',
                    'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-',
                    'is_passed' => $enrollment->is_passed,
                    'passed_label' => $enrollment->is_passed === true
                        ? '✓'
                        : ($enrollment->is_passed === false ? '×' : ''),
                    'krs_edited_label' => (bool) ($enrollment->is_krs_edited ?? false)
                        ? __('academic_reports.lecture_grades.yes')
                        : '',
                    'info_label' => implode('; ', $infoParts),
                ];
            }

            $primaryLecturer = $class->lecturers->first()?->employee;
            $lecturerName = $primaryLecturer instanceof Employee
                ? (trim((string) $primaryLecturer->full_name_with_titles) ?: (string) $primaryLecturer->full_name)
                : '-';

            $signatureSrc = null;
            if ($useSignature && $primaryLecturer instanceof Employee && filled($primaryLecturer->signature_path)) {
                $signatureSrc = $this->encodePublicImageDataUri((string) $primaryLecturer->signature_path);
            }

            $program = $class->studyProgram;
            $programLabel = $program instanceof StudyProgram
                ? trim(sprintf('%s %s', (string) ($program->degree_level ?? ''), (string) ($program->name ?? '')))
                : '-';

            $formattedClasses[] = [
                'study_program_label' => $programLabel,
                'period_label' => (string) ($class->academicPeriod?->name ?? '-'),
                'course_name' => (string) ($class->course?->name ?? '-'),
                'course_code' => (string) ($class->course?->code ?? '-'),
                'class_group_label' => (string) ($class->studentClass?->name ?? '-'),
                'class_name' => (string) $class->name,
                'sks' => $this->formatCleanDecimalNumber($class->effective_credits),
                'lecturer_name' => $lecturerName,
                'signature_src' => $signatureSrc,
                'printed_at_label' => $printedAtLabel,
                'components' => $components,
                'rows' => $studentRows,
            ];
        }

        $requestedOrientation = strtolower((string) ($filters['orientation'] ?? ''));
        $orientation = $maxComponentCount > 5
            ? 'landscape'
            : (in_array($requestedOrientation, ['portrait', 'landscape'], true) ? $requestedOrientation : 'portrait');

        $kop = $this->buildInstitutionKop();
        $params = array_filter([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'lecture_class_id' => $lectureClassId,
            'lecturer_id' => $lecturerId,
            'student_class_id' => $studentClassId,
            'grade_status' => $gradeStatus !== 'all' ? $gradeStatus : null,
            'pass_status' => $passStatus !== 'all' ? $passStatus : null,
            'orientation' => $orientation,
            'use_signature' => $useSignature ? '1' : '0',
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.lecture_grades.toolbar_title'),
            'heading' => __('academic_reports.lecture_grades.heading'),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => LectureGradesReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.lecture-grades', array_merge($params, ['format' => 'pdf'])),
            'classes' => $formattedClasses,
            'filename_slug' => 'nilai-perkuliahan',
        ];
    }

    /**
     * Match a StudentSemesterStatus record against a semester status filter code or slug.
     */
    private function matchesSemesterStatusFilter(StudentSemesterStatus $status, string $filterValue): bool
    {
        $rawCode = $status->status_code instanceof BackedEnum
            ? (string) $status->status_code->value
            : (string) ($status->status_code ?? '');
        $rawSlug = (string) ($status->status ?? '');

        if (strcasecmp($rawCode, $filterValue) === 0 || strcasecmp($rawSlug, $filterValue) === 0) {
            return true;
        }

        $expectedSlug = StudentSemesterStatus::statusCodeToSlug($filterValue);

        return strcasecmp($rawSlug, $expectedSlug) === 0;
    }

    /**
     * Resolve displayed GPA value for a student according to gpa_type ('ipk_lulus', 'ipk', 'ips').
     *
     * @param  Collection<int, LectureClassEnrollment>|null  $passedEnrollments
     */
    private function resolveStudentDisplayedGpa(
        Student $student,
        ?StudentSemesterStatus $sss,
        string $gpaType,
        bool $hasIpkLulusCol,
        bool $hasPassedIpkCol,
        ?Collection $passedEnrollments,
    ): float {
        if ($gpaType === 'ips') {
            $raw = $sss instanceof StudentSemesterStatus ? (float) ($sss->ips ?? 0.0) : 0.0;

            return round(max(0.0, min(4.0, $raw)), 2);
        }

        $fallbackIpk = $sss instanceof StudentSemesterStatus
            ? ($sss->ipk !== null ? (float) $sss->ipk : ($sss->total_ipk !== null ? (float) $sss->total_ipk : (float) ($student->gpa ?? 0.0)))
            : (float) ($student->gpa ?? 0.0);

        if ($gpaType === 'ipk') {
            return round(max(0.0, min(4.0, $fallbackIpk)), 2);
        }

        // gpa_type === 'ipk_lulus'
        if ($hasIpkLulusCol && $sss instanceof StudentSemesterStatus && $sss->getAttribute('ipk_lulus') !== null) {
            return round(max(0.0, min(4.0, (float) $sss->getAttribute('ipk_lulus'))), 2);
        }

        if ($hasPassedIpkCol && $sss instanceof StudentSemesterStatus && (float) ($sss->passed_ipk ?? 0.0) > 0.0) {
            return round(max(0.0, min(4.0, (float) $sss->passed_ipk)), 2);
        }

        if ($passedEnrollments !== null && $passedEnrollments->isNotEmpty()) {
            $weightedSum = 0.0;
            $totalSks = 0.0;
            foreach ($passedEnrollments as $enrollment) {
                $sks = (float) ($enrollment->lectureClass?->effective_credits ?? 0.0);
                if ($sks > 0.0 && $enrollment->grade_point !== null) {
                    $weightedSum += $sks * (float) $enrollment->grade_point;
                    $totalSks += $sks;
                }
            }
            if ($totalSks > 0.0) {
                return round(max(0.0, min(4.0, $weightedSum / $totalSks)), 2);
            }
        }

        return round(max(0.0, min(4.0, $fallbackIpk)), 2);
    }

    /**
     * Normalize a tri-state boolean filter ('', 'filled'/'empty', 'locked'/'unlocked', '1'/'0').
     *
     * @param  list<string>  $truthy
     * @param  list<string>  $falsy
     */
    private function normalizeTriStateFilter(mixed $value, array $truthy, array $falsy): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) ($value ?? '')));
        if ($normalized === '' || $normalized === 'all') {
            return null;
        }

        if (in_array($normalized, $truthy, true)) {
            return true;
        }

        if (in_array($normalized, $falsy, true)) {
            return false;
        }

        return null;
    }

    /**
     * Format a float as an integer when whole or trimmed to at most 2 decimals (e.g. 0, 100, 75.5).
     */
    private function formatCleanDecimalNumber(float|int|string|null $value): string
    {
        $num = round((float) ($value ?? 0), 2);
        if ((float) (int) $num === $num) {
            return (string) (int) $num;
        }

        return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
    }

    /**
     * Return student count limit options for Laporan > Nilai > Ranking IPK.
     *
     * @return array<string, string>
     */
    public static function gpaRankingLimitOptions(): array
    {
        return [
            '' => __('academic_reports.gpa_ranking.limit_options.all'),
            '10' => '10',
            '20' => '20',
            '50' => '50',
            '100' => '100',
        ];
    }

    /**
     * Return searchable course options for Laporan > Nilai > Nilai MK per Periode.
     *
     * @return array<int, string>
     */
    public function getCourseOptionsForPeriodGrades(?string $unitKey = null): array
    {
        if (! Schema::hasTable('academic_courses')) {
            return [];
        }

        $query = Course::query()->withoutUnitScope();

        if (filled($unitKey)) {
            $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
            if ($programIds !== []) {
                $query->whereIn('study_program_id', $programIds);
            }
        }

        return $query
            ->orderBy('code')
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(static fn (Course $course): array => [
                (int) $course->getKey() => sprintf(
                    '%s - %s',
                    (string) ($course->code ?: '-'),
                    (string) ($course->name ?: '-'),
                ),
            ])
            ->all();
    }

    /**
     * Build payload for Laporan > Nilai > Nilai Mahasiswa (GET /academic/rep-nilaimhs).
     *
     * Reuses the shared dynamic grade-component helper from buildLectureGradesReportData()
     * so class evaluation weights and per-component student scores come from a single source of truth.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentGradeListReportData(array $filters): array
    {
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null)
            ? (int) $filters['lecture_class_id']
            : (is_numeric($filters['class_id'] ?? null) ? (int) $filters['class_id'] : null);

        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : ($lectureClassId !== null ? null : $this->resolveDefaultAcademicPeriodId()));

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $filters['study_program_id'])
                    : ($lectureClassId !== null ? null : $this->resolveDefaultUnitKey())));

        $studySystem = filled($filters['study_system'] ?? null)
            ? trim((string) $filters['study_system'])
            : (filled($filters['lecture_system_id'] ?? null) ? trim((string) $filters['lecture_system_id']) : null);

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $hasClassEvalTable = Schema::hasTable('lecture_class_evaluation_components');
        $hasCourseEvalTable = Schema::hasTable('course_evaluation_components');
        $hasStudentScoresTable = Schema::hasTable('lecture_class_student_scores');

        $classes = collect();
        if (Schema::hasTable('lecture_classes')) {
            $relations = [
                'academicPeriod',
                'studyProgram',
                'course',
                'lectureSystem',
                'lecturers.employee',
                'enrollments',
            ];
            if ($hasClassEvalTable) {
                $relations[] = 'evaluationComponents.gradeElement';
            }
            if ($hasCourseEvalTable) {
                $relations[] = 'course.evaluationComponents.gradeElement';
            }
            if ($hasStudentScoresTable) {
                $relations[] = 'enrollments.scores';
            }

            $query = LectureClass::query()->withoutUnitScope()->with($relations);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($unitKey !== null) {
                $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
                if ($programIds !== []) {
                    $query->whereIn('study_program_id', $programIds);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            if ($studySystem !== null && Schema::hasColumn('lecture_classes', 'lecture_system_id')) {
                if (is_numeric($studySystem)) {
                    $query->where('lecture_system_id', (int) $studySystem);
                } elseif (Schema::hasTable('ref_learning_systems')) {
                    $matchedIds = RefLearningSystem::query()
                        ->whereRaw('LOWER(code) = ?', [mb_strtolower($studySystem)])
                        ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($studySystem)])
                        ->pluck('id')
                        ->map(static fn (mixed $v): int => (int) $v)
                        ->all();

                    if ($matchedIds !== []) {
                        $query->whereIn('lecture_system_id', $matchedIds);
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                }
            }

            if ($lectureClassId !== null) {
                $query->whereKey($lectureClassId);
            }

            if ($lecturerId !== null) {
                $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
        }

        $formattedClasses = [];
        $maxComponentCount = 0;

        foreach ($classes as $class) {
            $components = $this->resolveLectureClassGradeComponents($class, $hasClassEvalTable, $hasCourseEvalTable);
            $maxComponentCount = max($maxComponentCount, count($components));

            $enrollments = $class->enrollments
                ->sortBy(static fn (LectureClassEnrollment $e): string => (string) $e->student_nim)
                ->values();

            $studentRows = [];
            foreach ($enrollments as $enrollment) {
                $componentScores = $this->resolveEnrollmentComponentScores(
                    $enrollment,
                    $components,
                    $hasStudentScoresTable,
                    '',
                );

                $notes = '';
                if (filled($enrollment->notes)) {
                    $notes = (string) $enrollment->notes;
                } elseif ($enrollment->is_passed === true) {
                    $notes = __('academic_reports.student_grade_list.passed_yes');
                } elseif ($enrollment->is_passed === false) {
                    $notes = __('academic_reports.student_grade_list.passed_no');
                }

                $studentRows[] = [
                    'no' => count($studentRows) + 1,
                    'nim' => (string) $enrollment->student_nim,
                    'name' => (string) $enrollment->student_name,
                    'component_scores' => $componentScores,
                    'numeric_score_label' => $enrollment->final_score !== null
                        ? number_format((float) $enrollment->final_score, 2, '.', '')
                        : '',
                    'grade_point_label' => $enrollment->grade_point !== null
                        ? number_format((float) $enrollment->grade_point, 2, '.', '')
                        : '',
                    'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '',
                    'notes' => $notes,
                ];
            }

            $lecturerNames = $class->lecturers
                ->map(static function (LectureClassLecturer $item): ?string {
                    $emp = $item->employee;
                    if (! $emp instanceof Employee) {
                        return null;
                    }

                    return trim((string) $emp->full_name_with_titles) ?: (string) $emp->full_name;
                })
                ->filter(static fn (?string $name): bool => filled($name))
                ->unique()
                ->values()
                ->all();

            $program = $class->studyProgram;
            $programLabel = $program instanceof StudyProgram
                ? trim(sprintf('%s %s', (string) ($program->degree_level ?? ''), (string) ($program->name ?? '')))
                : '-';

            $formattedClasses[] = [
                'study_program_label' => $programLabel,
                'period_label' => (string) ($class->academicPeriod?->name ?? '-'),
                'course_name' => (string) ($class->course?->name ?? '-'),
                'course_code' => (string) ($class->course?->code ?? '-'),
                'lecturer_name' => $lecturerNames !== [] ? implode(', ', $lecturerNames) : '-',
                'class_name' => (string) $class->name,
                'study_system_label' => (string) ($class->lectureSystem?->name ?? '-'),
                'components' => $components,
                'rows' => $studentRows,
            ];
        }

        $orientation = $maxComponentCount > 4 ? 'landscape' : 'portrait';
        $kop = $this->buildInstitutionKop();

        $params = array_filter([
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'study_system' => $studySystem,
            'lecture_class_id' => $lectureClassId,
            'lecturer_id' => $lecturerId,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.student_grade_list.toolbar_title'),
            'heading' => __('academic_reports.student_grade_list.heading'),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => StudentGradesReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.student-grade-list', array_merge($params, ['format' => 'pdf'])),
            'classes' => $formattedClasses,
            'filename_slug' => 'nilai-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Ranking IPK (GET /academic/rep-ipktertinggi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGpaRankingReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $filters['study_program_id'])
                    : $this->resolveDefaultUnitKey()));

        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : (filled($filters['cohort_year'] ?? null) ? trim((string) $filters['cohort_year']) : null);

        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : $this->resolveDefaultAcademicPeriodId());

        $admissionWave = filled($filters['admission_wave'] ?? null)
            ? trim((string) $filters['admission_wave'])
            : (filled($filters['admission_wave_id'] ?? null) ? trim((string) $filters['admission_wave_id']) : null);

        $studySystem = filled($filters['study_system'] ?? null)
            ? trim((string) $filters['study_system'])
            : (filled($filters['lecture_system_id'] ?? null) ? trim((string) $filters['lecture_system_id']) : null);

        $classGroup = filled($filters['class_group'] ?? null)
            ? trim((string) $filters['class_group'])
            : (filled($filters['student_class_id'] ?? null) ? trim((string) $filters['student_class_id']) : null);

        $admissionPath = filled($filters['admission_path'] ?? null)
            ? trim((string) $filters['admission_path'])
            : (filled($filters['admission_track_id'] ?? null) ? trim((string) $filters['admission_track_id']) : null);

        $concentrationFilter = filled($filters['concentration_id'] ?? null)
            ? trim((string) $filters['concentration_id'])
            : (filled($filters['concentration'] ?? null) ? trim((string) $filters['concentration']) : null);

        $rawLimit = $filters['limit'] ?? null;
        $limit = is_numeric($rawLimit) && (int) $rawLimit > 0 ? (int) $rawLimit : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;

        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $rows = [];

        if ($programIds !== [] && Schema::hasTable('academic_students')) {
            $studentQuery = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram'])
                ->whereIn('study_program_id', $programIds);

            if ($entryYear !== null) {
                $hasCohortCol = Schema::hasColumn('academic_students', 'cohort_year');
                $hasEntryYearCol = Schema::hasColumn('academic_students', 'entry_year');
                $hasEntryCodeCol = Schema::hasColumn('academic_students', 'entry_period_code');

                $studentQuery->where(static function (Builder $q) use ($entryYear, $hasCohortCol, $hasEntryYearCol, $hasEntryCodeCol): void {
                    $applied = false;
                    if ($hasCohortCol && is_numeric($entryYear)) {
                        $q->where('cohort_year', (int) $entryYear);
                        $applied = true;
                    }
                    if ($hasEntryYearCol) {
                        $applied ? $q->orWhere('entry_year', $entryYear) : $q->where('entry_year', $entryYear);
                        $applied = true;
                    }
                    if ($hasEntryCodeCol) {
                        $applied
                            ? $q->orWhere('entry_period_code', 'like', $entryYear.'%')
                            : $q->where('entry_period_code', 'like', $entryYear.'%');
                    }
                });
            }

            if ($admissionWave !== null) {
                if (is_numeric($admissionWave) && Schema::hasColumn('academic_students', 'admission_wave_id')) {
                    $studentQuery->where('admission_wave_id', (int) $admissionWave);
                } elseif (Schema::hasColumn('academic_students', 'admission_wave')) {
                    $studentQuery->where('admission_wave', $admissionWave);
                }
            }

            if ($studySystem !== null) {
                if (is_numeric($studySystem) && Schema::hasColumn('academic_students', 'lecture_system_id')) {
                    $studentQuery->where('lecture_system_id', (int) $studySystem);
                } elseif (Schema::hasColumn('academic_students', 'study_system')) {
                    $studentQuery->where('study_system', $studySystem);
                } elseif (Schema::hasColumn('academic_students', 'learning_system')) {
                    $studentQuery->where('learning_system', $studySystem);
                }
            }

            if ($classGroup !== null) {
                if (str_starts_with($classGroup, 'section:') && Schema::hasColumn('academic_students', 'student_class_id')) {
                    $studentQuery->where('student_class_id', (int) substr($classGroup, 8));
                } elseif (str_starts_with($classGroup, 'group:') && Schema::hasColumn('academic_students', 'class_group')) {
                    $studentQuery->where('class_group', substr($classGroup, 6));
                } elseif (is_numeric($classGroup) && Schema::hasColumn('academic_students', 'student_class_id')) {
                    $studentQuery->where('student_class_id', (int) $classGroup);
                } elseif (Schema::hasColumn('academic_students', 'class_group')) {
                    $studentQuery->where('class_group', $classGroup);
                }
            }

            if ($admissionPath !== null) {
                if (is_numeric($admissionPath) && Schema::hasColumn('academic_students', 'admission_track_id')) {
                    $studentQuery->where('admission_track_id', (int) $admissionPath);
                } elseif (Schema::hasColumn('academic_students', 'admission_path')) {
                    $studentQuery->where('admission_path', $admissionPath);
                }
            }

            if ($concentrationFilter !== null) {
                if (is_numeric($concentrationFilter) && Schema::hasColumn('academic_students', 'concentration_id')) {
                    $studentQuery->where('concentration_id', (int) $concentrationFilter);
                } elseif (Schema::hasColumn('academic_students', 'concentration')) {
                    $studentQuery->where('concentration', $concentrationFilter);
                }
            }

            $students = $studentQuery->orderBy('nim')->get();

            $hasSssTable = Schema::hasTable('student_semester_statuses');
            $statusMap = collect();
            if ($hasSssTable && $students->isNotEmpty()) {
                $sssQuery = StudentSemesterStatus::query()
                    ->whereIn('student_id', $students->pluck('id')->all());

                if ($periodId !== null) {
                    if (Schema::hasColumn('student_semester_statuses', 'ref_academic_period_id')) {
                        $sssQuery->where('ref_academic_period_id', $periodId);
                    } elseif (Schema::hasColumn('student_semester_statuses', 'academic_period_id')) {
                        $sssQuery->where('academic_period_id', $periodId);
                    }
                }

                $statusMap = $sssQuery
                    ->orderByDesc('id')
                    ->get()
                    ->unique('student_id')
                    ->keyBy('student_id');
            }

            $collected = [];
            foreach ($students as $student) {
                /** @var StudentSemesterStatus|null $sss */
                $sss = $statusMap->get($student->getKey());

                if ($hasSssTable && $periodId !== null && ! $sss instanceof StudentSemesterStatus) {
                    continue;
                }

                $ipkRaw = $sss instanceof StudentSemesterStatus
                    ? ($sss->ipk !== null ? (float) $sss->ipk : ($sss->total_ipk !== null ? (float) $sss->total_ipk : (float) ($student->gpa ?? 0.0)))
                    : (float) ($student->gpa ?? 0.0);
                $ipsRaw = $sss instanceof StudentSemesterStatus ? (float) ($sss->ips ?? 0.0) : 0.0;

                $ipk = round(max(0.0, min(4.0, $ipkRaw)), 2);
                $ips = round(max(0.0, min(4.0, $ipsRaw)), 2);

                $studentYear = $student->cohort_year !== null
                    ? (string) $student->cohort_year
                    : (filled($student->getAttribute('entry_year'))
                        ? (string) $student->getAttribute('entry_year')
                        : (filled($student->entry_period_code)
                            ? substr((string) $student->entry_period_code, 0, 4)
                            : '-'));

                $prodi = $student->studyProgram;
                $prodiLabel = $prodi instanceof StudyProgram
                    ? (string) ($prodi->formatted_name ?: $prodi->name)
                    : '-';

                $collected[] = [
                    'nim' => (string) $student->nim,
                    'name' => (string) $student->full_name,
                    'gender_code' => $this->resolveStudentGenderCode($student->gender),
                    'study_program_name' => $prodiLabel,
                    'entry_year' => $studentYear,
                    'ipk' => $ipk,
                    'ips' => $ips,
                    'ipk_label' => number_format($ipk, 2, '.', ''),
                    'ips_label' => number_format($ips, 2, '.', ''),
                ];
            }

            usort($collected, static function (array $a, array $b): int {
                $ipkCmp = $b['ipk'] <=> $a['ipk'];
                if ($ipkCmp !== 0) {
                    return $ipkCmp;
                }

                $ipsCmp = $b['ips'] <=> $a['ips'];
                if ($ipsCmp !== 0) {
                    return $ipsCmp;
                }

                return strcmp($a['nim'], $b['nim']);
            });

            if ($limit !== null) {
                $collected = array_slice($collected, 0, $limit);
            }

            foreach ($collected as $item) {
                $rows[] = array_merge(['no' => count($rows) + 1], $item);
            }
        }

        $classGroupOptions = $this->getClassGroupOptions();
        $classGroupLabel = __('academic_reports.common.all_label');
        if ($classGroup !== null) {
            $classGroupLabel = $classGroupOptions[$classGroup]
                ?? $classGroupOptions['section:'.$classGroup]
                ?? $classGroupOptions['group:'.$classGroup]
                ?? $classGroup;
        }

        $concentrationLabel = __('academic_reports.common.all_label');
        if ($concentrationFilter !== null) {
            if (is_numeric($concentrationFilter) && Schema::hasTable('ref_concentrations')) {
                $concentrationLabel = (string) (DB::table('ref_concentrations')->where('id', (int) $concentrationFilter)->value('name') ?: $concentrationFilter);
            } elseif (is_numeric($concentrationFilter) && Schema::hasTable('ref_study_concentrations')) {
                $concentrationLabel = (string) (RefStudyConcentration::query()->whereKey((int) $concentrationFilter)->value('name') ?: $concentrationFilter);
            } else {
                $concentrationLabel = $concentrationFilter;
            }
        }

        $limitLabel = $limit !== null
            ? __('academic_reports.gpa_ranking.limit_top', ['limit' => $limit])
            : __('academic_reports.gpa_ranking.limit_all');

        $kop = $this->buildInstitutionKop();
        $params = array_filter([
            'unit_key' => $unitKey,
            'entry_year' => $entryYear,
            'academic_period_id' => $periodId,
            'admission_wave' => $admissionWave,
            'study_system' => $studySystem,
            'class_group' => $classGroup,
            'admission_path' => $admissionPath,
            'limit' => $limit,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.gpa_ranking.toolbar_title'),
            'heading' => __('academic_reports.gpa_ranking.heading'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => GpaRankingReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.gpa-ranking', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'study_program_name' => $this->resolveUnitLabelFlexible($unitKey),
                'entry_year_label' => $entryYear !== null ? $entryYear : __('academic_reports.common.all_label'),
                'concentration_label' => $concentrationLabel,
                'period_label' => (string) ($period?->name ?: '-'),
                'limit_label' => $limitLabel,
                'class_group_label' => $classGroupLabel,
            ],
            'rows' => $rows,
            'filename_slug' => 'ranking-ipk',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Nilai MK per Periode (GET /academic/rep-nilaimk).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildCoursePeriodGradesReportData(array $filters): array
    {
        $courseId = is_numeric($filters['course_id'] ?? null) ? (int) $filters['course_id'] : null;
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : null);

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $filters['study_program_id'])
                    : null));

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $course = $courseId !== null && Schema::hasTable('academic_courses')
            ? Course::query()->withoutUnitScope()->find($courseId)
            : null;
        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $lecturer = $lecturerId !== null && Schema::hasTable('academic_lecturers')
            ? Employee::query()->withoutUnitScope()->find($lecturerId)
            : null;

        $rows = [];
        if (
            $course instanceof Course
            && Schema::hasTable('lecture_classes')
            && Schema::hasTable('lecture_class_enrollments')
        ) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with(['enrollments'])
                ->where('course_id', $course->getKey());

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($unitKey !== null) {
                $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
                if ($programIds !== []) {
                    $classQuery->whereIn('study_program_id', $programIds);
                } else {
                    $classQuery->whereRaw('1 = 0');
                }
            }

            if ($lecturerId !== null) {
                $classQuery->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $collected = [];
            foreach ($classQuery->orderBy('id')->get() as $class) {
                foreach ($class->enrollments as $enrollment) {
                    $hasLetter = filled($enrollment->grade_letter);
                    $hasScore = $enrollment->final_score !== null;

                    if ($hasLetter && $hasScore) {
                        $gradeDisplay = sprintf(
                            '%s (%s)',
                            (string) $enrollment->grade_letter,
                            number_format((float) $enrollment->final_score, 2, '.', ''),
                        );
                    } elseif ($hasLetter) {
                        $gradeDisplay = (string) $enrollment->grade_letter;
                    } elseif ($hasScore) {
                        $gradeDisplay = number_format((float) $enrollment->final_score, 2, '.', '');
                    } else {
                        $gradeDisplay = '';
                    }

                    $passedLabel = '';
                    if ($enrollment->is_passed === true) {
                        $passedLabel = __('academic_reports.course_period_grades.passed_yes');
                    } elseif ($enrollment->is_passed === false) {
                        $passedLabel = __('academic_reports.course_period_grades.passed_no');
                    }

                    $collected[] = [
                        'nim' => (string) $enrollment->student_nim,
                        'name' => (string) $enrollment->student_name,
                        'grade_display' => $gradeDisplay,
                        'passed_label' => $passedLabel,
                    ];
                }
            }

            usort($collected, static fn (array $a, array $b): int => strcmp($a['nim'], $b['nim']));
            $rows = $collected;
        }

        $courseCode = $course instanceof Course
            ? sprintf('%s - %s', (string) ($course->code ?: '-'), (string) ($course->name ?: '-'))
            : '-';

        $studyProgramLabel = $unitKey !== null
            ? $this->resolveUnitLabelFlexible($unitKey)
            : __('academic_reports.common.all_label');

        $periodLabel = $period instanceof AcademicPeriod
            ? (string) $period->name
            : __('academic_reports.course_period_grades.all_periods');

        $lecturerLabel = $lecturer instanceof Employee
            ? (trim((string) $lecturer->full_name_with_titles) ?: (string) $lecturer->full_name)
            : __('academic_reports.course_period_grades.all_lecturers');

        $kop = $this->buildInstitutionKop();
        $params = array_filter([
            'course_id' => $courseId,
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'lecturer_id' => $lecturerId,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.course_period_grades.toolbar_title'),
            'heading' => __('academic_reports.course_period_grades.heading'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => CoursePeriodGradesReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.course-period-grades', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'course_code' => $courseCode,
                'study_program_label' => $studyProgramLabel,
                'period_label' => $periodLabel,
                'lecturer_label' => $lecturerLabel,
            ],
            'rows' => $rows,
            'filename_slug' => 'nilai-mk-per-periode',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Laporan Kunci Nilai Perkuliahan (GET /academic/rep-kuncinilai).
     *
     * Aggregates distinct executor users, lock actions, and unlock actions per class from
     * lecture_class_grade_logs (when present), gracefully defaulting counts to 0 otherwise.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGradeLockReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null)
                ? (int) $filters['period_id']
                : $this->resolveDefaultAcademicPeriodId());

        $unitKey = filled($filters['unit_key'] ?? null)
            ? (string) $filters['unit_key']
            : (filled($filters['unit'] ?? null)
                ? (string) $filters['unit']
                : (is_numeric($filters['study_program_id'] ?? null)
                    ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $filters['study_program_id'])
                    : $this->resolveDefaultUnitKey()));

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $period = $periodId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;

        $programIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $rows = [];
        $totalLockCount = 0;
        $totalUnlockCount = 0;

        if ($programIds !== [] && Schema::hasTable('lecture_classes')) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'course'])
                ->whereIn('study_program_id', $programIds);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            $classes = $classQuery->get()->sort(static function (LectureClass $a, LectureClass $b): int {
                $prodiCmp = strcmp((string) ($a->studyProgram?->name ?? ''), (string) ($b->studyProgram?->name ?? ''));
                if ($prodiCmp !== 0) {
                    return $prodiCmp;
                }

                $codeCmp = strcmp((string) ($a->course?->code ?? ''), (string) ($b->course?->code ?? ''));
                if ($codeCmp !== 0) {
                    return $codeCmp;
                }

                return strcmp((string) $a->name, (string) $b->name);
            })->values();

            $classIds = $classes->pluck('id')->map(static fn (mixed $v): int => (int) $v)->all();

            $lockStatsByClass = [];
            if (
                $classIds !== []
                && Schema::hasTable('lecture_class_grade_logs')
                && Schema::hasColumn('lecture_class_grade_logs', 'action_type')
            ) {
                $logs = LectureClassGradeLog::query()
                    ->whereIn('lecture_class_id', $classIds)
                    ->whereIn('action_type', [
                        LectureClassGradeLog::ACTION_LOCK,
                        LectureClassGradeLog::ACTION_UNLOCK,
                    ])
                    ->get(['lecture_class_id', 'user_id', 'action_type']);

                foreach ($logs->groupBy('lecture_class_id') as $cid => $classLogs) {
                    $lockCount = $classLogs->where('action_type', LectureClassGradeLog::ACTION_LOCK)->count();
                    $unlockCount = $classLogs->where('action_type', LectureClassGradeLog::ACTION_UNLOCK)->count();
                    $executorCount = $classLogs
                        ->pluck('user_id')
                        ->filter(static fn (mixed $uid): bool => $uid !== null)
                        ->unique()
                        ->count();

                    $lockStatsByClass[(int) $cid] = [
                        'executor_count' => $executorCount,
                        'lock_count' => $lockCount,
                        'unlock_count' => $unlockCount,
                    ];
                }
            }

            foreach ($classes as $class) {
                $stats = $lockStatsByClass[(int) $class->getKey()] ?? [
                    'executor_count' => 0,
                    'lock_count' => 0,
                    'unlock_count' => 0,
                ];

                $program = $class->studyProgram;
                $level = trim((string) ($program?->degree_level ?? ''));
                $prodiName = trim((string) ($program?->name ?? ''));
                $studyProgramLabel = $level !== '' && $prodiName !== ''
                    ? sprintf('%s - %s', $level, $prodiName)
                    : ($prodiName !== '' ? $prodiName : '-');

                $courseLabel = sprintf(
                    '%s - %s (%s)',
                    (string) ($class->course?->code ?? '-'),
                    (string) ($class->course?->name ?? '-'),
                    (string) $class->name,
                );

                $totalLockCount += $stats['lock_count'];
                $totalUnlockCount += $stats['unlock_count'];

                $rows[] = [
                    'no' => count($rows) + 1,
                    'study_program_label' => $studyProgramLabel,
                    'course_label' => $courseLabel,
                    'executor_count' => $stats['executor_count'],
                    'lock_count' => $stats['lock_count'],
                    'unlock_count' => $stats['unlock_count'],
                ];
            }
        }

        $kop = $this->buildInstitutionKop();
        $params = array_filter([
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.grade_lock.toolbar_title'),
            'heading' => __('academic_reports.grade_lock.heading'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $kop,
            'back_url' => GradeLockReportPage::getUrl(panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.grade-lock', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'period_label' => (string) ($period?->name ?: '-'),
                'unit_label' => $this->resolveUnitLabelFlexible($unitKey),
            ],
            'rows' => $rows,
            'totals' => [
                'total_lock_count' => $totalLockCount,
                'total_unlock_count' => $totalUnlockCount,
            ],
            'filename_slug' => 'kunci-nilai-perkuliahan',
        ];
    }

    /**
     * Resolve dynamic grade evaluation components for a LectureClass from a single source of truth
     * (lecture_class_evaluation_components with fallback to course_evaluation_components).
     *
     * @return list<array{id: ?int, name: string, label: string, weight_label: string}>
     */
    private function resolveLectureClassGradeComponents(
        LectureClass $class,
        bool $hasClassEvalTable,
        bool $hasCourseEvalTable,
    ): array {
        $components = [];

        if ($hasClassEvalTable && $class->relationLoaded('evaluationComponents') && $class->evaluationComponents->isNotEmpty()) {
            foreach ($class->evaluationComponents as $comp) {
                /** @var LectureClassEvaluationComponent $comp */
                $label = mb_strtoupper(trim((string) ($comp->gradeElement?->name ?: ($comp->evaluation_type_code ?: 'KOMPONEN'))));
                $components[] = [
                    'id' => (int) $comp->getKey(),
                    'name' => $label,
                    'label' => $label,
                    'weight_label' => '('.number_format((float) $comp->weight, 2, ',', '').'%)',
                ];
            }
        } elseif ($hasCourseEvalTable && $class->course !== null && $class->course->relationLoaded('evaluationComponents') && $class->course->evaluationComponents->isNotEmpty()) {
            foreach ($class->course->evaluationComponents as $comp) {
                /** @var CourseEvaluationComponent $comp */
                $label = mb_strtoupper(trim((string) ($comp->gradeElement?->name ?: ($comp->custom_name ?: ($comp->evaluation_type_code ?: 'KOMPONEN')))));
                $components[] = [
                    'id' => null,
                    'name' => $label,
                    'label' => $label,
                    'weight_label' => '('.number_format((float) $comp->weight, 2, ',', '').'%)',
                ];
            }
        }

        return $components;
    }

    /**
     * Map an enrollment's component scores to an indexed array aligned with the resolved components.
     *
     * @param  list<array{id: ?int, name: string, label: string, weight_label: string}>  $components
     * @return list<string>
     */
    private function resolveEnrollmentComponentScores(
        LectureClassEnrollment $enrollment,
        array $components,
        bool $hasStudentScoresTable,
        string $emptyPlaceholder = '',
    ): array {
        $scoresByComponentId = [];
        if ($hasStudentScoresTable && $enrollment->relationLoaded('scores')) {
            foreach ($enrollment->scores as $scoreRow) {
                /** @var LectureClassStudentScore $scoreRow */
                $scoresByComponentId[(int) $scoreRow->lecture_class_evaluation_component_id] = $scoreRow->score;
            }
        }

        $componentScores = [];
        foreach ($components as $comp) {
            $compId = $comp['id'];
            if ($compId !== null && array_key_exists($compId, $scoresByComponentId) && $scoresByComponentId[$compId] !== null) {
                $componentScores[] = number_format((float) $scoresByComponentId[$compId], 2, '.', '');
            } else {
                $componentScores[] = $emptyPlaceholder;
            }
        }

        return $componentScores;
    }

    /**
     * Safely unwrap a student gender value (Gender BackedEnum or raw string) into Indonesian 'L' / 'P'.
     */
    private function resolveStudentGenderCode(mixed $gender): string
    {
        $raw = $gender instanceof BackedEnum
            ? (string) $gender->value
            : (string) ($gender ?? '');

        return match (strtoupper(trim($raw))) {
            'M', 'L', 'LAKI-LAKI', 'MALE' => 'L',
            'F', 'P', 'PEREMPUAN', 'FEMALE' => 'P',
            default => '-',
        };
    }

    /**
     * Return Study Program filter options with a leading "Semua" choice for Rekap KRS.
     *
     * @return array<string, string>
     */
    public function getKrsRecapStudyProgramOptions(): array
    {
        return array_merge(
            ['all' => __('academic_reports.krs_recap.all_study_programs')],
            $this->getHierarchicalUnitOptions(),
        );
    }

    /**
     * Return KRS status dropdown options for Laporan > Administrasi > Status Semester Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function studentSemesterKrsStatusOptions(): array
    {
        return [
            StudentSemesterStatus::KRS_APPROVED => __('academic_reports.student_semester_status.krs_labels.approved'),
            StudentSemesterStatus::KRS_PENDING => __('academic_reports.student_semester_status.krs_labels.pending'),
            StudentSemesterStatus::KRS_NOT_SUBMITTED => __('academic_reports.student_semester_status.krs_labels.not_submitted'),
        ];
    }

    /**
     * Return per-page chunking options for Laporan > Administrasi > Status Semester Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function studentSemesterPerPageOptions(): array
    {
        return [
            '10' => '10',
            '25' => '25',
            '50' => '50',
            '100' => '100',
            'all' => __('academic_reports.common.all_label'),
        ];
    }

    /**
     * Return human-readable student status options for Jumlah Mahasiswa Per Status (keyed by StudentStatusCode value).
     *
     * @return array<string, string>
     */
    public static function studentCountStatusOptions(): array
    {
        $options = [];

        foreach (StudentStatusCode::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    /**
     * Build payload for Laporan > Administrasi > Rekap Kuesioner (GET /academic/rep-rekapangket).
     * One A4 portrait block per matching teaching lecturer with per-class scale question counts,
     * lecturer totals, EDOM predicate via resolveEdomPredicate(), and open feedback comments.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildQuestionnaireRecapReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $homebaseUnitKey = filled($filters['homebase_unit_key'] ?? null)
            ? trim((string) $filters['homebase_unit_key'])
            : (filled($filters['unit_key'] ?? null)
                ? trim((string) $filters['unit_key'])
                : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey()));

        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodLabel = $this->resolvePeriodName($periodId);

        $hasQuestionsTable = Schema::hasTable('questionnaire_questions');
        $hasAnswersScaleTable = Schema::hasTable('questionnaire_answers');
        $hasResponsesTable = Schema::hasTable('lecture_class_questionnaire_answers');

        // 1. Load active scale questions & answer scale columns for the selected period
        $scaleQuestions = collect();
        if ($hasQuestionsTable) {
            $qQuery = QuestionnaireQuestion::query()->where('is_active', true);

            if ($periodId !== null && Schema::hasColumn('questionnaire_questions', 'ref_academic_period_id')) {
                $qQuery->where('ref_academic_period_id', $periodId);
            }

            $allQuestions = $qQuery->orderBy('sort_order')->orderBy('id')->get();
            $scaleQuestions = $allQuestions
                ->filter(static fn (QuestionnaireQuestion $q): bool => ! (bool) ($q->is_essay || $q->question_type === QuestionnaireQuestion::TYPE_OPEN))
                ->values();
        }

        /** @var list<array{score: int, label: string}> $scaleColumns */
        $scaleColumns = [];
        $detectedMaxScale = null;
        if ($hasAnswersScaleTable) {
            $aQuery = QuestionnaireAnswer::query();
            if ($periodId !== null && Schema::hasColumn('questionnaire_answers', 'ref_academic_period_id')) {
                $aQuery->where('ref_academic_period_id', $periodId);
            }

            $scaleColumns = $aQuery
                ->orderBy('score')
                ->orderBy('sort_order')
                ->get()
                ->unique('score')
                ->map(static fn (QuestionnaireAnswer $opt): array => [
                    'score' => (int) $opt->score,
                    'label' => (string) $opt->label,
                ])
                ->values()
                ->all();

            if ($scaleColumns !== []) {
                $maxScoreVal = max(array_column($scaleColumns, 'score'));
                if ($maxScoreVal > 0) {
                    $detectedMaxScale = (float) $maxScoreVal;
                }
            }
        }

        // Load period-specific custom predicate bands if configured in ref_lecturer_predicates
        $predicateBands = [];
        if ($periodId !== null && Schema::hasTable('ref_lecturer_predicates')) {
            $predicateBands = RefLecturerPredicate::query()
                ->where('ref_academic_period_id', $periodId)
                ->orderByDesc('min_score')
                ->get()
                ->map(static fn (RefLecturerPredicate $p): array => [
                    'name' => (string) $p->name,
                    'min_score' => (float) $p->min_score,
                    'max_score' => (float) $p->max_score,
                ])
                ->all();
        }

        // 2. Collect teaching lecturers matching homebase unit in the period
        $homebaseProgramIds = filled($homebaseUnitKey) ? $this->resolveStudyProgramIdsFlexible($homebaseUnitKey) : [];
        $isUniversityRoot = is_string($homebaseUnitKey) && str_starts_with($homebaseUnitKey, 'university:');
        $isFacultyRoot = is_string($homebaseUnitKey) && str_starts_with($homebaseUnitKey, 'faculty:');
        $selectedFacultyId = $isFacultyRoot ? (int) substr($homebaseUnitKey, strlen('faculty:')) : null;

        /** @var array<int, array{employee: Employee, classes: list<LectureClass>}> $lecturersMap */
        $lecturersMap = [];
        $matchedClassIds = [];

        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_lecturers')) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->with(['course', 'studyProgram', 'lecturers.employee.homebaseProgram']);

            if ($periodId !== null) {
                $classQuery->where('ref_academic_period_id', $periodId);
            }

            if ($lecturerId !== null) {
                $classQuery->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
            }

            $classes = $classQuery->get();

            foreach ($classes as $class) {
                foreach ($class->lecturers as $assignment) {
                    $emp = $assignment->employee;
                    if (! $emp instanceof Employee) {
                        continue;
                    }

                    $empId = (int) $emp->getKey();
                    if ($lecturerId !== null && $empId !== $lecturerId) {
                        continue;
                    }

                    if (! $this->employeeMatchesHomebaseUnit($emp, $homebaseProgramIds, $isUniversityRoot, $isFacultyRoot, $selectedFacultyId)) {
                        continue;
                    }

                    $lecturersMap[$empId] ??= [
                        'employee' => $emp,
                        'classes' => [],
                    ];

                    $alreadyAdded = false;
                    foreach ($lecturersMap[$empId]['classes'] as $existingClass) {
                        if ((int) $existingClass->getKey() === (int) $class->getKey()) {
                            $alreadyAdded = true;
                            break;
                        }
                    }

                    if (! $alreadyAdded) {
                        $lecturersMap[$empId]['classes'][] = $class;
                    }

                    $matchedClassIds[(int) $class->getKey()] = (int) $class->getKey();
                }
            }
        }

        // If a specific lecturer was selected and had no classes in period, still render their block cleanly
        if ($lecturerId !== null && ! isset($lecturersMap[$lecturerId]) && Schema::hasTable('academic_lecturers')) {
            $emp = Employee::query()->withoutUnitScope()->with('homebaseProgram')->find($lecturerId);
            if ($emp instanceof Employee) {
                $lecturersMap[$lecturerId] = [
                    'employee' => $emp,
                    'classes' => [],
                ];
            }
        }

        // 3. Batch-fetch questionnaire answers (scale scores & open-text comments)
        /** @var array<int, array<int, Collection<int, LectureClassQuestionnaireAnswer>>> $responsesByLecturerClass */
        $responsesByLecturerClass = [];
        if ($hasResponsesTable && $matchedClassIds !== [] && $lecturersMap !== []) {
            $responses = LectureClassQuestionnaireAnswer::query()
                ->whereIn('lecture_class_id', array_values($matchedClassIds))
                ->whereIn('employee_id', array_keys($lecturersMap))
                ->orderBy('id')
                ->get();

            foreach ($responses as $ans) {
                $empId = (int) $ans->employee_id;
                $cid = (int) $ans->lecture_class_id;
                $responsesByLecturerClass[$empId][$cid] ??= collect();
                $responsesByLecturerClass[$empId][$cid]->push($ans);
            }
        }

        // Sort lecturers by full_name ASC
        uasort($lecturersMap, static function (array $a, array $b): int {
            $nameCmp = strcasecmp((string) $a['employee']->full_name, (string) $b['employee']->full_name);

            return $nameCmp !== 0 ? $nameCmp : ((int) $a['employee']->getKey() <=> (int) $b['employee']->getKey());
        });

        $hasAnswerTextCol = $hasResponsesTable && Schema::hasColumn('lecture_class_questionnaire_answers', 'answer_text');
        $hasScaleColumns = count($scaleColumns) > 0;
        $valueColspan = max(1, count($scaleColumns));
        $tableColspan = 2 + $valueColspan;

        $lecturersPayload = [];

        foreach ($lecturersMap as $empId => $entry) {
            /** @var Employee $employee */
            $employee = $entry['employee'];
            /** @var list<LectureClass> $empClasses */
            $empClasses = $entry['classes'];

            // Sort classes by course_name ASC, class_name ASC
            usort($empClasses, static function (LectureClass $a, LectureClass $b): int {
                $courseCmp = strcasecmp((string) ($a->course?->name ?? ''), (string) ($b->course?->name ?? ''));
                if ($courseCmp !== 0) {
                    return $courseCmp;
                }

                return strcasecmp((string) $a->name, (string) $b->name);
            });

            $nip = filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-');
            $homebaseProgram = $employee->homebaseProgram;
            $homebaseLabel = $homebaseProgram instanceof StudyProgram
                ? trim(sprintf('%s %s', (string) ($homebaseProgram->degree_level ?? ''), (string) ($homebaseProgram->name ?? '')))
                : (string) ($employee->homebase_label ?: '-');
            if ($homebaseLabel === '') {
                $homebaseLabel = '-';
            }

            $classesPayload = [];
            $lecturerClassValues = [];
            $lecturerTotalAnswers = 0;
            $lecturerTotalRespondents = 0;
            $comments = [];

            foreach ($empClasses as $class) {
                $cid = (int) $class->getKey();
                $classResponses = $responsesByLecturerClass[$empId][$cid] ?? collect();
                $classRespondents = $classResponses->pluck('lecture_class_enrollment_id')->filter()->unique()->count();
                $lecturerTotalRespondents += $classRespondents;

                // Collect open-text feedback comments from answer_text when present
                if ($hasAnswerTextCol) {
                    foreach ($classResponses as $ans) {
                        $text = trim((string) ($ans->answer_text ?? ''));
                        if ($text !== '') {
                            $comments[] = [
                                'no' => count($comments) + 1,
                                'comment_text' => $text,
                            ];
                        }
                    }
                }

                $questionRows = [];
                $classAnswerCount = 0;
                $classScoreSum = 0.0;

                foreach ($scaleQuestions as $qIdx => $question) {
                    $qResp = $classResponses->where('questionnaire_question_id', $question->getKey());
                    $optionCounts = [];

                    foreach ($scaleColumns as $col) {
                        $optionCounts[] = $qResp->where('score', $col['score'])->count();
                    }

                    $scoredResp = $qResp->whereNotNull('score');
                    $classAnswerCount += $scoredResp->count();
                    $classScoreSum += (float) $scoredResp->sum('score');

                    $questionRows[] = [
                        'no' => $qIdx + 1,
                        'question_text' => (string) $question->question_text,
                        'option_counts' => $optionCounts,
                    ];
                }

                $lecturerTotalAnswers += $classAnswerCount;

                $classValue = $classAnswerCount > 0 ? round($classScoreSum / $classAnswerCount, 2) : 0.0;
                $lecturerClassValues[] = $classValue;

                $classesPayload[] = [
                    'class_heading' => sprintf(
                        '%s (%s)',
                        (string) ($class->course?->name ?: '-'),
                        (string) ($class->name ?: '-'),
                    ),
                    'scale_columns' => $scaleColumns,
                    'has_scale_columns' => $hasScaleColumns,
                    'value_colspan' => $valueColspan,
                    'table_colspan' => $tableColspan,
                    'questions' => $questionRows,
                    'total_answers' => ($scaleQuestions->isNotEmpty() && $classAnswerCount > 0) ? $classAnswerCount : '',
                    'total_score' => ($scaleQuestions->isNotEmpty() && $classAnswerCount > 0) ? $this->formatCleanNumber($classScoreSum) : '',
                    'class_value' => $classAnswerCount > 0 ? $classValue : 0,
                    'class_value_label' => $classAnswerCount > 0 ? number_format($classValue, 2, '.', '') : '0',
                    'class_avg_label' => number_format($classValue, 2, '.', ''),
                ];
            }

            $totalValue = count($lecturerClassValues) > 0 ? round(array_sum($lecturerClassValues), 2) : 0.0;
            $overallAvg = count($lecturerClassValues) > 0 ? round($totalValue / count($lecturerClassValues), 2) : 0.0;

            $predicate = ($lecturerTotalAnswers > 0 && $lecturerTotalRespondents > 0)
                ? $this->resolveEdomPredicate($overallAvg, $lecturerTotalRespondents, $detectedMaxScale, $predicateBands)
                : '';

            $lecturersPayload[] = [
                'period_label' => $periodLabel,
                'homebase_label' => $homebaseLabel,
                'nip' => $nip,
                'lecturer_name' => $employee->full_name_with_titles,
                'classes' => $classesPayload,
                'total_value' => $lecturerTotalAnswers > 0 ? $totalValue : 0,
                'total_value_label' => $lecturerTotalAnswers > 0 ? number_format($totalValue, 2, '.', '') : '0',
                'overall_avg_label' => number_format($overallAvg, 2, '.', ''),
                'predicate' => $predicate,
                'comments' => $comments,
                'value_colspan' => $valueColspan,
                'table_colspan' => $tableColspan,
            ];
        }

        $params = array_filter([
            'homebase_unit_key' => $homebaseUnitKey,
            'academic_period_id' => $periodId,
            'lecturer_id' => $lecturerId,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.questionnaire_recap.toolbar_title'),
            'heading' => __('academic_reports.questionnaire_recap.heading'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'back_url' => QuestionnaireRecapReportPage::getUrl([], panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.questionnaire-recap', array_merge($params, ['format' => 'pdf'])),
            'lecturers' => $lecturersPayload,
            'filename_slug' => 'rekap-kuesioner',
        ];
    }

    /**
     * Build payload for Laporan > Administrasi > Rekap KRS (GET /academic/rep-rekapkrs).
     * Reuses the exact KRS taken/validated logic from buildKrsStatusReportData (rep_krsmhs)
     * grouped by (study_program_id, entry_year) with grand totals & clean percentages.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildKrsRecapReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $rawProgram = $filters['study_program_id'] ?? ($filters['unit_key'] ?? ($filters['unit'] ?? 'all'));
        $rawProgramStr = is_scalar($rawProgram) ? trim((string) $rawProgram) : 'all';
        $isAllPrograms = $rawProgramStr === '' || strtolower($rawProgramStr) === 'all';
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $periodName = $this->resolvePeriodName($periodId);

        $targetProgramIds = null;
        if (! $isAllPrograms) {
            $targetProgramIds = $this->resolveStudyProgramIdsFlexible($rawProgramStr);
        }

        $grouped = [];

        if (Schema::hasTable('academic_students')) {
            $query = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty', 'semesterStatuses']);

            if ($targetProgramIds !== null) {
                if ($targetProgramIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $targetProgramIds);
                }
            }

            $students = $query->get();

            $enrolledSksByStudent = [];
            if ($periodId !== null && $students->isNotEmpty() && Schema::hasTable('lecture_class_enrollments')) {
                $enrollments = LectureClassEnrollment::query()
                    ->whereIn('student_id', $students->pluck('id')->all())
                    ->whereHas('lectureClass', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                    ->with('lectureClass.course')
                    ->get();

                foreach ($enrollments as $enrollment) {
                    $sid = (int) $enrollment->student_id;
                    $enrolledSksByStudent[$sid] = ($enrolledSksByStudent[$sid] ?? 0)
                        + $this->progressService->resolveEnrollmentCredits($enrollment);
                }
            }

            foreach ($students as $student) {
                $sid = (int) $student->getKey();
                $program = $student->studyProgram;
                $pid = (int) ($student->study_program_id ?? 0);

                $entryYear = (string) ($student->cohort_year ?: (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-'));
                $groupKey = $pid.'|'.$entryYear;

                if (! isset($grouped[$groupKey])) {
                    $facultyName = trim((string) ($program?->faculty?->name ?? ''));
                    $level = trim((string) ($program?->degree_level ?? ''));
                    $prodiName = trim((string) ($program?->name ?? ''));
                    $prodiLabel = ($level !== '' && $prodiName !== '')
                        ? sprintf('%s - %s', $level, $prodiName)
                        : ($prodiName !== '' ? $prodiName : '-');

                    $grouped[$groupKey] = [
                        'faculty_sort' => $facultyName,
                        'level_sort' => $level,
                        'prodi_sort' => $prodiName,
                        'study_program_label' => $prodiLabel,
                        'entry_year' => $entryYear,
                        'taken_valid' => 0,
                        'taken_unvalid' => 0,
                        'not_taken' => 0,
                        'total' => 0,
                    ];
                }

                // Exact KRS taken / validated determination matching buildKrsStatusReportData (rep_krsmhs)
                /** @var StudentSemesterStatus|null $akm */
                $akm = $periodId !== null
                    ? $student->semesterStatuses->firstWhere('ref_academic_period_id', $periodId)
                    : null;

                $enrolledSks = $enrolledSksByStudent[$sid] ?? 0;
                $totalSks = $enrolledSks > 0 ? $enrolledSks : (int) ($akm?->semester_credits ?? 0);

                $hasTakenKrs = $enrolledSks > 0
                    || $totalSks > 0
                    || (bool) ($akm?->is_krs_submitted ?? false)
                    || (bool) ($akm?->is_krs_approved ?? false);

                $isValidated = (bool) ($akm?->is_krs_approved ?? false)
                    || ($akm instanceof StudentSemesterStatus && $akm->krs_status === StudentSemesterStatus::KRS_APPROVED);

                if (! $hasTakenKrs) {
                    $grouped[$groupKey]['not_taken']++;
                } elseif ($isValidated) {
                    $grouped[$groupKey]['taken_valid']++;
                } else {
                    $grouped[$groupKey]['taken_unvalid']++;
                }

                $grouped[$groupKey]['total']++;
            }
        }

        // Order by faculty/level/prodi ASC, entry_year ASC
        uasort($grouped, static function (array $a, array $b): int {
            $facCmp = strcasecmp($a['faculty_sort'], $b['faculty_sort']);
            if ($facCmp !== 0) {
                return $facCmp;
            }

            $lvlCmp = strcasecmp($a['level_sort'], $b['level_sort']);
            if ($lvlCmp !== 0) {
                return $lvlCmp;
            }

            $prodiCmp = strcasecmp($a['prodi_sort'], $b['prodi_sort']);
            if ($prodiCmp !== 0) {
                return $prodiCmp;
            }

            return strcmp((string) $a['entry_year'], (string) $b['entry_year']);
        });

        $rows = [];
        $sumTakenValid = 0;
        $sumTakenUnvalid = 0;
        $sumNotTaken = 0;
        $grandTotal = 0;

        foreach ($grouped as $item) {
            $sumTakenValid += $item['taken_valid'];
            $sumTakenUnvalid += $item['taken_unvalid'];
            $sumNotTaken += $item['not_taken'];
            $grandTotal += $item['total'];

            $rows[] = [
                'no' => count($rows) + 1,
                'study_program_label' => $item['study_program_label'],
                'entry_year' => $item['entry_year'],
                'taken_valid' => $item['taken_valid'],
                'taken_unvalid' => $item['taken_unvalid'],
                'not_taken' => $item['not_taken'],
                'total' => $item['total'],
            ];
        }

        $formatPct = static function (int $part, int $whole): string {
            if ($whole <= 0) {
                return '0%';
            }
            $pct = ($part / $whole) * 100;
            $clean = rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.');

            return ($clean === '' ? '0' : $clean).'%';
        };

        $params = array_filter([
            'academic_period_id' => $periodId,
            'study_program_id' => $isAllPrograms ? 'all' : $rawProgramStr,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.krs_recap.toolbar_title'),
            'heading' => __('academic_reports.krs_recap.heading'),
            'period_subheading' => __('academic_reports.krs_recap.period_subheading', ['period' => mb_strtoupper($periodName)]),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'back_url' => KrsRecapReportPage::getUrl([], panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.krs-recap', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'period_label' => $periodName,
                'study_program_label' => $isAllPrograms
                    ? __('academic_reports.krs_recap.all_study_programs')
                    : (is_numeric($rawProgramStr)
                        ? $this->resolveUnitLabelFlexible('study_program:'.$rawProgramStr)
                        : $this->resolveUnitLabelFlexible($rawProgramStr)),
            ],
            'rows' => $rows,
            'totals' => [
                'sum_taken_valid' => $sumTakenValid,
                'sum_taken_unvalid' => $sumTakenUnvalid,
                'sum_not_taken' => $sumNotTaken,
                'grand_total' => $grandTotal,
            ],
            'percentages' => [
                'pct_taken_valid' => $formatPct($sumTakenValid, $grandTotal),
                'pct_taken_unvalid' => $formatPct($sumTakenUnvalid, $grandTotal),
                'pct_not_taken' => $formatPct($sumNotTaken, $grandTotal),
                'pct_total' => $formatPct($grandTotal, $grandTotal),
            ],
            'filename_slug' => 'rekap-krs',
        ];
    }

    /**
     * Build upgraded 14-column payload for Laporan > Administrasi > Status Semester Mahasiswa
     * (GET /academic/rep-statussemester) with pre-chunked pages & repeating KOP support.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentSemesterStatusReportData(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $rawUnit = $filters['unit_key'] ?? ($filters['unit'] ?? ($filters['study_program_id'] ?? null));
        $unitKey = filled($rawUnit)
            ? (is_numeric($rawUnit) ? 'study_program:'.(int) $rawUnit : trim((string) $rawUnit))
            : $this->resolveDefaultUnitKey();

        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $semesterStatusFilter = filled($filters['semester_status'] ?? null)
            ? trim((string) $filters['semester_status'])
            : (filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null);
        $krsStatusFilter = filled($filters['krs_status'] ?? null) ? trim((string) $filters['krs_status']) : null;
        $hasKrsFlag = $this->resolveBooleanFilter($filters, 'has_krs', 'has_krs', false);
        $krsApprovedFlag = $this->resolveBooleanFilter($filters, 'krs_approved', 'krs_approved', false);
        $studySystemId = is_numeric($filters['study_system'] ?? null)
            ? (int) $filters['study_system']
            : (is_numeric($filters['lecture_system_id'] ?? null) ? (int) $filters['lecture_system_id'] : null);

        $perPageRaw = strtolower(trim((string) ($filters['per_page'] ?? ($filters['limit'] ?? '25'))));
        $perPage = ($perPageRaw === 'all' || $perPageRaw === '0')
            ? 0
            : max(1, is_numeric($perPageRaw) ? (int) $perPageRaw : 25);

        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $targetProgramIds = $this->resolveStudyProgramIdsFlexible($unitKey);
        $periodLabel = $this->resolvePeriodName($periodId);
        $studyProgramName = $this->resolveUnitLabelFlexible($unitKey);

        $akmStatusLabels = SemesterStatusService::semesterStatusOptions();
        $krsLabels = self::studentSemesterKrsStatusOptions();
        $lectureSystems = $this->getLectureSystemOptions();

        // Normalize optional semester_status filter to canonical AKM slug when a StudentStatusCode is passed
        $normalizedSemesterStatusSlug = null;
        $semesterStatusDisplay = __('academic_reports.common.all_label');
        if ($semesterStatusFilter !== null) {
            if (array_key_exists($semesterStatusFilter, $akmStatusLabels)) {
                $normalizedSemesterStatusSlug = $semesterStatusFilter;
                $semesterStatusDisplay = $akmStatusLabels[$semesterStatusFilter];
            } else {
                $enumCode = StudentStatusCode::tryFrom(strtoupper($semesterStatusFilter));
                if ($enumCode instanceof StudentStatusCode) {
                    $normalizedSemesterStatusSlug = StudentSemesterStatus::statusCodeToSlug($enumCode);
                    $semesterStatusDisplay = $enumCode->getLabel();
                } else {
                    $normalizedSemesterStatusSlug = $semesterStatusFilter;
                    $semesterStatusDisplay = $semesterStatusFilter;
                }
            }
        }

        $krsStatusDisplay = __('academic_reports.common.all_label');
        if ($krsStatusFilter !== null && isset($krsLabels[$krsStatusFilter])) {
            $krsStatusDisplay = $krsLabels[$krsStatusFilter];
        } elseif ($krsApprovedFlag) {
            $krsStatusDisplay = $krsLabels[StudentSemesterStatus::KRS_APPROVED];
        } elseif ($hasKrsFlag) {
            $krsStatusDisplay = $krsLabels[StudentSemesterStatus::KRS_PENDING];
        }

        $studySystemDisplay = $studySystemId !== null
            ? ($lectureSystems[$studySystemId] ?? __('academic_reports.common.all_label'))
            : __('academic_reports.common.all_label');

        $rows = [];
        $excelRows = [];

        if (Schema::hasTable('student_semester_statuses') && Schema::hasTable('academic_students')) {
            $relations = ['student.studyProgram', 'student.academicAdvisor', 'student.advisorLecturer', 'advisorEmployee', 'academicAdvisor'];
            if (Schema::hasTable('ref_learning_systems')) {
                $relations[] = 'student.lectureSystem';
            }

            $query = StudentSemesterStatus::query()
                ->with($relations)
                ->when($periodId !== null, static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $periodId))
                ->whereHas('student', function (Builder $q) use ($targetProgramIds, $entryYear, $studySystemId): void {
                    $q->withoutUnitScope()
                        ->when($targetProgramIds !== [], static fn (Builder $inner): Builder => $inner->whereIn('study_program_id', $targetProgramIds))
                        ->when($targetProgramIds === [], static fn (Builder $inner): Builder => $inner->whereRaw('1 = 0'));

                    if ($entryYear !== null) {
                        $this->applyCohortYearFilter($q, $entryYear);
                    }

                    if ($studySystemId !== null && Schema::hasColumn('academic_students', 'lecture_system_id')) {
                        $q->where('lecture_system_id', $studySystemId);
                    }
                });

            if ($normalizedSemesterStatusSlug !== null) {
                $query->where('status', $normalizedSemesterStatusSlug);
            }

            if ($krsStatusFilter !== null) {
                $query->where('krs_status', $krsStatusFilter);
            } else {
                if ($krsApprovedFlag) {
                    $query->where('krs_status', StudentSemesterStatus::KRS_APPROVED);
                } elseif ($hasKrsFlag) {
                    $query->whereIn('krs_status', [
                        StudentSemesterStatus::KRS_PENDING,
                        StudentSemesterStatus::KRS_APPROVED,
                    ]);
                }
            }

            $records = $query
                ->get()
                ->sortBy(static fn (StudentSemesterStatus $row): string => (string) ($row->student?->nim ?? ''))
                ->values();

            $hasTotalCreditsCol = Schema::hasColumn('student_semester_statuses', 'total_credits');
            $hasAttemptedCreditsCol = Schema::hasColumn('student_semester_statuses', 'attempted_credits');
            $hasPassedCreditsCol = Schema::hasColumn('student_semester_statuses', 'passed_credits');
            $hasMaxCreditCol = Schema::hasColumn('student_semester_statuses', 'max_credit_limit');
            $hasSemesterNumberCol = Schema::hasColumn('student_semester_statuses', 'semester_number');

            foreach ($records as $idx => $record) {
                $student = $record->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $entryYearDisplay = (string) ($student->cohort_year ?: (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-'));
                $systemName = (string) ($student->lectureSystem?->name ?: ($student->learning_system ?: '-'));
                $advisor = $this->resolveAdvisorForStudent($student, $record);
                $semesterNum = $hasSemesterNumberCol ? (int) ($record->semester_number ?: 1) : 1;

                $statusSlug = $this->stringifyEnumOrScalar($record->status, StudentSemesterStatus::STATUS_ACTIVE);
                $statusLabel = $akmStatusLabels[$statusSlug] ?? ($record->status_code instanceof StudentStatusCode ? $record->status_code->getLabel() : $statusSlug);

                $isApproved = (bool) ($record->is_krs_approved ?? false)
                    || (string) $record->krs_status === StudentSemesterStatus::KRS_APPROVED;
                $isSubmitted = (bool) ($record->is_krs_submitted ?? false)
                    || (string) $record->krs_status === StudentSemesterStatus::KRS_PENDING
                    || (int) ($record->semester_credits ?? 0) > 0;

                if ($isApproved) {
                    $krsLabel = $krsLabels[StudentSemesterStatus::KRS_APPROVED];
                } elseif ($isSubmitted) {
                    $krsLabel = $krsLabels[StudentSemesterStatus::KRS_PENDING];
                } else {
                    $krsLabel = $krsLabels[StudentSemesterStatus::KRS_NOT_SUBMITTED];
                }

                $sksSemester = (int) ($record->semester_credits ?? 0);
                $maxSks = $hasMaxCreditCol ? (int) ($record->max_credit_limit ?? 24) : 24;
                $sksTaken = $hasTotalCreditsCol && (int) ($record->total_credits ?? 0) > 0
                    ? (int) $record->total_credits
                    : ($hasAttemptedCreditsCol && (int) ($record->attempted_credits ?? 0) > 0
                        ? (int) $record->attempted_credits
                        : $sksSemester);
                $sksPassed = $hasPassedCreditsCol ? (int) ($record->passed_credits ?? 0) : 0;
                $ipsLabel = number_format((float) ($record->ips ?? 0), 2, '.', '');

                $row = [
                    'no' => $idx + 1,
                    'nim' => (string) ($student->nim ?: '-'),
                    'name' => (string) ($student->full_name ?: '-'),
                    'entry_year' => $entryYearDisplay,
                    'study_system_label' => $systemName,
                    'advisor_name' => $advisor['name'],
                    'semester' => $semesterNum,
                    'semester_status_label' => $statusLabel,
                    'krs_status_label' => $krsLabel,
                    'sks_semester' => $sksSemester,
                    'max_sks' => $maxSks,
                    'sks_taken' => $sksTaken,
                    'sks_passed' => $sksPassed,
                    'ips_label' => $ipsLabel,
                ];

                $rows[] = $row;
                $excelRows[] = [
                    (string) $row['no'],
                    $row['nim'],
                    $row['name'],
                    $row['entry_year'],
                    $row['study_system_label'],
                    $row['advisor_name'],
                    (string) $row['semester'],
                    $row['semester_status_label'],
                    $row['krs_status_label'],
                    (string) $row['sks_semester'],
                    (string) $row['max_sks'],
                    (string) $row['sks_taken'],
                    (string) $row['sks_passed'],
                    $row['ips_label'],
                ];
            }
        }

        $pages = ($perPage > 0 && $rows !== [])
            ? array_chunk($rows, $perPage)
            : [$rows];

        $city = trim((string) ($kop['city'] ?? ''));
        $printDateLabel = $this->formatIndonesianDayMonthYear(Carbon::now('Asia/Jakarta'));
        $cityDateLabel = $city !== '' ? sprintf('%s, %s', $city, $printDateLabel) : $printDateLabel;

        $params = array_filter([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'entry_year' => $entryYear,
            'semester_status' => $semesterStatusFilter,
            'krs_status' => $krsStatusFilter,
            'study_system' => $studySystemId,
            'per_page' => $perPage === 0 ? 'all' : (string) $perPage,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.student_semester_status.toolbar_title'),
            'heading' => __('academic_reports.student_semester_status.heading'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'back_url' => StudentSemesterStatusReportPage::getUrl([], panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.student-semester-status', array_merge($params, ['format' => 'pdf'])),
            'meta' => [
                'study_program_name' => $studyProgramName,
                'period_label' => $periodLabel,
                'entry_year_label' => $entryYear ?: __('academic_reports.common.all_label'),
                'semester_status_label' => $semesterStatusDisplay,
                'krs_status_label' => $krsStatusDisplay,
                'study_system_label' => $studySystemDisplay,
            ],
            'rows' => $rows,
            'pages' => $pages,
            'city' => $city,
            'print_date_label' => $printDateLabel,
            'city_date_label' => $cityDateLabel,
            'study_program_name' => $studyProgramName,
            'excel_headers' => [
                __('academic_reports.student_semester_status.columns.no'),
                __('academic_reports.student_semester_status.columns.nim'),
                __('academic_reports.student_semester_status.columns.name'),
                __('academic_reports.student_semester_status.columns.entry_year'),
                __('academic_reports.student_semester_status.columns.study_system'),
                __('academic_reports.student_semester_status.columns.advisor'),
                __('academic_reports.student_semester_status.columns.semester'),
                __('academic_reports.student_semester_status.columns.semester_status'),
                __('academic_reports.student_semester_status.columns.krs_status'),
                __('academic_reports.student_semester_status.columns.sks_semester'),
                __('academic_reports.student_semester_status.columns.max_sks'),
                __('academic_reports.student_semester_status.columns.sks_taken'),
                __('academic_reports.student_semester_status.columns.sks_passed'),
                __('academic_reports.student_semester_status.columns.ips'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'status-semester-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Administrasi > Jumlah Mahasiswa Per Status
     * (GET /academic/rep-statusmhs5thn), grouping student counts per study program
     * across an inclusive multi-year cohort range [cohort_start..cohort_end].
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentCountByStatusReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : (filled($filters['unit'] ?? null) ? trim((string) $filters['unit']) : $this->resolveDefaultUnitKey());

        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : (is_numeric($filters['period_id'] ?? null) ? (int) $filters['period_id'] : $this->resolveDefaultAcademicPeriodId());

        $rawStatus = filled($filters['student_status'] ?? null)
            ? trim((string) $filters['student_status'])
            : StudentStatusCode::Active->value;

        // Normalize target status code (accepts 'A', 'active', 'Aktif', etc.)
        $targetStatusCode = $this->normalizeStudentStatusCode($rawStatus);
        $statusLabel = $targetStatusCode instanceof StudentStatusCode
            ? $targetStatusCode->getLabel()
            : $rawStatus;

        $availableYears = array_values(array_map('intval', array_keys($this->getCohortYearOptions())));
        sort($availableYears);

        $defaultEnd = $availableYears !== [] ? (int) end($availableYears) : (int) now()->year;
        $defaultStart = $availableYears !== [] ? max((int) $availableYears[0], $defaultEnd - 4) : ($defaultEnd - 4);

        $cohortStart = is_numeric($filters['cohort_start'] ?? null) ? (int) $filters['cohort_start'] : $defaultStart;
        $cohortEnd = is_numeric($filters['cohort_end'] ?? null) ? (int) $filters['cohort_end'] : $defaultEnd;
        if ($cohortEnd < $cohortStart) {
            $cohortEnd = $cohortStart;
        }
        // Guard against excessively wide ranges (max 25 columns)
        if (($cohortEnd - $cohortStart) > 25) {
            $cohortEnd = $cohortStart + 25;
        }

        $cohortYears = range($cohortStart, $cohortEnd);
        $useKop = $this->resolveBooleanFilter($filters, 'use_kop', 'show_kop', true);

        $kop = $this->buildInstitutionKop();
        $unitLabel = $this->resolveUnitLabelFlexible($unitKey);
        $periodLabel = $this->resolvePeriodName($periodId);
        $targetProgramIds = $this->resolveStudyProgramIdsFlexible($unitKey);

        $programs = collect();
        if (Schema::hasTable('ref_study_programs')) {
            $progQuery = StudyProgram::query()->withoutUnitScope();
            if (Schema::hasTable('ref_faculties')) {
                $progQuery->with('faculty');
            }
            if ($targetProgramIds !== []) {
                $progQuery->whereIn('id', $targetProgramIds);
            } else {
                $progQuery->whereRaw('1 = 0');
            }

            $programs = $progQuery
                ->get()
                ->sort(static function (StudyProgram $a, StudyProgram $b): int {
                    $facCmp = strcasecmp((string) ($a->faculty?->name ?? ''), (string) ($b->faculty?->name ?? ''));
                    if ($facCmp !== 0) {
                        return $facCmp;
                    }

                    return strcasecmp((string) $a->name, (string) $b->name);
                })
                ->values();
        }

        /** @var array<int, array<int, int>> $countsByProgramYear */
        $countsByProgramYear = [];
        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $countsByProgramYear[$pid] = array_fill_keys($cohortYears, 0);
        }

        if ($programs->isNotEmpty() && Schema::hasTable('academic_students')) {
            $programIdList = $programs->pluck('id')->map(static fn (mixed $v): int => (int) $v)->all();

            $students = Student::query()
                ->withoutUnitScope()
                ->whereIn('study_program_id', $programIdList)
                ->get(['id', 'study_program_id', 'cohort_year', 'entry_period_code', 'status', 'status_code']);

            $akmByStudent = collect();
            if ($periodId !== null && $students->isNotEmpty() && Schema::hasTable('student_semester_statuses')) {
                $akmByStudent = StudentSemesterStatus::query()
                    ->where('ref_academic_period_id', $periodId)
                    ->whereIn('student_id', $students->pluck('id')->all())
                    ->get(['student_id', 'status', 'status_code'])
                    ->keyBy('student_id');
            }

            $targetCodeValue = $targetStatusCode instanceof StudentStatusCode ? $targetStatusCode->value : strtoupper($rawStatus);

            foreach ($students as $student) {
                $pid = (int) $student->study_program_id;
                if (! isset($countsByProgramYear[$pid])) {
                    continue;
                }

                $stuYear = (int) ($student->cohort_year ?: (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : 0));
                if (! array_key_exists($stuYear, $countsByProgramYear[$pid])) {
                    continue;
                }

                /** @var StudentSemesterStatus|null $akm */
                $akm = $akmByStudent->get($student->getKey());
                $effectiveCode = $this->resolveEffectiveStudentStatusCode($student, $akm);

                if ($effectiveCode === $targetCodeValue) {
                    $countsByProgramYear[$pid][$stuYear]++;
                }
            }
        }

        $rows = [];
        $grandTotal = 0;

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $facultyName = trim((string) ($program->faculty?->name ?? ''));
            $programName = trim((string) ($program->name ?? ''));
            $facultyProgramLabel = ($facultyName !== '' && $programName !== '')
                ? sprintf('%s - %s', $facultyName, $programName)
                : ($programName !== '' ? $programName : '-');

            $yearCounts = [];
            $rowTotal = 0;
            foreach ($cohortYears as $yr) {
                $cnt = (int) ($countsByProgramYear[$pid][$yr] ?? 0);
                $yearCounts[] = $cnt;
                $rowTotal += $cnt;
            }

            $grandTotal += $rowTotal;

            $rows[] = [
                'no' => count($rows) + 1,
                'faculty_program_label' => $facultyProgramLabel,
                'year_counts' => $yearCounts,
                'row_total' => $rowTotal,
            ];
        }

        $cohortLabel = $cohortStart === $cohortEnd
            ? (string) $cohortStart
            : sprintf('%d - %d', $cohortStart, $cohortEnd);

        $orientation = count($cohortYears) <= 6 ? 'portrait' : 'landscape';

        $params = array_filter([
            'unit_key' => $unitKey,
            'academic_period_id' => $periodId,
            'student_status' => $targetStatusCode instanceof StudentStatusCode ? $targetStatusCode->value : $rawStatus,
            'cohort_start' => (string) $cohortStart,
            'cohort_end' => (string) $cohortEnd,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('academic_reports.student_count_by_status.toolbar_title'),
            'heading' => __('academic_reports.student_count_by_status.heading'),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'show_kop' => $useKop,
            'kop' => $kop,
            'back_url' => StudentCountByStatusReportPage::getUrl([], panel: 'academic'),
            'back_label' => __('academic_reports.common.actions.back'),
            'pdf_url' => route('academic.reports.student-count-by-status', array_merge($params, ['format' => 'pdf'])),
            'cohort_years' => $cohortYears,
            'total_colspan' => 2 + count($cohortYears),
            'rows' => $rows,
            'grand_total' => $grandTotal,
            'meta' => [
                'unit_label' => $unitLabel,
                'cohort_label' => $cohortLabel,
                'period_label' => $periodLabel,
                'status_label' => $statusLabel,
            ],
            'filename_slug' => 'jumlah-mahasiswa-per-status',
        ];
    }

    /**
     * Normalize a student status filter string (code, AKM slug, or localized label) into StudentStatusCode.
     */
    private function normalizeStudentStatusCode(string $raw): ?StudentStatusCode
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return StudentStatusCode::Active;
        }

        $direct = StudentStatusCode::tryFrom(strtoupper($trimmed));
        if ($direct instanceof StudentStatusCode) {
            return $direct;
        }

        $lower = strtolower($trimmed);
        $slugMatch = match ($lower) {
            'active', 'aktif' => StudentStatusCode::Active,
            'inactive', 'non aktif', 'non-aktif', 'nonaktif' => StudentStatusCode::Inactive,
            'leave', 'cuti' => StudentStatusCode::Leave,
            'double_degree', 'double degree' => StudentStatusCode::DoubleDegree,
            'impactful_campus', 'kampus merdeka', 'kampus berdampak' => StudentStatusCode::KampusMerdeka,
            'dropout', 'drop out', 'dropped_out', 'drop-out' => StudentStatusCode::DroppedOut,
            'withdrawn', 'keluar' => StudentStatusCode::Withdrawn,
            'graduated', 'lulus' => StudentStatusCode::Graduated,
            default => null,
        };

        if ($slugMatch instanceof StudentStatusCode) {
            return $slugMatch;
        }

        foreach (StudentStatusCode::cases() as $case) {
            if (strtolower($case->getLabel()) === $lower) {
                return $case;
            }
        }

        return null;
    }

    /**
     * Safely resolve a student's effective SEVIMA StudentStatusCode string for a period.
     */
    private function resolveEffectiveStudentStatusCode(Student $student, ?StudentSemesterStatus $akm): string
    {
        if ($akm instanceof StudentSemesterStatus) {
            if ($akm->status_code instanceof StudentStatusCode) {
                return $akm->status_code->value;
            }
            if (filled($akm->status_code)) {
                return strtoupper((string) $akm->status_code);
            }
            if (filled($akm->status)) {
                return StudentSemesterStatus::statusSlugToCode((string) $akm->status)->value;
            }
        }

        if ($student->status_code instanceof StudentStatusCode) {
            return $student->status_code->value;
        }
        if (filled($student->status_code)) {
            return strtoupper((string) $student->status_code);
        }

        $rawStatus = $student->status instanceof BackedEnum
            ? (string) $student->status->value
            : (string) ($student->status ?? 'active');

        return StudentSemesterStatus::statusSlugToCode($rawStatus)->value;
    }
}
