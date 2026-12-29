<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Reports\KmGradesByClassReportPage;
use App\Filament\Academic\Pages\Reports\KmGradesByStudentReportPage;
use App\Filament\Academic\Pages\Reports\KmStudentKrsReportPage;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassEnrollment;
use App\Models\Academic\KmStudent;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Report data builder and Excel spreadsheet exporter for SIM Akademik
 * Kampus Berdampak > Laporan:
 * 1. Nilai per Mahasiswa (repp-nilaimhskm -> /academic/rep-nilaimhskm)
 * 2. Nilai per Kelas (repp-nilaikelaskm -> /academic/rep-nilaikelaskm)
 * 3. KRS Mahasiswa (repp-krsmahasiswakm -> /academic/rep-krsmahasiswakm)
 *
 * All helper methods are public and pre-compute Blade ViewModels so report templates
 * remain 100% free of inline @php blocks.
 */
class KampusBerdampakReportService
{
    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly AcademicClassReportService $classReportService,
        public readonly KampusBerdampakService $kampusBerdampakService,
        public readonly StudentTranscriptAndKhsService $transcriptAndKhsService,
    ) {}

    /**
     * Report export format options (HTML, PDF, Excel).
     *
     * @return array<string, string>
     */
    public static function formatOptions(): array
    {
        $options = [
            'html' => __('kampus_berdampak.formats.html'),
        ];

        if (class_exists(Pdf::class)) {
            $options['pdf'] = __('kampus_berdampak.formats.pdf');
        }

        $options['excel'] = __('kampus_berdampak.formats.excel');

        return $options;
    }

    /**
     * Pass status filter options for Nilai per Kelas report.
     *
     * @return array<string, string>
     */
    public static function passStatusOptions(): array
    {
        return [
            'passed' => __('kampus_berdampak.pass_statuses.passed'),
            'failed' => __('kampus_berdampak.pass_statuses.failed'),
        ];
    }

    /**
     * Selectable academic periods ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Resolve default active academic period ID (active period first, else latest by code).
     */
    public function resolveDefaultPeriodId(): ?int
    {
        return $this->studyProgramSettingService->resolveDefaultPeriodId();
    }

    /**
     * Hierarchical University -> Faculty -> Study Program options.
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default University root unit key.
     */
    public function resolveDefaultUnitKey(): string
    {
        $options = $this->getUnitFilterOptions();
        $first = array_key_first($options);

        return is_string($first) ? $first : '';
    }

    /**
     * Resolve human-readable label for a hierarchical unit key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        $options = $this->getUnitFilterOptions();
        if (filled($unitKey) && isset($options[$unitKey])) {
            return trim(ltrim((string) $options[$unitKey], "—- \t"));
        }

        $default = $this->resolveDefaultUnitKey();

        return $default !== '' && isset($options[$default])
            ? trim(ltrim((string) $options[$default], "—- \t"))
            : '-';
    }

    /**
     * Resolve study program IDs represented by a hierarchical unit key (null = all programs).
     *
     * @return list<int>|null
     */
    public function resolveStudyProgramIdsForUnitKey(?string $unitKey): ?array
    {
        $raw = trim((string) ($unitKey ?? ''));
        if ($raw === '' || ! str_contains($raw, ':')) {
            return null;
        }

        [$unitType, $idString] = explode(':', $raw, 2);
        if (! ctype_digit($idString)) {
            return null;
        }

        $unitId = (int) $idString;

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return null;
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            return [$unitId];
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $unitId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return null;
    }

    /**
     * Distinct origin university options from km_students.
     *
     * @return array<string, string>
     */
    public function getOriginUniversityOptions(): array
    {
        if (! Schema::hasTable('km_students')) {
            return [];
        }

        return KmStudent::query()
            ->withoutUnitScope()
            ->whereNotNull('origin_university_name')
            ->where('origin_university_name', '!=', '')
            ->distinct()
            ->orderBy('origin_university_name')
            ->pluck('origin_university_name', 'origin_university_name')
            ->all();
    }

    /**
     * Distinct origin study program options optionally scoped by origin university.
     *
     * @return array<string, string>
     */
    public function getOriginStudyProgramOptions(?string $originUniversity = null): array
    {
        if (! Schema::hasTable('km_students')) {
            return [];
        }

        return KmStudent::query()
            ->withoutUnitScope()
            ->when(filled($originUniversity), static fn (Builder $q): Builder => $q->where('origin_university_name', trim((string) $originUniversity)))
            ->whereNotNull('origin_study_program_name')
            ->where('origin_study_program_name', '!=', '')
            ->distinct()
            ->orderBy('origin_study_program_name')
            ->pluck('origin_study_program_name', 'origin_study_program_name')
            ->all();
    }

    /**
     * Searchable Kampus Berdampak student options.
     *
     * @return array<int, string>
     */
    public function searchKmStudentOptions(
        ?string $search = null,
        ?string $originUniversity = null,
        ?string $originStudyProgram = null,
        int $limit = 40,
    ): array {
        if (! Schema::hasTable('km_students')) {
            return [];
        }

        return KmStudent::query()
            ->withoutUnitScope()
            ->when(filled($originUniversity), static fn (Builder $q): Builder => $q->where('origin_university_name', trim((string) $originUniversity)))
            ->when(filled($originStudyProgram), static fn (Builder $q): Builder => $q->where('origin_study_program_name', trim((string) $originStudyProgram)))
            ->when(filled($search), static function (Builder $q) use ($search): void {
                $term = '%'.trim((string) $search).'%';
                $q->where(static function (Builder $inner) use ($term): void {
                    $inner->where('nim', 'like', $term)
                        ->orWhere('name', 'like', $term);
                });
            })
            ->orderBy('nim')
            ->limit($limit)
            ->get(['id', 'nim', 'name'])
            ->mapWithKeys(static fn (KmStudent $s): array => [
                (int) $s->getKey() => $s->display_label,
            ])
            ->all();
    }

    /**
     * Resolve display label for a single KmStudent ID.
     */
    public function getKmStudentOptionLabel(mixed $studentId): ?string
    {
        if (! is_numeric($studentId) || ! Schema::hasTable('km_students')) {
            return null;
        }

        $student = KmStudent::query()->withoutUnitScope()->find((int) $studentId, ['id', 'nim', 'name']);

        return $student instanceof KmStudent ? $student->display_label : null;
    }

    /**
     * Selectable KmClass options optionally scoped by period and work unit.
     *
     * @return array<int, string>
     */
    public function getKmClassOptions(?int $periodId = null, ?string $unitKey = null): array
    {
        if (! Schema::hasTable('km_classes')) {
            return [];
        }

        $programIds = $this->resolveStudyProgramIdsForUnitKey($unitKey);

        return KmClass::query()
            ->withoutUnitScope()
            ->with(['course:id,code,name', 'academicPeriod:id,name'])
            ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $periodId))
            ->when($programIds !== null, static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (KmClass $cls): array => [
                (int) $cls->getKey() => $cls->display_label,
            ])
            ->all();
    }

    /**
     * Build ViewModel payload for Kampus Berdampak > Laporan > Nilai per Mahasiswa (rep-nilaimhskm).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGradesByStudentData(array $filters): array
    {
        $periodId = is_numeric($filters['ref_academic_period_id'] ?? null) ? (int) $filters['ref_academic_period_id'] : null;
        $originUniversity = filled($filters['origin_university'] ?? null) ? trim((string) $filters['origin_university']) : null;
        $originStudyProgram = filled($filters['origin_study_program'] ?? null) ? trim((string) $filters['origin_study_program']) : null;
        $studentId = is_numeric($filters['km_student_id'] ?? null) ? (int) $filters['km_student_id'] : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId, ['id', 'code', 'name']) : null;
        $selectedStudent = $studentId !== null ? KmStudent::query()->withoutUnitScope()->find($studentId, ['id', 'nim', 'name']) : null;

        $students = KmStudent::query()
            ->withoutUnitScope()
            ->with([
                'targetStudyProgram:id,degree_level,name',
                'entryAcademicPeriod:id,code,name',
                'enrollments' => static function ($q) use ($periodId): void {
                    $q->with(['kmClass.course', 'kmClass.academicPeriod'])
                        ->when($periodId !== null, static function (Builder $inner) use ($periodId): void {
                            $inner->whereHas('kmClass', static fn (Builder $cls): Builder => $cls->withoutUnitScope()->where('ref_academic_period_id', $periodId));
                        })
                        ->orderBy('id');
                },
            ])
            ->when($originUniversity !== null, static fn (Builder $q): Builder => $q->where('origin_university_name', $originUniversity))
            ->when($originStudyProgram !== null, static fn (Builder $q): Builder => $q->where('origin_study_program_name', $originStudyProgram))
            ->when($studentId !== null, static fn (Builder $q): Builder => $q->whereKey($studentId))
            ->when($periodId !== null, static function (Builder $q) use ($periodId): void {
                $q->where(static function (Builder $inner) use ($periodId): void {
                    $inner->where('entry_academic_period_id', $periodId)
                        ->orWhereHas('enrollments.kmClass', static fn (Builder $cls): Builder => $cls->withoutUnitScope()->where('ref_academic_period_id', $periodId));
                });
            })
            ->orderBy('nim')
            ->get();

        $studentBlocks = [];
        $flatRows = [];
        $totalEnrollments = 0;

        foreach ($students as $student) {
            $courseRows = [];
            $totalCredits = 0;
            $gradedCredits = 0;
            $totalWeighted = 0.0;
            $rowNo = 1;

            foreach ($student->enrollments as $enrollment) {
                $kmClass = $enrollment->kmClass;
                $credits = (int) ($kmClass?->effective_credits ?? 0);
                $weighted = $enrollment->grade_point !== null ? round((float) $enrollment->grade_point * $credits, 2) : 0.0;

                $totalCredits += $credits;
                if ($enrollment->grade_point !== null && $credits > 0) {
                    $gradedCredits += $credits;
                    $totalWeighted += $weighted;
                }

                $statusLabel = $enrollment->is_passed === null
                    ? '-'
                    : ($enrollment->is_passed ? __('kampus_berdampak.reports.common.passed') : __('kampus_berdampak.reports.common.failed'));

                $row = [
                    'no' => $rowNo++,
                    'nim' => (string) $student->nim,
                    'student_name' => (string) $student->name,
                    'origin_university' => (string) $student->origin_university_name,
                    'origin_study_program' => (string) $student->origin_study_program_name,
                    'period' => (string) ($kmClass?->academicPeriod?->name ?? '-'),
                    'course_code' => (string) ($kmClass?->course?->code ?? '-'),
                    'course_name' => (string) ($kmClass?->course?->name ?? '-'),
                    'class_name' => (string) ($kmClass?->name ?? '-'),
                    'credits' => $credits,
                    'numeric_score' => $enrollment->numeric_score !== null ? number_format((float) $enrollment->numeric_score, 2, '.', '') : '-',
                    'letter_grade' => (string) ($enrollment->letter_grade ?? '-'),
                    'grade_point' => $enrollment->grade_point !== null ? number_format((float) $enrollment->grade_point, 2, '.', '') : '-',
                    'weighted' => $enrollment->grade_point !== null ? number_format($weighted, 2, '.', '') : '-',
                    'status_label' => $statusLabel,
                ];

                $courseRows[] = $row;
                $flatRows[] = $row;
                $totalEnrollments++;
            }

            $ips = $gradedCredits > 0 ? round($totalWeighted / $gradedCredits, 2) : 0.00;

            $studentBlocks[] = [
                'nim' => (string) $student->nim,
                'name' => (string) $student->name,
                'origin_university' => (string) $student->origin_university_name,
                'origin_study_program' => (string) $student->origin_study_program_name,
                'target_study_program' => (string) ($student->targetStudyProgram?->formatted_name ?? '-'),
                'rows' => $courseRows,
                'total_credits' => $totalCredits,
                'total_weighted' => number_format($totalWeighted, 2, '.', ''),
                'ips' => number_format($ips, 2, '.', ''),
            ];
        }

        $queryParams = array_filter([
            'ref_academic_period_id' => $periodId,
            'origin_university' => $originUniversity,
            'origin_study_program' => $originStudyProgram,
            'km_student_id' => $studentId,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('kampus_berdampak.reports.grades_by_student.report_title'),
            'filename_slug' => 'rep-nilaimhskm-'.now()->format('Ymd'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => KmGradesByStudentReportPage::getUrl(panel: 'academic'),
            'pdf_url' => route('academic.kampus-berdampak.reports.grades-by-student', array_merge($queryParams, ['format' => 'pdf'])),
            'meta' => [
                'academic_period' => $period instanceof AcademicPeriod ? (string) $period->name : __('kampus_berdampak.reports.common.all'),
                'origin_university' => $originUniversity ?? __('kampus_berdampak.reports.common.all'),
                'origin_study_program' => $originStudyProgram ?? __('kampus_berdampak.reports.common.all'),
                'student' => $selectedStudent instanceof KmStudent ? $selectedStudent->display_label : __('kampus_berdampak.reports.common.all'),
            ],
            'students' => $studentBlocks,
            'flat_rows' => $flatRows,
            'totals' => [
                'total_students' => count($studentBlocks),
                'total_rows' => $totalEnrollments,
            ],
        ];
    }

    /**
     * Build styled PhpOffice Spreadsheet for Nilai per Mahasiswa (rep-nilaimhskm).
     *
     * @param  array<string, mixed>  $data
     */
    public function buildGradesByStudentSpreadsheet(array $data): Spreadsheet
    {
        $headers = [
            __('kampus_berdampak.reports.grades_by_student.columns.no'),
            __('kampus_berdampak.reports.grades_by_student.columns.nim'),
            __('kampus_berdampak.reports.grades_by_student.columns.student_name'),
            __('kampus_berdampak.reports.grades_by_student.columns.origin_university'),
            __('kampus_berdampak.reports.grades_by_student.columns.origin_study_program'),
            __('kampus_berdampak.reports.grades_by_student.columns.course_code'),
            __('kampus_berdampak.reports.grades_by_student.columns.course_name'),
            __('kampus_berdampak.reports.grades_by_student.columns.class_name'),
            __('kampus_berdampak.reports.grades_by_student.columns.credits'),
            __('kampus_berdampak.reports.grades_by_student.columns.numeric_score'),
            __('kampus_berdampak.reports.grades_by_student.columns.letter_grade'),
            __('kampus_berdampak.reports.grades_by_student.columns.grade_point'),
            __('kampus_berdampak.reports.grades_by_student.columns.weighted'),
            __('kampus_berdampak.reports.grades_by_student.columns.is_passed'),
        ];

        $rows = [];
        $index = 1;
        foreach ($data['flat_rows'] ?? [] as $row) {
            $rows[] = [
                (string) $index++,
                (string) $row['nim'],
                (string) $row['student_name'],
                (string) $row['origin_university'],
                (string) $row['origin_study_program'],
                (string) $row['course_code'],
                (string) $row['course_name'],
                (string) $row['class_name'],
                (string) $row['credits'],
                (string) $row['numeric_score'],
                (string) $row['letter_grade'],
                (string) $row['grade_point'],
                (string) $row['weighted'],
                (string) $row['status_label'],
            ];
        }

        $metaLines = [
            [__('kampus_berdampak.reports.grades_by_student.fields.academic_period'), (string) ($data['meta']['academic_period'] ?? '-')],
            [__('kampus_berdampak.reports.grades_by_student.fields.origin_university'), (string) ($data['meta']['origin_university'] ?? '-')],
            [__('kampus_berdampak.reports.grades_by_student.fields.origin_study_program'), (string) ($data['meta']['origin_study_program'] ?? '-')],
            [__('kampus_berdampak.reports.grades_by_student.fields.student'), (string) ($data['meta']['student'] ?? '-')],
        ];

        return $this->buildStyledSpreadsheet(
            title: (string) ($data['title'] ?? 'Nilai per Mahasiswa'),
            sheetTitle: 'Nilai per Mahasiswa',
            metaLines: $metaLines,
            headers: $headers,
            rows: $rows,
        );
    }

    /**
     * Build ViewModel payload for Kampus Berdampak > Laporan > Nilai per Kelas (rep-nilaikelaskm).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGradesByClassData(array $filters): array
    {
        $periodId = is_numeric($filters['ref_academic_period_id'] ?? null) ? (int) $filters['ref_academic_period_id'] : null;
        $unitKey = filled($filters['unit_key'] ?? null) ? trim((string) $filters['unit_key']) : $this->resolveDefaultUnitKey();
        $classId = is_numeric($filters['km_class_id'] ?? null) ? (int) $filters['km_class_id'] : null;
        $passStatus = filled($filters['pass_status'] ?? null) ? strtolower(trim((string) $filters['pass_status'])) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId, ['id', 'code', 'name']) : null;
        $selectedClass = $classId !== null ? KmClass::query()->withoutUnitScope()->with('course')->find($classId) : null;
        $programIds = $this->resolveStudyProgramIdsForUnitKey($unitKey);

        $classes = KmClass::query()
            ->withoutUnitScope()
            ->with([
                'academicPeriod:id,code,name',
                'studyProgram:id,degree_level,name',
                'course:id,code,name,credits,total_credits',
                'lecturers.employee:id,full_name,front_title,back_title',
                'enrollments' => static function ($q) use ($passStatus): void {
                    $q->with('kmStudent')
                        ->when($passStatus === 'passed', static fn (Builder $inner): Builder => $inner->where('is_passed', true))
                        ->when($passStatus === 'failed', static fn (Builder $inner): Builder => $inner->where('is_passed', false))
                        ->orderBy('id');
                },
            ])
            ->when($periodId !== null, static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $periodId))
            ->when($programIds !== null, static fn (Builder $q): Builder => $q->whereIn('study_program_id', $programIds))
            ->when($classId !== null, static fn (Builder $q): Builder => $q->whereKey($classId))
            ->orderBy('name')
            ->get();

        $classBlocks = [];
        $flatRows = [];
        $totalParticipants = 0;

        foreach ($classes as $kmClass) {
            $rows = [];
            $rowNo = 1;
            $passedCount = 0;
            $failedCount = 0;
            $scoreSum = 0.0;
            $scoredCount = 0;

            foreach ($kmClass->enrollments as $enrollment) {
                $student = $enrollment->kmStudent;
                if (! $student instanceof KmStudent) {
                    continue;
                }

                if ($enrollment->is_passed === true) {
                    $passedCount++;
                } elseif ($enrollment->is_passed === false) {
                    $failedCount++;
                }

                if ($enrollment->numeric_score !== null) {
                    $scoreSum += (float) $enrollment->numeric_score;
                    $scoredCount++;
                }

                $statusLabel = $enrollment->is_passed === null
                    ? '-'
                    : ($enrollment->is_passed ? __('kampus_berdampak.reports.common.passed') : __('kampus_berdampak.reports.common.failed'));

                $row = [
                    'no' => $rowNo++,
                    'class_label' => $kmClass->display_label,
                    'nim' => (string) $student->nim,
                    'student_name' => (string) $student->name,
                    'origin_university' => (string) $student->origin_university_name,
                    'origin_study_program' => (string) $student->origin_study_program_name,
                    'numeric_score' => $enrollment->numeric_score !== null ? number_format((float) $enrollment->numeric_score, 2, '.', '') : '-',
                    'letter_grade' => (string) ($enrollment->letter_grade ?? '-'),
                    'grade_point' => $enrollment->grade_point !== null ? number_format((float) $enrollment->grade_point, 2, '.', '') : '-',
                    'status_label' => $statusLabel,
                ];

                $rows[] = $row;
                $flatRows[] = $row;
                $totalParticipants++;
            }

            $classBlocks[] = [
                'course_code' => (string) ($kmClass->course?->code ?? '-'),
                'course_name' => (string) ($kmClass->course?->name ?? '-'),
                'credits' => $kmClass->effective_credits,
                'class_name' => (string) $kmClass->name,
                'period' => (string) ($kmClass->academicPeriod?->name ?? '-'),
                'study_program' => (string) ($kmClass->studyProgram?->formatted_name ?? '-'),
                'lecturers' => str_replace("\n", ', ', $kmClass->lecturer_names_summary),
                'rows' => $rows,
                'total_participants' => count($rows),
                'passed_count' => $passedCount,
                'failed_count' => $failedCount,
                'average_score' => $scoredCount > 0 ? number_format($scoreSum / $scoredCount, 2, '.', '') : '-',
            ];
        }

        $passStatusLabel = match ($passStatus) {
            'passed' => __('kampus_berdampak.pass_statuses.passed'),
            'failed' => __('kampus_berdampak.pass_statuses.failed'),
            default => __('kampus_berdampak.reports.common.all'),
        };

        $queryParams = array_filter([
            'ref_academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'km_class_id' => $classId,
            'pass_status' => $passStatus,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => __('kampus_berdampak.reports.grades_by_class.report_title'),
            'filename_slug' => 'rep-nilaikelaskm-'.now()->format('Ymd'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => KmGradesByClassReportPage::getUrl(panel: 'academic'),
            'pdf_url' => route('academic.kampus-berdampak.reports.grades-by-class', array_merge($queryParams, ['format' => 'pdf'])),
            'meta' => [
                'academic_period' => $period instanceof AcademicPeriod ? (string) $period->name : __('kampus_berdampak.reports.common.all'),
                'unit' => $this->resolveUnitLabel($unitKey),
                'km_class' => $selectedClass instanceof KmClass ? $selectedClass->display_label : __('kampus_berdampak.reports.common.all'),
                'pass_status' => $passStatusLabel,
            ],
            'classes' => $classBlocks,
            'flat_rows' => $flatRows,
            'totals' => [
                'total_classes' => count($classBlocks),
                'total_participants' => $totalParticipants,
            ],
        ];
    }

    /**
     * Build styled PhpOffice Spreadsheet for Nilai per Kelas (rep-nilaikelaskm).
     *
     * @param  array<string, mixed>  $data
     */
    public function buildGradesByClassSpreadsheet(array $data): Spreadsheet
    {
        $headers = [
            __('kampus_berdampak.reports.grades_by_class.columns.no'),
            __('kampus_berdampak.reports.grades_by_class.fields.km_class'),
            __('kampus_berdampak.reports.grades_by_class.columns.nim'),
            __('kampus_berdampak.reports.grades_by_class.columns.student_name'),
            __('kampus_berdampak.reports.grades_by_class.columns.origin_university'),
            __('kampus_berdampak.reports.grades_by_class.columns.origin_study_program'),
            __('kampus_berdampak.reports.grades_by_class.columns.numeric_score'),
            __('kampus_berdampak.reports.grades_by_class.columns.letter_grade'),
            __('kampus_berdampak.reports.grades_by_class.columns.grade_point'),
            __('kampus_berdampak.reports.grades_by_class.columns.is_passed'),
        ];

        $rows = [];
        $index = 1;
        foreach ($data['flat_rows'] ?? [] as $row) {
            $rows[] = [
                (string) $index++,
                (string) $row['class_label'],
                (string) $row['nim'],
                (string) $row['student_name'],
                (string) $row['origin_university'],
                (string) $row['origin_study_program'],
                (string) $row['numeric_score'],
                (string) $row['letter_grade'],
                (string) $row['grade_point'],
                (string) $row['status_label'],
            ];
        }

        $metaLines = [
            [__('kampus_berdampak.reports.grades_by_class.fields.academic_period'), (string) ($data['meta']['academic_period'] ?? '-')],
            [__('kampus_berdampak.reports.grades_by_class.fields.unit'), (string) ($data['meta']['unit'] ?? '-')],
            [__('kampus_berdampak.reports.grades_by_class.fields.km_class'), (string) ($data['meta']['km_class'] ?? '-')],
            [__('kampus_berdampak.reports.grades_by_class.fields.pass_status'), (string) ($data['meta']['pass_status'] ?? '-')],
        ];

        return $this->buildStyledSpreadsheet(
            title: (string) ($data['title'] ?? 'Nilai per Kelas'),
            sheetTitle: 'Nilai per Kelas',
            metaLines: $metaLines,
            headers: $headers,
            rows: $rows,
        );
    }

    /**
     * Build ViewModel payload for Kampus Berdampak > Laporan > KRS Mahasiswa (rep-krsmahasiswakm).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildKrsByStudentData(array $filters): array
    {
        $periodId = is_numeric($filters['ref_academic_period_id'] ?? null)
            ? (int) $filters['ref_academic_period_id']
            : null;
        $originUniversity = filled($filters['origin_university'] ?? null)
            ? trim((string) $filters['origin_university'])
            : null;
        $originStudyProgram = filled($filters['origin_study_program'] ?? null)
            ? trim((string) $filters['origin_study_program'])
            : null;
        $studentId = is_numeric($filters['km_student_id'] ?? null)
            ? (int) $filters['km_student_id']
            : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $period = $periodId !== null
            ? AcademicPeriod::query()->find($periodId, ['id', 'code', 'name'])
            : null;
        $selectedStudent = $studentId !== null
            ? KmStudent::query()->withoutUnitScope()->find($studentId, ['id', 'nim', 'name'])
            : null;

        $students = KmStudent::query()
            ->withoutUnitScope()
            ->with([
                'targetStudyProgram',
                'entryAcademicPeriod:id,code,name',
                'enrollments' => static function ($q) use ($periodId): void {
                    $q->with([
                        'kmClass.course',
                        'kmClass.academicPeriod:id,code,name',
                        'kmClass.schedules.room:id,code,name',
                        'kmClass.lecturers.employee:id,full_name,front_title,back_title',
                    ])
                        ->when($periodId !== null, static function (Builder $inner) use ($periodId): void {
                            $inner->whereHas('kmClass', static fn (Builder $cls): Builder => $cls->withoutUnitScope()->where('ref_academic_period_id', $periodId));
                        })
                        ->orderBy('id');
                },
            ])
            ->when($originUniversity !== null, static fn (Builder $q): Builder => $q->where('origin_university_name', $originUniversity))
            ->when($originStudyProgram !== null, static fn (Builder $q): Builder => $q->where('origin_study_program_name', $originStudyProgram))
            ->when($studentId !== null, static fn (Builder $q): Builder => $q->whereKey($studentId))
            ->when($periodId !== null, static function (Builder $q) use ($periodId): void {
                $q->where(static function (Builder $inner) use ($periodId): void {
                    $inner->where('entry_academic_period_id', $periodId)
                        ->orWhereHas('enrollments.kmClass', static fn (Builder $cls): Builder => $cls->withoutUnitScope()->where('ref_academic_period_id', $periodId));
                });
            })
            ->orderBy('nim')
            ->get();

        $studentBlocks = [];
        $flatRows = [];
        $totalEnrollments = 0;

        foreach ($students as $student) {
            $courses = [];
            $totalCredits = 0;
            $rowNo = 1;
            $targetStudyProgram = (string) ($student->targetStudyProgram?->formatted_name ?? '-');
            $academicPeriodName = $period instanceof AcademicPeriod
                ? (string) $period->name
                : (string) ($student->entryAcademicPeriod?->name ?? __('kampus_berdampak.reports.common.all'));

            foreach ($student->enrollments as $enrollment) {
                $kmClass = $enrollment->kmClass;
                $credits = (int) ($kmClass?->effective_credits ?? 0);
                $totalCredits += $credits;

                $scheduleSummary = (string) ($kmClass?->weekly_schedule_summary ?? '-');
                $scheduleLines = $scheduleSummary !== '-'
                    ? array_values(array_filter(array_map('trim', explode("\n", $scheduleSummary)), static fn (string $line): bool => $line !== ''))
                    : [];
                $weeklySchedule = $scheduleLines !== [] ? implode('; ', $scheduleLines) : '-';

                $lecturerSummary = (string) ($kmClass?->lecturer_names_summary ?? '-');
                $lecturerLines = $lecturerSummary !== '-'
                    ? array_values(array_filter(array_map('trim', explode("\n", $lecturerSummary)), static fn (string $line): bool => $line !== ''))
                    : [];
                $lecturersLabel = $lecturerLines !== [] ? implode(', ', $lecturerLines) : '-';

                $courseRow = [
                    'no' => $rowNo++,
                    'course_code' => (string) ($kmClass?->course?->code ?? '-'),
                    'course_name' => (string) ($kmClass?->course?->name ?? '-'),
                    'class_name' => (string) ($kmClass?->name ?? '-'),
                    'credits' => $credits,
                    'weekly_schedule' => $weeklySchedule,
                    'weekly_schedule_lines' => $scheduleLines,
                    'lecturers_label' => $lecturersLabel,
                    'lecturers_lines' => $lecturerLines,
                ];

                $courses[] = $courseRow;

                $flatRows[] = [
                    'nim' => (string) $student->nim,
                    'student_name' => (string) $student->name,
                    'origin_university' => (string) $student->origin_university_name,
                    'origin_study_program' => (string) $student->origin_study_program_name,
                    'target_study_program' => $targetStudyProgram,
                    'course_code' => $courseRow['course_code'],
                    'course_name' => $courseRow['course_name'],
                    'class_name' => $courseRow['class_name'],
                    'credits' => $courseRow['credits'],
                    'weekly_schedule' => $courseRow['weekly_schedule'],
                    'lecturers_label' => $courseRow['lecturers_label'],
                ];

                $totalEnrollments++;
            }

            $studentBlocks[] = [
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->name,
                'origin_university' => (string) $student->origin_university_name,
                'origin_study_program' => (string) $student->origin_study_program_name,
                'target_study_program' => $targetStudyProgram,
                'academic_period_name' => $academicPeriodName,
                'courses' => $courses,
                'total_credits' => $totalCredits,
                'kaprodi' => $this->transcriptAndKhsService->resolveKaprodiSignatory($student->targetStudyProgram),
            ];
        }

        $queryParams = array_filter([
            'ref_academic_period_id' => $periodId,
            'origin_university' => $originUniversity,
            'origin_study_program' => $originStudyProgram,
            'km_student_id' => $studentId,
            'use_kop' => $useKop ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        $summary = [
            'total_students' => count($studentBlocks),
            'total_enrollments' => $totalEnrollments,
        ];

        return [
            'title' => __('kampus_berdampak.reports.student_krs.report_title'),
            'filename_slug' => 'krs_mahasiswa_kampus_berdampak',
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => KmStudentKrsReportPage::getUrl(panel: 'academic'),
            'pdf_url' => route('academic.kampus-berdampak.reports.student-krs', array_merge($queryParams, ['format' => 'pdf'])),
            'meta' => [
                'academic_period' => $period instanceof AcademicPeriod ? (string) $period->name : __('kampus_berdampak.reports.common.all'),
                'origin_university' => $originUniversity ?? __('kampus_berdampak.reports.common.all'),
                'origin_study_program' => $originStudyProgram ?? __('kampus_berdampak.reports.common.all'),
                'student' => $selectedStudent instanceof KmStudent ? $selectedStudent->display_label : __('kampus_berdampak.reports.common.all'),
            ],
            'students' => $studentBlocks,
            'flat_rows' => $flatRows,
            'summary' => $summary,
            'totals' => $summary,
        ];
    }

    /**
     * Build styled PhpOffice Spreadsheet for KRS Mahasiswa Kampus Berdampak (rep-krsmahasiswakm).
     *
     * @param  array<string, mixed>  $data
     */
    public function buildKrsByStudentSpreadsheet(array $data): Spreadsheet
    {
        $headers = [
            __('kampus_berdampak.reports.student_krs.excel_columns.no'),
            __('kampus_berdampak.reports.student_krs.excel_columns.nim'),
            __('kampus_berdampak.reports.student_krs.excel_columns.student_name'),
            __('kampus_berdampak.reports.student_krs.excel_columns.origin_university'),
            __('kampus_berdampak.reports.student_krs.excel_columns.origin_study_program'),
            __('kampus_berdampak.reports.student_krs.excel_columns.target_study_program'),
            __('kampus_berdampak.reports.student_krs.excel_columns.course_code'),
            __('kampus_berdampak.reports.student_krs.excel_columns.course_name'),
            __('kampus_berdampak.reports.student_krs.excel_columns.class_name'),
            __('kampus_berdampak.reports.student_krs.excel_columns.credits'),
            __('kampus_berdampak.reports.student_krs.excel_columns.weekly_schedule'),
            __('kampus_berdampak.reports.student_krs.excel_columns.lecturers'),
        ];

        $rows = [];
        $index = 1;
        foreach ($data['flat_rows'] ?? [] as $row) {
            $rows[] = [
                (string) $index++,
                (string) $row['nim'],
                (string) $row['student_name'],
                (string) $row['origin_university'],
                (string) $row['origin_study_program'],
                (string) $row['target_study_program'],
                (string) $row['course_code'],
                (string) $row['course_name'],
                (string) $row['class_name'],
                (string) $row['credits'],
                (string) $row['weekly_schedule'],
                (string) $row['lecturers_label'],
            ];
        }

        $metaLines = [
            [__('kampus_berdampak.reports.student_krs.fields.academic_period'), (string) ($data['meta']['academic_period'] ?? '-')],
            [__('kampus_berdampak.reports.student_krs.fields.origin_university'), (string) ($data['meta']['origin_university'] ?? '-')],
            [__('kampus_berdampak.reports.student_krs.fields.origin_study_program'), (string) ($data['meta']['origin_study_program'] ?? '-')],
            [__('kampus_berdampak.reports.student_krs.fields.student'), (string) ($data['meta']['student'] ?? '-')],
        ];

        return $this->buildStyledSpreadsheet(
            title: (string) ($data['title'] ?? 'KRS Mahasiswa Kampus Berdampak'),
            sheetTitle: 'KRS Mahasiswa',
            metaLines: $metaLines,
            headers: $headers,
            rows: $rows,
        );
    }

    /**
     * Stream a PhpOffice Spreadsheet instance as an authenticated .xlsx download.
     */
    public function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return $this->kampusBerdampakService->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Build a styled report spreadsheet with consistent #E6F2F8 headers and thin #18181B borders.
     *
     * @param  list<array{0: string, 1: string}>  $metaLines
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function buildStyledSpreadsheet(
        string $title,
        string $sheetTitle,
        array $metaLines,
        array $headers,
        array $rows,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $cleanTitle = mb_substr(preg_replace('/[\\\\\\/?*:\\[\\]]/', '', $sheetTitle) ?: 'Laporan', 0, 31);
        $sheet->setTitle($cleanTitle);

        $this->populateWorksheet($sheet, $title, $metaLines, $headers, $rows);

        return $spreadsheet;
    }

    /**
     * Populate worksheet with title, filter metadata, table headers, and rows.
     *
     * @param  list<array{0: string, 1: string}>  $metaLines
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function populateWorksheet(
        Worksheet $sheet,
        string $title,
        array $metaLines,
        array $headers,
        array $rows,
    ): void {
        $colCount = max(1, count($headers));
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $rowNum = 2;
        foreach ($metaLines as [$label, $value]) {
            $sheet->setCellValueExplicit([1, $rowNum], $label, DataType::TYPE_STRING);
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
            $sheet->setCellValueExplicit([2, $rowNum], ': '.$value, DataType::TYPE_STRING);
            if ($colCount > 2) {
                $sheet->mergeCells("B{$rowNum}:{$lastCol}{$rowNum}");
            }
            $rowNum++;
        }

        $headerRow = $metaLines !== [] ? $rowNum + 1 : 3;

        foreach ($headers as $offset => $header) {
            $col = Coordinate::stringFromColumnIndex($offset + 1);
            $sheet->setCellValueExplicit([$offset + 1, $headerRow], $header, DataType::TYPE_STRING);
            $sheet->getColumnDimension($col)->setWidth(min(40, max(12, mb_strlen($header) + 6)));

            $style = $sheet->getStyle($col.$headerRow);
            $style->getFont()->setBold(true)->getColor()->setRGB('18181B');
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F2F8');
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('18181B');
        }

        $currentRow = $headerRow;
        foreach ($rows as $row) {
            $currentRow++;
            foreach ($row as $offset => $value) {
                $col = Coordinate::stringFromColumnIndex($offset + 1);
                $sheet->setCellValueExplicit([$offset + 1, $currentRow], (string) $value, DataType::TYPE_STRING);
                $sheet->getStyle($col.$currentRow)
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setRGB('18181B');
            }
        }
    }
}
