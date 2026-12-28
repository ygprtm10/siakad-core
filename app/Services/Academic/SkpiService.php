<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\StudentSkpiReportPage;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Academic\YudisiumApplication;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\StudentAffairs\SkpiProgramSetting;
use App\Models\StudentAffairs\StudentActivity;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reusable business and printable report service for SIM Akademik Kemahasiswaan > SKPI:
 * - Setting Informasi Prodi (list-settingskpiprodi)
 * - SKPI Mahasiswa (repp-skpi)
 * - Bilingual A4 Printable SKPI Report (rep-skpi/{student})
 */
class SkpiService
{
    /**
     * Roman numeral map for months 1..12.
     *
     * @var array<int, string>
     */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function __construct(
        private readonly YudisiumService $yudisiumService,
        private readonly StudentTranscriptAndKhsService $transcriptService,
        private readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Study program select options formatted as "{degree_level} - {name}".
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        return StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                (int) $program->getKey() => $program->formatted_name,
            ])
            ->all();
    }

    /**
     * Education level select options (Jenjang Pendidikan) sourced from ref_education_levels.
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        $levels = RefEducationLevel::query()
            ->where('is_higher_education', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($levels->isEmpty()) {
            $levels = RefEducationLevel::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        return $levels
            ->mapWithKeys(static fn (RefEducationLevel $level): array => [
                (int) $level->getKey() => sprintf('%s - %s', (string) $level->code, (string) $level->name),
            ])
            ->all();
    }

    /**
     * Resolve display label for a StudyProgram's degree level (e.g. "S1 - Strata 1").
     */
    public function resolveProgramEducationLevelLabel(mixed $studyProgramId): string
    {
        if (! is_numeric($studyProgramId) || (int) $studyProgramId <= 0) {
            return '';
        }

        $program = StudyProgram::query()
            ->withoutUnitScope()
            ->find((int) $studyProgramId);

        if (! $program instanceof StudyProgram) {
            return '';
        }

        return $this->resolveEducationLevelLabelByCode((string) $program->degree_level);
    }

    /**
     * Resolve display label for an education level code from ref_education_levels.
     */
    public function resolveEducationLevelLabelByCode(?string $code): string
    {
        $cleanCode = trim((string) $code);
        if ($cleanCode === '') {
            return '-';
        }

        if (Schema::hasTable('ref_education_levels')) {
            $level = RefEducationLevel::query()
                ->whereRaw('LOWER(code) = ?', [strtolower($cleanCode)])
                ->first();

            if ($level instanceof RefEducationLevel) {
                return sprintf('%s - %s', (string) $level->code, (string) $level->name);
            }
        }

        return $cleanCode;
    }

    /**
     * Search students by NIM or full name for SKPI report filter.
     *
     * @return array<int, string>
     */
    public function searchStudentOptions(?string $search = null, int $limit = 40): array
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim');

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('nim', 'like', $like)
                    ->orWhere('full_name', 'like', $like);
            });
        }

        return $query
            ->limit(max(1, $limit))
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s - %s', (string) $student->nim, (string) $student->full_name),
            ])
            ->all();
    }

    /**
     * Resolve formatted student option label by ID.
     */
    public function getStudentOptionLabel(mixed $studentId): ?string
    {
        if (! is_numeric($studentId) || (int) $studentId <= 0) {
            return null;
        }

        $student = Student::query()->withoutUnitScope()->find((int) $studentId);

        return $student instanceof Student
            ? sprintf('%s - %s', (string) $student->nim, (string) $student->full_name)
            : null;
    }

    /**
     * Delete a SkpiProgramSetting cleanly inside DB::transaction.
     */
    public function deleteProgramSetting(SkpiProgramSetting $setting): void
    {
        DB::transaction(static function () use ($setting): void {
            $setting->delete();
        });
    }

    /**
     * Convert month number (1..12) into uppercase Roman numeral.
     */
    public function toRomanMonth(int $month): string
    {
        return self::ROMAN_MONTHS[max(1, min(12, $month))] ?? 'I';
    }

    /**
     * Format SKPI document number replacing {{nomor}}, {{bulan_romawi}}, {{bulan_biasa}}, and {{tahun}}.
     */
    public function formatSkpiNumber(?string $format, int $sequenceNumber, ?Carbon $date = null): string
    {
        $template = trim((string) $format);
        if ($template === '') {
            $template = 'SKPI/{{nomor}}/{{bulan_romawi}}/{{tahun}}';
        }

        $targetDate = $date ?? now();
        $month = (int) $targetDate->format('n');

        $replacements = [
            '{{nomor}}' => str_pad((string) max(1, $sequenceNumber), 3, '0', STR_PAD_LEFT),
            '{{bulan_romawi}}' => $this->toRomanMonth($month),
            '{{bulan_biasa}}' => $targetDate->format('m'),
            '{{tahun}}' => $targetDate->format('Y'),
        ];

        return strtr($template, $replacements);
    }

    /**
     * Empty readiness summary placeholder for SKPI Mahasiswa filter page.
     *
     * @return array<string, mixed>
     */
    public function emptyStudentReadinessSummary(): array
    {
        return [
            'has_student' => false,
            'student_id' => null,
            'student_label' => '-',
            'study_program_name' => '-',
            'faculty_name' => '-',
            'ipk_formatted' => '0,00',
            'failed_courses_count' => 0,
            'is_bill_free' => true,
            'passed_credits' => 0,
            'remaining_mandatory_courses' => 0,
            'has_passed_thesis' => false,
            'badges_left' => [],
            'badges_right' => [],
        ];
    }

    /**
     * Compute 2-column academic readiness badge summary for SKPI Mahasiswa filter page,
     * reusing YudisiumService::evaluateStudentEligibility() cleanly (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    public function buildStudentReadinessSummary(int $studentId): array
    {
        $student = Student::query()
            ->withoutUnitScope()
            ->with([
                'studyProgram.faculty',
                'entryPeriod',
                'semesterStatuses.academicPeriod',
                'finalTheses',
                'studentBills',
                'yudisiumApplications.yudisiumPeriod',
                'enrollments.lectureClass.course',
                'gradeConversions.course',
            ])
            ->find($studentId);

        if (! $student instanceof Student) {
            return $this->emptyStudentReadinessSummary();
        }

        $evaluation = $this->yudisiumService->evaluateStudentEligibility($student);

        $ipkFormatted = (string) ($evaluation['ipk_formatted'] ?? '0,00');
        $passedCredits = (int) ($evaluation['passed_credits'] ?? 0);
        $remainingMandatory = (int) ($evaluation['remaining_mandatory_courses'] ?? 0);
        $isBillFree = (bool) ($evaluation['is_bill_free'] ?? true);
        $hasPassedThesis = (string) ($evaluation['thesis_code'] ?? '') === 'completed';
        $failedCoursesCount = $this->countFailedCourses($student);

        $studentLabel = sprintf('%s - %s', (string) $student->nim, (string) $student->full_name);

        return [
            'has_student' => true,
            'student_id' => (int) $student->getKey(),
            'student_label' => $studentLabel,
            'study_program_name' => (string) ($student->studyProgram?->formatted_name ?? '-'),
            'faculty_name' => (string) ($student->studyProgram?->faculty?->name ?? '-'),
            'ipk_formatted' => $ipkFormatted,
            'failed_courses_count' => $failedCoursesCount,
            'is_bill_free' => $isBillFree,
            'passed_credits' => $passedCredits,
            'remaining_mandatory_courses' => $remainingMandatory,
            'has_passed_thesis' => $hasPassedThesis,
            'badges_left' => [
                [
                    'label' => __('skpi.report_page.readiness.ipk'),
                    'value' => $ipkFormatted,
                    'color' => 'success',
                ],
                [
                    'label' => __('skpi.report_page.readiness.failed_courses'),
                    'value' => __('skpi.report_page.readiness.courses_unit', ['count' => $failedCoursesCount]),
                    'color' => $failedCoursesCount === 0 ? 'success' : 'danger',
                ],
                [
                    'label' => __('skpi.report_page.readiness.billing'),
                    'value' => $isBillFree
                        ? __('skpi.report_page.readiness.paid')
                        : __('skpi.report_page.readiness.unpaid'),
                    'color' => $isBillFree ? 'success' : 'danger',
                ],
            ],
            'badges_right' => [
                [
                    'label' => __('skpi.report_page.readiness.passed_credits'),
                    'value' => __('skpi.report_page.readiness.credits_unit', ['count' => $passedCredits]),
                    'color' => 'success',
                ],
                [
                    'label' => __('skpi.report_page.readiness.remaining_mandatory'),
                    'value' => __('skpi.report_page.readiness.courses_unit', ['count' => $remainingMandatory]),
                    'color' => $remainingMandatory === 0 ? 'success' : 'danger',
                ],
                [
                    'label' => __('skpi.report_page.readiness.thesis_passed'),
                    'value' => $hasPassedThesis
                        ? __('skpi.report_page.readiness.yes')
                        : __('skpi.report_page.readiness.not_yet'),
                    'color' => $hasPassedThesis ? 'success' : 'danger',
                ],
            ],
        ];
    }

    /**
     * Count distinct courses that have graded failed attempts and have not been passed yet.
     */
    public function countFailedCourses(Student $student): int
    {
        if (! Schema::hasTable('lecture_class_enrollments')) {
            return 0;
        }

        $enrollments = $student->relationLoaded('enrollments')
            ? $student->enrollments
            : LectureClassEnrollment::query()
                ->with('lectureClass')
                ->where('student_id', $student->getKey())
                ->get();

        $passedCourseKeys = [];
        $failedCourseKeys = [];

        foreach ($enrollments as $enrollment) {
            if (! $enrollment instanceof LectureClassEnrollment) {
                continue;
            }

            $hasGrade = $enrollment->is_passed !== null
                || filled($enrollment->grade_letter)
                || $enrollment->final_score !== null;

            if (! $hasGrade) {
                continue;
            }

            $courseId = (int) ($enrollment->lectureClass?->course_id ?? 0);
            $courseKey = $courseId > 0 ? 'c_'.$courseId : 'e_'.$enrollment->getKey();

            $passed = $enrollment->is_passed === true
                || ($enrollment->is_passed === null && (float) ($enrollment->grade_point ?? 0) > 0);

            if ($passed) {
                $passedCourseKeys[$courseKey] = true;
            } else {
                $failedCourseKeys[$courseKey] = true;
            }
        }

        $unpassedFailed = array_diff_key($failedCourseKeys, $passedCourseKeys);

        return count($unpassedFailed);
    }

    /**
     * Assemble complete bilingual A4 SKPI (Diploma Supplement) printable report payload
     * covering Sections 01 through 06, KKNI staircase data, valid SKPI activities,
     * Kampus Berdampak activities, and Dean/Kaprodi signature metadata (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    public function buildPrintableSkpiData(Student $student): array
    {
        $student->loadMissing([
            'studyProgram.faculty',
            'entryPeriod',
            'semesterStatuses.academicPeriod',
            'yudisiumApplications.yudisiumPeriod',
            'studentGraduation',
        ]);

        $program = $student->studyProgram;
        $faculty = $program?->faculty;

        /** @var SkpiProgramSetting|null $setting */
        $setting = Schema::hasTable('skpi_program_settings') && $program instanceof StudyProgram
            ? SkpiProgramSetting::query()
                ->with(['studyProgram.faculty', 'furtherEducationLevel'])
                ->where('study_program_id', $program->getKey())
                ->first()
            : null;

        /** @var YudisiumApplication|null $latestYudisium */
        $latestYudisium = $student->yudisiumApplications
            ->sortByDesc('id')
            ->first();

        $skpiDate = $latestYudisium?->skpi_date
            ?? $latestYudisium?->graduation_date
            ?? now();

        $skpiNumber = filled($latestYudisium?->skpi_number)
            ? trim((string) $latestYudisium->skpi_number)
            : $this->formatSkpiNumber(
                $setting?->skpi_number_format,
                (int) $student->getKey(),
                $skpiDate instanceof Carbon ? $skpiDate : Carbon::parse((string) $skpiDate),
            );

        // Institution & KOP metadata
        $kop = $this->classReportService->buildKopHeader();
        $campus = app(CampusSettings::class);
        $institutionName = trim((string) ($campus->institution_name ?: $kop['institution_name'] ?: '-'));
        $institutionCode = trim((string) ($campus->institution_code ?: '-'));

        // Live sum of valid StudentActivity points (Poin Kemahasiswaan)
        $validActivityPoints = 0;
        $skpiActivities = [];

        if (Schema::hasTable('student_activities')) {
            $validActivityPoints = (int) StudentActivity::query()
                ->where('student_id', $student->getKey())
                ->where('validation_status', StudentActivity::VALIDATION_VALID)
                ->sum('points');

            $activities = StudentActivity::query()
                ->where('student_id', $student->getKey())
                ->where('validation_status', StudentActivity::VALIDATION_VALID)
                ->where('show_in_skpi', true)
                ->with(['academicPeriod', 'activityType', 'group', 'level', 'rank'])
                ->orderBy('start_date')
                ->orderBy('id')
                ->get();

            foreach ($activities->values() as $idx => $activity) {
                $skpiActivities[] = [
                    'no' => $idx + 1,
                    'name_id' => trim((string) $activity->name),
                    'name_en' => filled($activity->name_en)
                        ? trim((string) $activity->name_en)
                        : trim((string) $activity->name),
                    'organizer' => trim((string) ($activity->organizer ?? '')),
                    'period' => (string) ($activity->academicPeriod?->name ?? ''),
                ];
            }
        }

        // Kampus Berdampak / SupportingActivityParticipant items (Section 06)
        $kampusBerdampakItems = [];

        if (Schema::hasTable('supporting_activity_participants')) {
            $participants = SupportingActivityParticipant::query()
                ->where('student_id', $student->getKey())
                ->with(['supportingActivity.academicPeriod'])
                ->orderBy('id')
                ->get();

            foreach ($participants->values() as $idx => $participant) {
                $act = $participant->supportingActivity;
                if ($act === null) {
                    continue;
                }

                $kampusBerdampakItems[] = [
                    'no' => $idx + 1,
                    'name' => trim((string) $act->name),
                    'name_en' => filled($act->name_en) ? trim((string) $act->name_en) : trim((string) $act->name),
                    'institution' => trim((string) ($act->institution_name ?? '')),
                    'period' => (string) ($act->academicPeriod?->name ?? ''),
                ];
            }
        }

        // Section 01: Holder identity
        $birthPlace = trim((string) ($student->birth_place ?? ''));
        $birthDateId = AcademicPeriod::formatLocalizedDate($student->birth_date, fullMonth: true);
        $birthDateEn = $student->birth_date !== null
            ? $student->birth_date->copy()->locale('en')->translatedFormat('F j, Y')
            : null;
        $birthPlaceDateId = trim(implode(', ', array_filter([$birthPlace, $birthDateId]))) ?: '-';
        $birthPlaceDateEn = trim(implode(', ', array_filter([$birthPlace, $birthDateEn]))) ?: '-';

        $nik = trim((string) ($student->national_id_number ?: $student->nik ?: '')) ?: '-';
        $graduationYear = $latestYudisium?->graduation_date?->format('Y')
            ?? $latestYudisium?->diploma_date?->format('Y')
            ?? '-';
        $diplomaNumber = trim((string) ($latestYudisium?->diploma_number ?: $latestYudisium?->pisn_number ?: '')) ?: '-';

        $degreeTitleId = $this->formatDegreeTitle($program?->degree_title, $program?->degree_short_title);
        $degreeTitleEn = $this->formatDegreeTitle($program?->degree_title_en, $program?->degree_short_title_en, $degreeTitleId);

        $entryYear = $student->cohort_year !== null
            ? (string) $student->cohort_year
            : (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-');

        // Section 02: Awarding Institution & Program metadata
        $educationLevelLabel = $program instanceof StudyProgram
            ? $this->resolveEducationLevelLabelByCode((string) $program->degree_level)
            : '-';

        $furtherLevelLabel = $setting?->furtherEducationLevel !== null
            ? sprintf('%s - %s', (string) $setting->furtherEducationLevel->code, (string) $setting->furtherEducationLevel->name)
            : '-';

        $accreditationText = trim(implode(' — ', array_filter([
            $program?->accreditation_rank ?: $program?->accreditation,
            $program?->accreditation_decree_number ? 'SK: '.$program->accreditation_decree_number : null,
        ]))) ?: '-';

        $programNameId = (string) ($program?->name ?? '-');
        $programNameEn = filled($program?->name_en) ? (string) $program->name_en : $programNameId;

        $studyDuration = trim((string) ($setting?->study_duration ?: $program?->study_duration ?: '-')) ?: '-';

        // KKNI highlight level (integer 1..9, default 6 for S1)
        $kkniHighlightLevel = $this->extractKkniLevelNumber($setting?->kkni_level, (string) ($program?->degree_level ?? 'S1'));

        // Signatures (Dean left, Kaprodi right)
        $dean = $this->transcriptService->resolveDeanSignatory($faculty);
        $kaprodi = $this->transcriptService->resolveKaprodiSignatory($program);
        $city = $this->resolveCampusCity($campus->address ?? null);
        $indonesianDate = now()->locale('id')->translatedFormat('j F Y');

        return [
            'title' => __('skpi.print.toolbar_title'),
            'orientation' => 'portrait',
            'filename_slug' => 'skpi-'.Str::slug((string) $student->nim ?: 'mahasiswa'),
            'back_url' => StudentSkpiReportPage::getUrl(panel: 'academic'),
            'kop' => $kop,
            'skpi_number' => $skpiNumber,
            'has_setting' => $setting instanceof SkpiProgramSetting,
            'introduction_id' => $this->sanitizeHtmlOrFallback($setting?->kkni_introduction),
            'introduction_en' => $this->sanitizeHtmlOrFallback($setting?->kkni_introduction_en),
            'section_01' => [
                'full_name' => (string) $student->full_name,
                'birth_place_date_id' => $birthPlaceDateId,
                'birth_place_date_en' => $birthPlaceDateEn,
                'nim' => (string) $student->nim,
                'nik' => $nik,
                'graduation_year' => (string) $graduationYear,
                'diploma_number' => $diplomaNumber,
                'degree_title_id' => $degreeTitleId,
                'degree_title_en' => $degreeTitleEn,
                'entry_year' => $entryYear,
            ],
            'section_02' => [
                'institution_name' => $institutionName,
                'institution_code' => $institutionCode,
                'establishment_decree' => trim((string) ($program?->establishment_permit_number ?? '')) ?: '-',
                'study_program_id' => $programNameId,
                'study_program_en' => $programNameEn,
                'accreditation' => $accreditationText,
                'education_level' => $educationLevelLabel,
                'education_type_id' => trim((string) ($setting?->education_type ?? '')) ?: '-',
                'education_type_en' => trim((string) ($setting?->education_type_en ?? '')) ?: '-',
                'kkni_level' => trim((string) ($setting?->kkni_level ?? '')) ?: 'Level '.$kkniHighlightLevel,
                'admission_requirements_id' => trim((string) ($setting?->admission_requirements ?? '')) ?: '-',
                'admission_requirements_en' => trim((string) ($setting?->admission_requirements_en ?? '')) ?: '-',
                'instruction_language_id' => trim((string) ($setting?->instruction_language ?? '')) ?: '-',
                'instruction_language_en' => trim((string) ($setting?->instruction_language_en ?? '')) ?: '-',
                'study_duration' => $studyDuration,
                'further_education_level' => $furtherLevelLabel,
                'further_education_type_id' => trim((string) ($setting?->further_education_type ?? '')) ?: '-',
                'further_education_type_en' => trim((string) ($setting?->further_education_type_en ?? '')) ?: '-',
                'professional_status' => trim((string) ($setting?->professional_status ?? '')) ?: '-',
                'total_valid_activity_points' => $validActivityPoints,
            ],
            'section_03' => [
                'working_capability_id' => $this->sanitizeHtmlOrFallback($setting?->working_capability),
                'working_capability_en' => $this->sanitizeHtmlOrFallback($setting?->working_capability_en),
                'knowledge_competency_id' => $this->sanitizeHtmlOrFallback($setting?->knowledge_competency),
                'knowledge_competency_en' => $this->sanitizeHtmlOrFallback($setting?->knowledge_competency_en),
                'special_attitude_id' => $this->sanitizeHtmlOrFallback($setting?->special_attitude),
                'special_attitude_en' => $this->sanitizeHtmlOrFallback($setting?->special_attitude_en),
            ],
            'section_04' => [
                'activities' => $skpiActivities,
            ],
            'section_05' => [
                'highlight_level' => $kkniHighlightLevel,
                'kkni_info_id' => $this->sanitizeHtmlOrFallback($setting?->kkni_info),
                'kkni_info_en' => $this->sanitizeHtmlOrFallback($setting?->kkni_info_en),
            ],
            'section_06' => [
                'activities' => $kampusBerdampakItems,
            ],
            'signatures' => [
                'city_date_label' => sprintf('%s, %s', $city, $indonesianDate),
                'dean' => $dean,
                'kaprodi' => $kaprodi,
            ],
        ];
    }

    /**
     * Sanitize stored rich HTML cleanly for view rendering or return a '-' placeholder.
     */
    public function sanitizeHtmlOrFallback(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '<p>-</p>';
        }

        $sanitized = trim(Str::sanitizeHtml($raw));

        return $sanitized !== '' ? $sanitized : '<p>-</p>';
    }

    /**
     * Format a full and short degree title cleanly (e.g. "Sarjana Teknik (S.T.)").
     */
    public function formatDegreeTitle(?string $title, ?string $shortTitle, string $fallback = '-'): string
    {
        $cleanTitle = trim((string) $title);
        $cleanShort = trim((string) $shortTitle);

        if ($cleanTitle !== '' && $cleanShort !== '') {
            return sprintf('%s (%s)', $cleanTitle, $cleanShort);
        }

        if ($cleanTitle !== '') {
            return $cleanTitle;
        }

        if ($cleanShort !== '') {
            return $cleanShort;
        }

        return $fallback;
    }

    /**
     * Extract KKNI integer level (1..9) from configured label or study program degree level.
     */
    public function extractKkniLevelNumber(?string $kkniLevel, string $degreeLevel = 'S1'): int
    {
        if (filled($kkniLevel) && preg_match('/([1-9])/', (string) $kkniLevel, $matches) === 1) {
            return (int) $matches[1];
        }

        return match (strtoupper(trim($degreeLevel))) {
            'D1' => 3,
            'D2' => 4,
            'D3' => 5,
            'D4', 'S1' => 6,
            'PROFESI', 'SP-1' => 7,
            'S2' => 8,
            'S3', 'SP-2' => 9,
            default => 6,
        };
    }

    /**
     * Derive a clean city name from the configured campus address for the signature block.
     */
    public function resolveCampusCity(?string $address): string
    {
        $raw = trim((string) $address);
        if ($raw === '') {
            return 'Jakarta';
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $raw))));
        if ($parts !== []) {
            foreach (array_reverse($parts) as $part) {
                $cleaned = trim((string) preg_replace('/\b\d{5}\b/', '', $part));
                if ($cleaned !== '' && ! preg_match('/^(indonesia|provinsi|prov\.?)\b/i', $cleaned)) {
                    return $cleaned;
                }
            }
        }

        return 'Jakarta';
    }
}
