<?php

namespace App\Services\Academic;

use App\Enums\StudentStatusCode;
use App\Filament\Academic\Pages\Reports\AttendanceRecapReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceSheetReportPage;
use App\Filament\Academic\Pages\Reports\CollectiveKhsReportPage;
use App\Filament\Academic\Pages\Reports\DropoutRiskReportPage;
use App\Filament\Academic\Pages\Reports\KhsReportPage;
use App\Filament\Academic\Pages\Reports\KrsReportPage;
use App\Filament\Academic\Pages\Reports\KrsStatusReportPage;
use App\Filament\Academic\Pages\Reports\ManualReportPage;
use App\Filament\Academic\Pages\Reports\StudentBlocksReportPage;
use App\Filament\Academic\Pages\Reports\StudentCardReportPage;
use App\Filament\Academic\Pages\Reports\StudentDiplomaReportPage;
use App\Filament\Academic\Pages\Reports\StudentListReportPage;
use App\Filament\Academic\Pages\Reports\StudentTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\TemporaryTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\TransferStudentsReportPage;
use App\Models\Academic\AcademicAppSetting;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Employee;
use App\Models\Academic\FinalProject;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Academic\ReportTemplate;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\UniversityProfile;
use App\Models\Academic\YudisiumApplication;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefStudyConcentration;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Settings\CampusSettings;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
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
}
