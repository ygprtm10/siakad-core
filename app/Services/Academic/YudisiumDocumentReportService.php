<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Reports\StudentDiplomaReportPage;
use App\Filament\Academic\Pages\Reports\StudentTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\YudisiumListReportPage;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Logic-free report data builder for the 3 SIM Akademik Yudisium & Student Document reports:
 * - Laporan > Tingkat Akhir > Daftar Yudisium (/academic/rep-yudisium)
 * - Laporan > Mahasiswa > Transkrip Mahasiswa (/academic/rep-transkrip)
 * - Laporan > Mahasiswa > Ijazah Mahasiswa (/academic/rep-ijazah)
 *
 * Guarantees zero @php blocks in Blade and explicit panel: 'academic' on all Page::getUrl() calls.
 */
class YudisiumDocumentReportService
{
    public function __construct(
        public readonly YudisiumService $yudisiumService,
        public readonly YudisiumParticipantService $participantService,
        public readonly AcademicClassReportService $classReportService,
        public readonly StudentTranscriptAndKhsService $transcriptService,
    ) {}

    /**
     * Stream a PhpSpreadsheet .xlsx export via the shared class report exporter.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function streamExcelExport(string $title, array $headers, array $rows, string $filename): StreamedResponse
    {
        return $this->classReportService->streamExcelExport($title, $headers, $rows, $filename);
    }

    /**
     * Diploma collection status filter options for Daftar Yudisium report.
     *
     * @return array<string, string>
     */
    public static function diplomaCollectionStatusOptions(): array
    {
        return [
            'all' => __('yudisium.reports.yudisium_list.collection_statuses.all'),
            'collected' => __('yudisium.reports.yudisium_list.collection_statuses.collected'),
            'uncollected' => __('yudisium.reports.yudisium_list.collection_statuses.uncollected'),
        ];
    }

    /**
     * 1. Build logic-free payload for Laporan > Tingkat Akhir > Daftar Yudisium (/academic/rep-yudisium).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildYudisiumListReportData(array $filters): array
    {
        $periodId = is_numeric($filters['yudisium_period_id'] ?? null) && (int) $filters['yudisium_period_id'] > 0
            ? (int) $filters['yudisium_period_id']
            : null;
        $collectionStatus = is_string($filters['diploma_collection_status'] ?? null)
            ? trim($filters['diploma_collection_status'])
            : 'all';
        $unitKey = filled($filters['unit_key'] ?? $filters['unit'] ?? null)
            ? trim((string) ($filters['unit_key'] ?? $filters['unit']))
            : $this->yudisiumService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $query = $this->participantService->buildParticipantsBaseQuery($periodId, $unitKey);

        if ($collectionStatus === 'collected') {
            $query->where(static function (Builder $inner): void {
                $inner->where('yudisium_applications.is_diploma_collected', true)
                    ->orWhereNotNull('yudisium_applications.diploma_collected_at');
            });
        } elseif ($collectionStatus === 'uncollected') {
            $query->where(static function (Builder $inner): void {
                $inner->where('yudisium_applications.is_diploma_collected', false)
                    ->whereNull('yudisium_applications.diploma_collected_at');
            });
        }

        if ($entryYear !== null) {
            $this->applyEntryYearConstraint($query, $entryYear);
        }

        /** @var Collection<int, YudisiumApplication> $applications */
        $applications = $query
            ->orderBy('academic_students.nim', 'asc')
            ->orderBy('yudisium_applications.id', 'asc')
            ->get();

        $rows = [];
        $excelRows = [];

        foreach ($applications as $idx => $app) {
            $student = $app->student;
            if (! $student instanceof Student) {
                continue;
            }

            $metrics = $this->participantService->resolveStudentMetrics($student);
            $predicate = filled($app->graduation_predicate)
                ? (string) $app->graduation_predicate
                : $metrics['predicate'];
            $isCollected = (bool) $app->is_diploma_collected || $app->diploma_collected_at !== null;
            $collectedLabel = $isCollected
                ? __('yudisium.reports.yudisium_list.collection_statuses.collected')
                : __('yudisium.reports.yudisium_list.collection_statuses.uncollected');
            $periodLabel = $this->participantService->formatYudisiumPeriodColumnLabel($app->yudisiumPeriod);
            $skDateLabel = AcademicPeriod::formatLocalizedDate($app->sk_date) ?? '-';
            $gradDateLabel = AcademicPeriod::formatLocalizedDate($app->graduation_date) ?? '-';
            $entryYearLabel = (string) ($student->cohort_year ?: $student->getCohortYear());

            $rows[] = [
                'no' => $idx + 1,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'entry_year' => $entryYearLabel,
                'yudisium_period' => $periodLabel,
                'sk_number' => filled($app->sk_number) ? (string) $app->sk_number : '-',
                'sk_date' => $skDateLabel,
                'graduation_date' => $gradDateLabel,
                'diploma_number' => filled($app->diploma_number) ? (string) $app->diploma_number : '-',
                'pisn_number' => filled($app->pisn_number) ? (string) $app->pisn_number : '-',
                'diploma_status' => $collectedLabel,
                'ipk' => $metrics['ipk_formatted'],
                'predicate' => $predicate,
            ];

            $excelRows[] = [
                (string) ($idx + 1),
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->formatted_name ?? '-'),
                $entryYearLabel,
                $periodLabel,
                filled($app->sk_number) ? (string) $app->sk_number : '-',
                $skDateLabel,
                $gradDateLabel,
                filled($app->diploma_number) ? (string) $app->diploma_number : '-',
                filled($app->pisn_number) ? (string) $app->pisn_number : '-',
                $collectedLabel,
                $metrics['ipk_formatted'],
                $predicate,
            ];
        }

        $selectedPeriod = $periodId !== null ? YudisiumPeriod::query()->with('academicPeriod')->find($periodId) : null;
        $collectionOptions = self::diplomaCollectionStatusOptions();

        return [
            'title' => __('yudisium.reports.yudisium_list.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => YudisiumListReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'yudisium_period' => $selectedPeriod instanceof YudisiumPeriod
                    ? $this->participantService->formatYudisiumPeriodColumnLabel($selectedPeriod)
                    : __('yudisium.reports.yudisium_list.placeholders.all_periods'),
                'diploma_collection_status' => $collectionOptions[$collectionStatus]
                    ?? $collectionOptions['all'],
                'unit' => $this->yudisiumService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports.common.placeholders.all'),
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('yudisium.reports.yudisium_list.columns.no'),
                __('yudisium.reports.yudisium_list.columns.nim'),
                __('yudisium.reports.yudisium_list.columns.student_name'),
                __('yudisium.reports.yudisium_list.columns.study_program'),
                __('yudisium.reports.yudisium_list.columns.entry_year'),
                __('yudisium.reports.yudisium_list.columns.yudisium_period'),
                __('yudisium.reports.yudisium_list.columns.sk_number'),
                __('yudisium.reports.yudisium_list.columns.sk_date'),
                __('yudisium.reports.yudisium_list.columns.graduation_date'),
                __('yudisium.reports.yudisium_list.columns.diploma_number'),
                __('yudisium.reports.yudisium_list.columns.pisn_number'),
                __('yudisium.reports.yudisium_list.columns.diploma_status'),
                __('yudisium.reports.yudisium_list.columns.ipk'),
                __('yudisium.reports.yudisium_list.columns.predicate'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'daftar-yudisium',
        ];
    }

    /**
     * 2. Build logic-free payload for Laporan > Mahasiswa > Transkrip Mahasiswa (/academic/rep-transkrip).
     * Reuses StudentTranscriptAndKhsService::buildTranscriptViewData() and enriches each sheet with
     * official Yudisium document metadata (No. Transkrip, Tgl. Transkrip, No. Ijazah / PISN, Predikat).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildTranscriptReportData(array $filters): array
    {
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $entries = $this->resolveTargetStudentApplications($filters);
        $sheets = [];

        foreach ($entries as $entry) {
            /** @var Student $student */
            $student = $entry['student'];
            /** @var YudisiumApplication|null $app */
            $app = $entry['application'];

            $base = $this->transcriptService->buildTranscriptViewData($student);
            $metrics = $this->participantService->resolveStudentMetrics($student);

            $effectiveIpk = (float) ($base['ipk'] ?? 0) > 0 ? (float) $base['ipk'] : $metrics['ipk'];
            $predicate = filled($app?->graduation_predicate)
                ? (string) $app->graduation_predicate
                : $this->participantService->resolveGraduationPredicate($effectiveIpk, $metrics['semester']);

            $sheets[] = [
                'student_meta' => $base['student_meta'],
                'yudisium_meta' => [
                    'transcript_number' => filled($app?->transcript_number) ? (string) $app->transcript_number : '-',
                    'transcript_date' => AcademicPeriod::formatLocalizedDate($app?->transcript_date, true) ?? '-',
                    'diploma_number' => filled($app?->diploma_number) ? (string) $app->diploma_number : '-',
                    'pisn_number' => filled($app?->pisn_number) ? (string) $app->pisn_number : '-',
                    'yudisium_period' => $this->participantService->formatYudisiumPeriodColumnLabel($app?->yudisiumPeriod),
                    'graduation_date' => AcademicPeriod::formatLocalizedDate($app?->graduation_date, true) ?? '-',
                    'predicate' => $predicate,
                ],
                'rows' => $base['rows'],
                'total_sks' => $base['total_sks'],
                'total_passed_sks' => $base['total_passed_sks'],
                'total_bobot_formatted' => $base['total_bobot_formatted'],
                'ipk_formatted' => (float) ($base['ipk'] ?? 0) > 0
                    ? (string) $base['ipk_formatted']
                    : number_format($effectiveIpk, 2, ',', '.'),
                'thesis_title' => $base['thesis_title'],
                'dean' => $base['dean'],
                'kaprodi' => $base['kaprodi'],
            ];
        }

        return [
            'title' => __('yudisium.reports.student_transcript.report_title'),
            'heading' => __('yudisium.reports.student_transcript.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => StudentTranscriptReportPage::getUrl([], panel: 'academic'),
            'sheets' => $sheets,
            'filename_slug' => 'transkrip-mahasiswa',
        ];
    }

    /**
     * 3. Build logic-free payload for Laporan > Mahasiswa > Ijazah Mahasiswa (/academic/rep-ijazah).
     * Produces formal A4 IJAZAH certificate preview sheets per matching student.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDiplomaReportData(array $filters): array
    {
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $entries = $this->resolveTargetStudentApplications($filters);
        $campus = app(CampusSettings::class);
        $sheets = [];

        foreach ($entries as $entry) {
            /** @var Student $student */
            $student = $entry['student'];
            /** @var YudisiumApplication|null $app */
            $app = $entry['application'];

            $student->loadMissing(['studyProgram.faculty']);
            $metrics = $this->participantService->resolveStudentMetrics($student);
            $transcriptBase = $this->transcriptService->buildTranscriptViewData($student);

            $birthPlace = trim((string) ($student->birth_place ?? ''));
            $birthDate = AcademicPeriod::formatLocalizedDate($student->birth_date, true) ?? '';
            if ($birthPlace !== '' && $birthDate !== '') {
                $birthPlaceDate = $birthPlace.', '.$birthDate;
            } elseif ($birthPlace !== '') {
                $birthPlaceDate = $birthPlace;
            } elseif ($birthDate !== '') {
                $birthPlaceDate = $birthDate;
            } else {
                $birthPlaceDate = '-';
            }

            $program = $student->studyProgram;
            $degreeFull = trim((string) ($program?->degree_title ?? ''));
            $degreeShort = trim((string) ($program?->degree_short_title ?? ''));
            if ($degreeFull !== '' && $degreeShort !== '') {
                $degreeLabel = sprintf('%s (%s)', $degreeFull, $degreeShort);
            } elseif ($degreeFull !== '') {
                $degreeLabel = $degreeFull;
            } elseif ($degreeShort !== '') {
                $degreeLabel = $degreeShort;
            } else {
                $degreeLabel = (string) ($program?->degree_level ?: 'Sarjana (S1)');
            }

            $predicate = filled($app?->graduation_predicate)
                ? (string) $app->graduation_predicate
                : $metrics['predicate'];

            $issueDateLabel = AcademicPeriod::formatLocalizedDate($app?->diploma_date ?? $app?->graduation_date ?? now(), true)
                ?? now()->locale(app()->getLocale())->translatedFormat('j F Y');

            $sheets[] = [
                'diploma_number' => filled($app?->diploma_number) ? (string) $app->diploma_number : '-',
                'pisn_number' => filled($app?->pisn_number) ? (string) $app->pisn_number : '-',
                'student_name' => (string) $student->full_name,
                'nim' => (string) $student->nim,
                'birth_place_date' => $birthPlaceDate,
                'study_program' => (string) ($program?->name ?? '-'),
                'education_level' => (string) ($transcriptBase['student_meta']['education_level'] ?? ($program?->degree_level ?? '-')),
                'graduation_date' => AcademicPeriod::formatLocalizedDate($app?->graduation_date, true) ?? '-',
                'sk_number' => filled($app?->sk_number) ? (string) $app->sk_number : '-',
                'predicate' => $predicate,
                'degree_label' => $degreeLabel,
                'issue_date_label' => $issueDateLabel,
                'rector' => [
                    'title' => filled($campus->signatory_title)
                        ? (string) $campus->signatory_title
                        : __('yudisium.reports.student_diploma.certificate.rector_title'),
                    'name' => filled($campus->signatory_name) ? (string) $campus->signatory_name : '-',
                    'id_label' => filled($campus->signatory_id_number)
                        ? 'NIP. '.(string) $campus->signatory_id_number
                        : '',
                ],
                'dean' => $transcriptBase['dean'],
            ];
        }

        return [
            'title' => __('yudisium.reports.student_diploma.report_title'),
            'heading' => __('yudisium.reports.student_diploma.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => StudentDiplomaReportPage::getUrl([], panel: 'academic'),
            'sheets' => $sheets,
            'filename_slug' => 'ijazah-mahasiswa',
        ];
    }

    /**
     * Resolve matching [student, application] pairs for Transcript & Diploma reports.
     * If student_id is selected, returns just that 1 student; otherwise all participants
     * matching yudisium_period_id, unit_key/unit, and entry_year.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{student: Student, application: ?YudisiumApplication}>
     */
    public function resolveTargetStudentApplications(array $filters): array
    {
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $periodId = is_numeric($filters['yudisium_period_id'] ?? null) && (int) $filters['yudisium_period_id'] > 0
            ? (int) $filters['yudisium_period_id']
            : null;
        $unitKey = filled($filters['unit_key'] ?? $filters['unit'] ?? null)
            ? trim((string) ($filters['unit_key'] ?? $filters['unit']))
            : null;
        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : null;

        if ($studentId !== null) {
            $student = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty', 'entryPeriod', 'semesterStatuses.academicPeriod'])
                ->find($studentId);

            if (! $student instanceof Student) {
                return [];
            }

            $application = YudisiumApplication::query()
                ->with('yudisiumPeriod.academicPeriod')
                ->where('student_id', (int) $student->getKey())
                ->when($periodId !== null, static fn (Builder $q): Builder => $q->where('yudisium_period_id', $periodId))
                ->orderByDesc('is_participant')
                ->orderByDesc('id')
                ->first()
                ?? YudisiumApplication::query()
                    ->with('yudisiumPeriod.academicPeriod')
                    ->where('student_id', (int) $student->getKey())
                    ->orderByDesc('is_participant')
                    ->orderByDesc('id')
                    ->first();

            return [
                [
                    'student' => $student,
                    'application' => $application,
                ],
            ];
        }

        $query = $this->participantService->buildParticipantsBaseQuery($periodId, $unitKey);

        if ($entryYear !== null) {
            $this->applyEntryYearConstraint($query, $entryYear);
        }

        /** @var Collection<int, YudisiumApplication> $applications */
        $applications = $query
            ->orderBy('academic_students.nim', 'asc')
            ->orderBy('yudisium_applications.id', 'asc')
            ->get();

        $results = [];
        foreach ($applications as $app) {
            if ($app->student instanceof Student) {
                $results[] = [
                    'student' => $app->student,
                    'application' => $app,
                ];
            }
        }

        return $results;
    }

    /**
     * Apply cohort year (Angkatan) filter on a joined academic_students query (SQLite + MySQL compatible).
     *
     * @param  Builder<YudisiumApplication>  $query
     */
    public function applyEntryYearConstraint(Builder $query, string $entryYear): void
    {
        $yearInt = is_numeric($entryYear) ? (int) $entryYear : null;
        $prefix = $entryYear.'%';

        $query->where(static function (Builder $inner) use ($yearInt, $prefix): void {
            if ($yearInt !== null) {
                $inner->where('academic_students.cohort_year', $yearInt)
                    ->orWhere('academic_students.entry_period_code', 'like', $prefix);
            } else {
                $inner->where('academic_students.entry_period_code', 'like', $prefix);
            }
        });
    }
}
