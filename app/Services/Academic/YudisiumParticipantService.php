<?php

namespace App\Services\Academic;

use App\Enums\StudentStatus;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationHistory;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Academic\YudisiumPisnImportLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

/**
 * Business & Excel/ZIP utility service powering SIM Akademik
 * Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta (list-yudisium).
 *
 * All helper methods are public for cross-service reuse across resources,
 * controllers, reports, and future detail/history subpages.
 */
class YudisiumParticipantService
{
    public const SHEET_INPUT = 'Format Isian';

    public const SHEET_PERIODS = 'Daftar Periode Yudisium';

    /**
     * Exact 12-column schema matching template_import_pin.xlsx.
     *
     * @var list<string>
     */
    public const PISN_TEMPLATE_HEADERS = [
        'NIM',
        'Nama',
        'Tgl. Keluar',
        'Tgl. SK Yudisium',
        'No. SK Yudisium',
        'Tgl. Ijasah',
        'No. Ijazah dari Perguruan Tinggi',
        'Tgl. Transkrip',
        'No. Transkrip',
        'No. Ijazah Nasional (PISN/Sertifikat Profesi)',
        'Tgl. SKPI',
        'No. SKPI',
    ];

    /**
     * Exact 15-column schema matching template_import_yudisium.xlsx.
     *
     * @var list<string>
     */
    public const YUDISIUM_TEMPLATE_HEADERS = [
        'Mahasiswa (NIM)',
        'Nama',
        'Periode Yudisium',
        'Tgl. Keluar (wajib isi agar mahasiswa Lulus)',
        'Tgl. SK Yudisium (YYYY-MM-DD) (wajib isi agar mahasiswa Lulus)',
        'No. SK Yudisium (wajib isi agar mahasiswa Lulus)',
        'Tgl. Ijasah (YYYY-MM-DD)',
        'No. Ijazah Nasional (PISN/Sertifikat Profesi)',
        'No. Ijazah',
        'Tgl. Transkrip (YYYY-MM-DD)',
        'No. Transkrip',
        'Ijazah Sudah Diambil? (Iya = 1 , Tidak = 0)',
        'Tgl. Pengambilan Ijazah (YYYY-MM-DD)',
        'Tgl. SKPI (YYYY-MM-DD)',
        'No. SKPI',
    ];

    /**
     * Exact 3-column schema for Sheet 2 of template_import_yudisium.xlsx.
     *
     * @var list<string>
     */
    public const YUDISIUM_PERIOD_SHEET_HEADERS = [
        'Periode Yudisium',
        'Nama Periode Yudisium',
        'Periode Akademik',
    ];

    public function __construct(
        public readonly YudisiumService $yudisiumService,
        public readonly SemesterStatusService $semesterStatusService,
    ) {}

    /**
     * Resolve standard Indonesian graduation predicate based on GPA and study semester count.
     */
    public function resolveGraduationPredicate(float $ipk, int $semesterCount = 8): string
    {
        if ($ipk >= 3.51 && $semesterCount <= 10) {
            return 'Dengan Pujian';
        }

        if ($ipk >= 3.01) {
            return 'Sangat Memuaskan';
        }

        if ($ipk >= 2.76) {
            return 'Memuaskan';
        }

        return '-';
    }

    /**
     * Extract normalized student semester, passed credits, GPA, and predicate from latest AKM snapshot.
     *
     * @return array{semester: int, credits: int, ipk: float, ipk_formatted: string, predicate: string}
     */
    public function resolveStudentMetrics(Student $student): array
    {
        $latestAkm = $student->resolveLatestSemesterStatus();

        $semester = max(
            1,
            (int) ($latestAkm?->semester_number ?? 0),
            (int) ($student->current_semester ?? 1),
        );

        $credits = 0;
        if ($latestAkm instanceof StudentSemesterStatus) {
            if ((int) $latestAkm->passed_credits > 0) {
                $credits = (int) $latestAkm->passed_credits;
            } elseif ((int) $latestAkm->total_credits > 0) {
                $credits = (int) $latestAkm->total_credits;
            }
        }
        if ($credits === 0 && (int) ($student->total_credits ?? 0) > 0) {
            $credits = (int) $student->total_credits;
        }

        $ipk = 0.0;
        if ($latestAkm instanceof StudentSemesterStatus) {
            if ((float) $latestAkm->passed_ipk > 0) {
                $ipk = (float) $latestAkm->passed_ipk;
            } elseif ((float) $latestAkm->ipk > 0) {
                $ipk = (float) $latestAkm->ipk;
            } elseif ((float) $latestAkm->total_ipk > 0) {
                $ipk = (float) $latestAkm->total_ipk;
            }
        }
        if ($ipk <= 0.0 && (float) ($student->gpa ?? 0) > 0) {
            $ipk = (float) $student->gpa;
        }

        $ipk = round($ipk, 2);

        return [
            'semester' => $semester,
            'credits' => $credits,
            'ipk' => $ipk,
            'ipk_formatted' => number_format($ipk, 2, '.', ''),
            'predicate' => $this->resolveGraduationPredicate($ipk, $semester),
        ];
    }

    /**
     * Upsert a YudisiumApplication participant record with all document numbers & dates.
     *
     * Exact Graduation Rule:
     * When sk_number, sk_date, AND graduation_date are ALL non-empty, automatically updates
     * academic_students.status = 'graduated' (syncing status_code = 'L') and sets graduation_predicate
     * inside DB::transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrUpdateParticipant(array $data, ?string $historyActionLabel = null): YudisiumApplication
    {
        $studentId = (int) ($data['student_id'] ?? 0);
        $yudisiumPeriodId = (int) ($data['yudisium_period_id'] ?? 0);

        /** @var Student $student */
        $student = Student::query()
            ->withoutUnitScope()
            ->with(['semesterStatuses.academicPeriod', 'studyProgram'])
            ->findOrFail($studentId);

        /** @var YudisiumPeriod $period */
        $period = YudisiumPeriod::query()->findOrFail($yudisiumPeriodId);

        return DB::transaction(function () use ($student, $period, $data, $historyActionLabel): YudisiumApplication {
            $existing = YudisiumApplication::query()
                ->with('yudisiumPeriod.academicPeriod')
                ->where('student_id', (int) $student->getKey())
                ->where('yudisium_period_id', (int) $period->getKey())
                ->first();

            if (! $existing instanceof YudisiumApplication && is_numeric($data['application_id'] ?? null)) {
                $existing = YudisiumApplication::query()
                    ->with('yudisiumPeriod.academicPeriod')
                    ->whereKey((int) $data['application_id'])
                    ->where('student_id', (int) $student->getKey())
                    ->first();
            }

            $wasExisting = $existing instanceof YudisiumApplication;
            $beforeValues = $wasExisting ? $this->extractTrackedAuditValues($existing) : null;

            $now = now();
            $userId = Auth::id();

            $graduationDate = $this->normalizeNullableDate($data['graduation_date'] ?? null);
            $skDate = $this->normalizeNullableDate($data['sk_date'] ?? null);
            $skNumber = $this->normalizeNullableString($data['sk_number'] ?? null);
            $diplomaDate = $this->normalizeNullableDate($data['diploma_date'] ?? null);
            $diplomaNumber = $this->normalizeNullableString($data['diploma_number'] ?? null);
            $transcriptDate = $this->normalizeNullableDate($data['transcript_date'] ?? null);
            $transcriptNumber = $this->normalizeNullableString($data['transcript_number'] ?? null);
            $skpiNumber = $this->normalizeNullableString($data['skpi_number'] ?? null);
            $skpiDate = $this->normalizeNullableDate($data['skpi_date'] ?? null);
            $pisnNumber = $this->normalizeNullableString($data['pisn_number'] ?? null);
            $diplomaCollectedAt = $this->normalizeNullableDate($data['diploma_collected_at'] ?? null);

            $isDiplomaCollected = array_key_exists('is_diploma_collected', $data)
                ? (bool) $data['is_diploma_collected']
                : ($diplomaCollectedAt !== null || (bool) ($existing?->is_diploma_collected ?? false));

            if ($diplomaCollectedAt !== null && ! array_key_exists('is_diploma_collected', $data)) {
                $isDiplomaCollected = true;
            }

            if (! $isDiplomaCollected) {
                $diplomaCollectedAt = null;
            }

            $shouldGraduate = $skNumber !== null && $skDate !== null && $graduationDate !== null;
            $metrics = $this->resolveStudentMetrics($student);

            $predicate = $this->normalizeNullableString($data['graduation_predicate'] ?? null);
            if ($predicate === null) {
                if ((bool) $period->auto_graduation_predicate) {
                    $predicate = $shouldGraduate
                        ? $metrics['predicate']
                        : ($existing?->graduation_predicate ?: $metrics['predicate']);
                } else {
                    $predicate = $existing?->graduation_predicate;
                }
            }

            $payload = [
                'yudisium_period_id' => (int) $period->getKey(),
                'verification_status' => YudisiumApplication::STATUS_APPROVED,
                'is_participant' => true,
                'registered_at' => $existing?->registered_at ?? $now,
                'approved_at' => $existing?->approved_at ?? $now,
                'approved_by' => $existing?->approved_by ?? ($userId !== null ? (int) $userId : null),
                'graduation_date' => $graduationDate,
                'sk_date' => $skDate,
                'sk_number' => $skNumber,
                'diploma_date' => $diplomaDate,
                'diploma_number' => $diplomaNumber,
                'transcript_date' => $transcriptDate,
                'transcript_number' => $transcriptNumber,
                'skpi_number' => $skpiNumber,
                'skpi_date' => $skpiDate,
                'pisn_number' => $pisnNumber,
                'is_diploma_collected' => $isDiplomaCollected,
                'diploma_collected_at' => $diplomaCollectedAt,
                'graduation_predicate' => $predicate,
            ];

            if ($existing instanceof YudisiumApplication) {
                $existing->update($payload);
                $application = $existing;
            } else {
                $payload['student_id'] = (int) $student->getKey();
                $payload['is_eligible_snapshot'] = true;

                /** @var YudisiumApplication $application */
                $application = YudisiumApplication::query()->create($payload);
            }

            $this->yudisiumService->ensureApplicationDocumentsSeeded($application);

            if ($shouldGraduate) {
                $student->status = StudentStatus::Graduated;
                $student->save();
            }

            $this->yudisiumService->clearEvaluationCache();

            $fresh = $application->fresh([
                'student.studyProgram',
                'student.entryPeriod',
                'yudisiumPeriod.academicPeriod',
            ]) ?? $application;

            $afterValues = $this->extractTrackedAuditValues($fresh);
            $resolvedAction = $historyActionLabel
                ?? ($wasExisting ? YudisiumApplicationHistory::ACTION_UPDATE : YudisiumApplicationHistory::ACTION_CREATE);

            if (! $wasExisting || $beforeValues !== $afterValues) {
                $this->recordHistory(
                    app: $fresh,
                    actionLabel: $resolvedAction,
                    oldValues: $beforeValues,
                    newValues: $afterValues,
                );
            }

            return $fresh;
        });
    }

    /**
     * Build the exact 1-sheet ("Format Isian", 12 columns) PISN import Excel template,
     * pre-populated with existing participants matching optional period & unit filters.
     */
    public function buildPisnTemplateSpreadsheet(?int $yudisiumPeriodId = null, ?string $unitKey = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(self::SHEET_INPUT);

        $widths = [18, 28, 16, 18, 24, 16, 28, 16, 24, 34, 16, 22];
        $this->populateSheetHeaders($sheet, self::PISN_TEMPLATE_HEADERS, $widths);

        $participants = $this->buildParticipantsBaseQuery($yudisiumPeriodId, $unitKey)
            ->orderBy('academic_students.nim', 'asc')
            ->orderBy('yudisium_applications.id', 'asc')
            ->get();

        $rowNum = 2;
        foreach ($participants as $app) {
            $student = $app->student;
            $values = [
                (string) ($student?->nim ?? ''),
                (string) ($student?->full_name ?? ''),
                $this->formatDateForExcel($app->graduation_date),
                $this->formatDateForExcel($app->sk_date),
                (string) ($app->sk_number ?? ''),
                $this->formatDateForExcel($app->diploma_date),
                (string) ($app->diploma_number ?? ''),
                $this->formatDateForExcel($app->transcript_date),
                (string) ($app->transcript_number ?? ''),
                (string) ($app->pisn_number ?? ''),
                $this->formatDateForExcel($app->skpi_date),
                (string) ($app->skpi_number ?? ''),
            ];

            foreach ($values as $colIdx => $cellVal) {
                $sheet->setCellValueExplicit([$colIdx + 1, $rowNum], $cellVal, DataType::TYPE_STRING);
            }
            $this->applyRowBorders($sheet, $rowNum, count(self::PISN_TEMPLATE_HEADERS));
            $rowNum++;
        }

        // Preserve leading zeros on NIM and PISN columns for manual entry
        $sheet->getStyle('A2:A500')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('J2:J500')->getNumberFormat()->setFormatCode('@');
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Parse an uploaded PISN .xlsx/.xls file and update ONLY pisn_number on existing
     * YudisiumApplication participants matched by NIM (optionally scoped by period & unit).
     *
     * @return array{updated: int, skipped: int, not_found: int}
     */
    public function importPisnFromExcel(
        string $absolutePath,
        ?int $yudisiumPeriodId = null,
        ?string $unitKey = null,
    ): array {
        $startedAt = now();
        $log = null;

        if (Schema::hasTable('yudisium_pisn_import_logs')) {
            $log = YudisiumPisnImportLog::query()->create([
                'yudisium_period_id' => $yudisiumPeriodId !== null && $yudisiumPeriodId > 0 ? $yudisiumPeriodId : null,
                'unit_key' => filled($unitKey) ? trim((string) $unitKey) : null,
                'started_at' => $startedAt,
                'status' => YudisiumPisnImportLog::STATUS_RUNNING,
                'created_by' => Auth::id(),
            ]);
        }

        if (! is_file($absolutePath)) {
            $this->finalizePisnImportLog(
                log: $log,
                startedAt: $startedAt,
                totalRows: 0,
                successCount: 0,
                failedCount: 0,
                status: YudisiumPisnImportLog::STATUS_FAILED,
                notes: __('yudisium.participants.import_errors.file_missing'),
                errorDetails: [__('yudisium.participants.import_errors.file_missing')],
            );

            return ['updated' => 0, 'skipped' => 0, 'not_found' => 0];
        }

        $spreadsheet = null;

        try {
            $spreadsheet = IOFactory::load($absolutePath);
            $sheet = $spreadsheet->getSheetByName(self::SHEET_INPUT) ?? $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestDataRow();

            if ($highestRow < 2) {
                $this->finalizePisnImportLog(
                    log: $log,
                    startedAt: $startedAt,
                    totalRows: 0,
                    successCount: 0,
                    failedCount: 0,
                    status: YudisiumPisnImportLog::STATUS_COMPLETED,
                    notes: __('yudisium.participants.import_errors.empty_file'),
                    errorDetails: [],
                );

                return ['updated' => 0, 'skipped' => 0, 'not_found' => 0];
            }

            $pisnColIndex = $this->resolvePisnColumnIndex($sheet);
            $participants = $this->buildParticipantsBaseQuery($yudisiumPeriodId, $unitKey)
                ->orderByDesc('yudisium_applications.id')
                ->get();

            /** @var array<string, YudisiumApplication> $participantsByNim */
            $participantsByNim = [];
            foreach ($participants as $participant) {
                $nimKey = trim((string) ($participant->student?->nim ?? ''));
                if ($nimKey !== '' && ! isset($participantsByNim[$nimKey])) {
                    $participantsByNim[$nimKey] = $participant;
                }
            }

            $updated = 0;
            $skipped = 0;
            $notFound = 0;
            $errorDetails = [];

            DB::transaction(function () use (
                $sheet,
                $highestRow,
                $pisnColIndex,
                $participantsByNim,
                &$updated,
                &$skipped,
                &$notFound,
                &$errorDetails,
            ): void {
                for ($rowIndex = 2; $rowIndex <= $highestRow; $rowIndex++) {
                    $nim = $this->readCellString($sheet->getCell([1, $rowIndex])->getValue());
                    $pisn = $this->readCellString($sheet->getCell([$pisnColIndex, $rowIndex])->getValue());

                    if ($nim === '' && $pisn === '') {
                        continue;
                    }

                    if ($nim === '' || $pisn === '') {
                        $skipped++;
                        $errorDetails[] = __('yudisium.participants.pisn_status.row_skipped', ['row' => $rowIndex]);

                        continue;
                    }

                    $participant = $participantsByNim[$nim] ?? null;

                    if (! $participant instanceof YudisiumApplication) {
                        $notFound++;
                        $errorDetails[] = __('yudisium.participants.pisn_status.row_not_found', [
                            'row' => $rowIndex,
                            'nim' => $nim,
                        ]);

                        continue;
                    }

                    $oldPisn = $participant->pisn_number;
                    $participant->update([
                        'pisn_number' => $pisn,
                    ]);

                    if ((string) ($oldPisn ?? '') !== $pisn) {
                        $pisnLabel = __('yudisium.participants.form.fields.pisn_number');
                        $this->recordHistory(
                            app: $participant,
                            actionLabel: YudisiumApplicationHistory::ACTION_IMPORT_PISN,
                            oldValues: [$pisnLabel => filled($oldPisn) ? (string) $oldPisn : '-'],
                            newValues: [$pisnLabel => $pisn],
                        );
                    }

                    $updated++;
                }
            });

            $failedCount = $skipped + $notFound;
            $totalRows = $updated + $failedCount;
            $notes = __('yudisium.participants.notifications.import_pisn_result', [
                'updated' => $updated,
                'skipped' => $skipped,
                'not_found' => $notFound,
            ]);

            $this->finalizePisnImportLog(
                log: $log,
                startedAt: $startedAt,
                totalRows: $totalRows,
                successCount: $updated,
                failedCount: $failedCount,
                status: YudisiumPisnImportLog::STATUS_COMPLETED,
                notes: $notes,
                errorDetails: $errorDetails,
            );

            return [
                'updated' => $updated,
                'skipped' => $skipped,
                'not_found' => $notFound,
            ];
        } catch (Throwable $e) {
            $this->finalizePisnImportLog(
                log: $log,
                startedAt: $startedAt,
                totalRows: 0,
                successCount: 0,
                failedCount: 0,
                status: YudisiumPisnImportLog::STATUS_FAILED,
                notes: $e->getMessage(),
                errorDetails: [$e->getMessage()],
            );

            return ['updated' => 0, 'skipped' => 0, 'not_found' => 0];
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }

    /**
     * Build the exact 2-sheet Yudisium import Excel template:
     * - Sheet 1: "Format Isian" (15 exact columns)
     * - Sheet 2: "Daftar Periode Yudisium" (3 exact columns populated from yudisium_periods)
     */
    public function buildYudisiumTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Format Isian
        $inputSheet = $spreadsheet->getActiveSheet();
        $inputSheet->setTitle(self::SHEET_INPUT);
        $inputWidths = [20, 26, 22, 24, 24, 24, 18, 30, 22, 18, 22, 24, 24, 18, 22];
        $this->populateSheetHeaders($inputSheet, self::YUDISIUM_TEMPLATE_HEADERS, $inputWidths);
        $inputSheet->getStyle('A2:A500')->getNumberFormat()->setFormatCode('@');
        $inputSheet->getStyle('C2:C500')->getNumberFormat()->setFormatCode('@');
        $inputSheet->getStyle('H2:I500')->getNumberFormat()->setFormatCode('@');

        // Sheet 2: Daftar Periode Yudisium
        $periodSheet = $spreadsheet->createSheet();
        $periodSheet->setTitle(self::SHEET_PERIODS);
        $this->populateSheetHeaders($periodSheet, self::YUDISIUM_PERIOD_SHEET_HEADERS, [24, 34, 28]);

        if (Schema::hasTable('yudisium_periods')) {
            $periods = YudisiumPeriod::query()
                ->with('academicPeriod')
                ->orderByDesc('id')
                ->get();

            $rowNum = 2;
            foreach ($periods as $period) {
                $periodSheet->setCellValueExplicit([1, $rowNum], (string) $period->code, DataType::TYPE_STRING);
                $periodSheet->setCellValueExplicit([2, $rowNum], (string) $period->name, DataType::TYPE_STRING);
                $periodSheet->setCellValueExplicit([3, $rowNum], (string) ($period->academicPeriod?->name ?? '-'), DataType::TYPE_STRING);
                $this->applyRowBorders($periodSheet, $rowNum, 3);
                $rowNum++;
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Parse an uploaded Yudisium .xlsx/.xls file, upsert YudisiumApplication (is_participant = true),
     * and trigger automatic student graduation when Tgl. Keluar, Tgl. SK Yudisium, and No. SK Yudisium
     * are all filled.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importYudisiumFromExcel(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [__('yudisium.participants.import_errors.file_missing')],
            ];
        }

        $spreadsheet = null;

        try {
            $spreadsheet = IOFactory::load($absolutePath);
            $sheet = $spreadsheet->getSheetByName(self::SHEET_INPUT) ?? $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestDataRow();

            if ($highestRow < 2) {
                return [
                    'imported' => 0,
                    'skipped' => 0,
                    'errors' => [__('yudisium.participants.import_errors.empty_file')],
                ];
            }

            $studentsByNim = Student::query()
                ->withoutUnitScope()
                ->get()
                ->keyBy(static fn (Student $student): string => trim((string) $student->nim));

            $periods = YudisiumPeriod::query()->get();
            $periodsById = [];
            $periodsByCode = [];
            $periodsByName = [];

            foreach ($periods as $period) {
                $periodsById[(string) $period->getKey()] = $period;
                $periodsByCode[Str::lower(trim((string) $period->code))] = $period;
                $periodsByName[Str::lower(trim((string) $period->name))] = $period;
            }

            $imported = 0;
            $skipped = 0;
            $errors = [];

            DB::transaction(function () use (
                $sheet,
                $highestRow,
                $studentsByNim,
                $periodsById,
                $periodsByCode,
                $periodsByName,
                &$imported,
                &$skipped,
                &$errors,
            ): void {
                for ($rowIndex = 2; $rowIndex <= $highestRow; $rowIndex++) {
                    $nim = $this->readCellString($sheet->getCell([1, $rowIndex])->getValue());
                    $periodToken = $this->readCellString($sheet->getCell([3, $rowIndex])->getValue());

                    $graduationDate = $this->parseExcelDate($sheet->getCell([4, $rowIndex])->getValue());
                    $skDate = $this->parseExcelDate($sheet->getCell([5, $rowIndex])->getValue());
                    $skNumber = $this->readCellString($sheet->getCell([6, $rowIndex])->getValue());
                    $diplomaDate = $this->parseExcelDate($sheet->getCell([7, $rowIndex])->getValue());
                    $pisnNumber = $this->readCellString($sheet->getCell([8, $rowIndex])->getValue());
                    $diplomaNumber = $this->readCellString($sheet->getCell([9, $rowIndex])->getValue());
                    $transcriptDate = $this->parseExcelDate($sheet->getCell([10, $rowIndex])->getValue());
                    $transcriptNumber = $this->readCellString($sheet->getCell([11, $rowIndex])->getValue());
                    $collectedRaw = $this->readCellString($sheet->getCell([12, $rowIndex])->getValue());
                    $diplomaCollectedAt = $this->parseExcelDate($sheet->getCell([13, $rowIndex])->getValue());
                    $skpiDate = $this->parseExcelDate($sheet->getCell([14, $rowIndex])->getValue());
                    $skpiNumber = $this->readCellString($sheet->getCell([15, $rowIndex])->getValue());

                    if ($nim === '' && $periodToken === '' && $skNumber === '' && $diplomaNumber === '' && $pisnNumber === '') {
                        continue;
                    }

                    if ($nim === '' || $periodToken === '') {
                        $skipped++;
                        $errors[] = __('yudisium.participants.import_errors.row_missing_required', ['row' => $rowIndex]);

                        continue;
                    }

                    /** @var Student|null $student */
                    $student = $studentsByNim->get($nim);
                    if (! $student instanceof Student) {
                        $skipped++;
                        $errors[] = __('yudisium.participants.import_errors.row_student_not_found', [
                            'row' => $rowIndex,
                            'nim' => $nim,
                        ]);

                        continue;
                    }

                    $periodLower = Str::lower($periodToken);
                    /** @var YudisiumPeriod|null $period */
                    $period = $periodsById[$periodToken]
                        ?? $periodsByCode[$periodLower]
                        ?? $periodsByName[$periodLower]
                        ?? null;

                    if (! $period instanceof YudisiumPeriod) {
                        $skipped++;
                        $errors[] = __('yudisium.participants.import_errors.row_period_not_found', [
                            'row' => $rowIndex,
                            'period' => $periodToken,
                        ]);

                        continue;
                    }

                    $isDiplomaCollected = $this->parseBooleanFlag($collectedRaw, $diplomaCollectedAt !== null);

                    $this->createOrUpdateParticipant([
                        'student_id' => (int) $student->getKey(),
                        'yudisium_period_id' => (int) $period->getKey(),
                        'graduation_date' => $graduationDate,
                        'sk_date' => $skDate,
                        'sk_number' => $skNumber !== '' ? $skNumber : null,
                        'diploma_date' => $diplomaDate,
                        'pisn_number' => $pisnNumber !== '' ? $pisnNumber : null,
                        'diploma_number' => $diplomaNumber !== '' ? $diplomaNumber : null,
                        'transcript_date' => $transcriptDate,
                        'transcript_number' => $transcriptNumber !== '' ? $transcriptNumber : null,
                        'is_diploma_collected' => $isDiplomaCollected,
                        'diploma_collected_at' => $diplomaCollectedAt,
                        'skpi_date' => $skpiDate,
                        'skpi_number' => $skpiNumber !== '' ? $skpiNumber : null,
                    ], YudisiumApplicationHistory::ACTION_IMPORT_YUDISIUM);

                    $imported++;
                }
            });

            return [
                'imported' => $imported,
                'skipped' => $skipped,
                'errors' => $errors,
            ];
        } catch (Throwable $e) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [$e->getMessage()],
            ];
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }

    /**
     * Collect uploaded graduate photo files from matching participants (photo_file_path on public disk,
     * falling back to student.photo_path) into a temporary ZIP archive named {NIM}_{SlugName}.{ext}.
     *
     * Returns null when zero readable photos exist.
     */
    public function buildGraduatePhotosZip(?int $yudisiumPeriodId, ?string $unitKey): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $participants = $this->buildParticipantsBaseQuery($yudisiumPeriodId, $unitKey)
            ->orderBy('academic_students.nim', 'asc')
            ->get();

        $filesToPack = [];
        $usedNames = [];

        foreach ($participants as $app) {
            $student = $app->student;
            if (! $student instanceof Student) {
                continue;
            }

            $resolvedPath = $this->resolveReadablePublicPhotoPath($app->photo_file_path)
                ?? $this->resolveReadablePublicPhotoPath($student->photo_path);

            if ($resolvedPath === null) {
                continue;
            }

            $ext = strtolower(pathinfo($resolvedPath, PATHINFO_EXTENSION) ?: 'jpg');
            $nimPart = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $student->nim) ?: 'student';
            $nameSlug = Str::slug((string) $student->full_name) ?: 'mahasiswa';
            $entryName = sprintf('%s_%s.%s', $nimPart, $nameSlug, $ext);

            if (isset($usedNames[$entryName])) {
                $usedNames[$entryName]++;
                $entryName = sprintf('%s_%s_%d.%s', $nimPart, $nameSlug, $usedNames[$entryName], $ext);
            } else {
                $usedNames[$entryName] = 1;
            }

            $filesToPack[] = [
                'source' => $resolvedPath,
                'entry' => $entryName,
            ];
        }

        if ($filesToPack === []) {
            return null;
        }

        $tempDir = storage_path('app/tmp-yudisium-zips');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $zipPath = $tempDir.DIRECTORY_SEPARATOR.'foto-lulus-'.Str::uuid()->toString().'.zip';
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $added = 0;
        foreach ($filesToPack as $item) {
            if ($zip->addFile($item['source'], $item['entry'])) {
                $added++;
            }
        }

        $zip->close();

        if ($added === 0 || ! is_file($zipPath)) {
            @unlink($zipPath);

            return null;
        }

        return $zipPath;
    }

    /**
     * Stream a PhpSpreadsheet instance as a downloadable .xlsx response.
     */
    public function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build a base query of is_participant = true rows optionally filtered by YudisiumPeriod & Unit Kerja.
     *
     * @return Builder<YudisiumApplication>
     */
    public function buildParticipantsBaseQuery(?int $yudisiumPeriodId = null, ?string $unitKey = null): Builder
    {
        $query = YudisiumApplication::query()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->select('yudisium_applications.*')
            ->with([
                'student.studyProgram',
                'student.entryPeriod',
                'student.semesterStatuses.academicPeriod',
                'yudisiumPeriod.academicPeriod',
            ])
            ->where('yudisium_applications.is_participant', true);

        if ($yudisiumPeriodId !== null && $yudisiumPeriodId > 0) {
            $query->where('yudisium_applications.yudisium_period_id', $yudisiumPeriodId);
        }

        $normalizedUnit = is_string($unitKey) ? trim($unitKey) : '';
        if ($normalizedUnit !== '') {
            $programIds = $this->yudisiumService->resolveLeafStudyProgramIds($normalizedUnit);
            if ($programIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('academic_students.study_program_id', $programIds);
            }
        }

        return $query;
    }

    /**
     * Localized student status filter options keyed by StudentStatus enum value.
     *
     * @return array<string, string>
     */
    public function getStudentStatusFilterOptions(): array
    {
        $options = [];
        foreach (StudentStatus::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    /**
     * Cohort year options for Angkatan filters.
     *
     * @return array<string, string>
     */
    public function getEntryYearOptions(): array
    {
        return $this->semesterStatusService->getEntryYearOptions();
    }

    /**
     * Search students by NIM or full name for searchable Select fields.
     *
     * @return array<int, string>
     */
    public function searchStudentOptions(string $search = '', int $limit = 50): array
    {
        $needle = trim($search);

        return Student::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->when($needle !== '', static function (Builder $q) use ($needle): void {
                $like = '%'.$needle.'%';
                $q->where(static function (Builder $inner) use ($like): void {
                    $inner->where('nim', 'like', $like)
                        ->orWhere('full_name', 'like', $like);
                });
            })
            ->orderBy('nim')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Student $student): array => [
                (int) $student->getKey() => $this->formatStudentOptionLabel($student),
            ])
            ->all();
    }

    /**
     * Format single student select option label ("NIM - Full Name (Study Program)").
     */
    public function formatStudentOptionLabel(Student $student): string
    {
        $program = $student->studyProgram?->formatted_name;

        return filled($program)
            ? sprintf('%s - %s (%s)', $student->nim, $student->full_name, $program)
            : sprintf('%s - %s', $student->nim, $student->full_name);
    }

    /**
     * Resolve display label for a YudisiumPeriod formatted as "{name} ({academic_period_name})".
     */
    public function formatYudisiumPeriodColumnLabel(?YudisiumPeriod $period): string
    {
        if (! $period instanceof YudisiumPeriod) {
            return '-';
        }

        $academicName = $period->academicPeriod?->name;

        return filled($academicName)
            ? sprintf('%s (%s)', $period->name, $academicName)
            : (string) $period->name;
    }

    /**
     * Resolve localized student status label & Filament color safely without enum string casting.
     *
     * @return array{label: string, color: string}
     */
    public function resolveStudentStatusDisplay(?Student $student): array
    {
        if (! $student instanceof Student) {
            return ['label' => '-', 'color' => 'gray'];
        }

        if ($student->status instanceof StudentStatus) {
            return [
                'label' => $student->status->getLabel(),
                'color' => is_string($student->status->getColor()) ? $student->status->getColor() : 'gray',
            ];
        }

        $raw = YudisiumService::unwrapEnumValue($student->status);
        $case = StudentStatus::tryFrom($raw);

        if ($case instanceof StudentStatus) {
            return [
                'label' => $case->getLabel(),
                'color' => is_string($case->getColor()) ? $case->getColor() : 'gray',
            ];
        }

        return ['label' => $raw !== '' ? $raw : '-', 'color' => 'gray'];
    }

    /**
     * Parse YYYY-MM-DD strings, DD-MM-YYYY strings, or Excel numeric serial dates into YYYY-MM-DD.
     */
    public function parseExcelDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        if (is_numeric($value)) {
            $numeric = (float) $value;
            if ($numeric > 20000 && $numeric < 90000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($numeric))->toDateString();
                } catch (Throwable) {
                    return null;
                }
            }
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-') {
            return null;
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Populate styled header cells and column widths on a PhpSpreadsheet worksheet.
     *
     * @param  list<string>  $headers
     * @param  list<int>  $widths
     */
    public function populateSheetHeaders(Worksheet $sheet, array $headers, array $widths): void
    {
        $colCount = count($headers);

        foreach ($headers as $idx => $label) {
            $colNum = $idx + 1;
            $colLetter = Coordinate::stringFromColumnIndex($colNum);
            $sheet->setCellValueExplicit([$colNum, 1], $label, DataType::TYPE_STRING);
            $sheet->getColumnDimension($colLetter)->setWidth($widths[$idx] ?? 20);
        }

        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $headerRange = "A1:{$lastCol}1";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2E8F0'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
    }

    /**
     * Apply subtle thin borders across a populated spreadsheet row.
     */
    public function applyRowBorders(Worksheet $sheet, int $rowNum, int $columnCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($columnCount);
        $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
    }

    /**
     * Detect the PISN column index (1-based) by header inspection, defaulting to column 10 (J).
     */
    public function resolvePisnColumnIndex(Worksheet $sheet): int
    {
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($col = 1; $col <= $highestColIndex; $col++) {
            $header = Str::lower(trim((string) $sheet->getCell([$col, 1])->getValue()));
            if (str_contains($header, 'pisn') || str_contains($header, 'ijazah nasional')) {
                return $col;
            }
        }

        return 10;
    }

    /**
     * Resolve a relative public disk photo path into an absolute readable local file path.
     */
    public function resolveReadablePublicPhotoPath(?string $relativePath): ?string
    {
        if (blank($relativePath)) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        if (! Storage::disk('public')->exists($normalized)) {
            return null;
        }

        $absolute = Storage::disk('public')->path($normalized);

        return is_file($absolute) && is_readable($absolute) ? $absolute : null;
    }

    /**
     * Parse truthy/falsy Excel flag for "Ijazah Sudah Diambil? (Iya = 1 , Tidak = 0)".
     */
    public function parseBooleanFlag(string $raw, bool $default = false): bool
    {
        $normalized = Str::lower(trim($raw));
        if ($normalized === '') {
            return $default;
        }

        return in_array($normalized, ['1', 'iya', 'ya', 'yes', 'true', 'sudah'], true);
    }

    /**
     * Convert a spreadsheet cell value into a trimmed string safely.
     */
    public function readCellString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value) && floor($value) === $value) {
            return number_format($value, 0, '', '');
        }

        return trim((string) $value);
    }

    /**
     * Normalize optional string input to trimmed string or null.
     */
    public function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Normalize optional date input to YYYY-MM-DD or null.
     */
    public function normalizeNullableDate(mixed $value): ?string
    {
        return $this->parseExcelDate($value);
    }

    /**
     * Format date model attribute for Excel template cell.
     */
    public function formatDateForExcel(mixed $date): string
    {
        if ($date instanceof CarbonInterface) {
            return $date->toDateString();
        }

        return filled($date) ? (string) $date : '';
    }

    /**
     * Extract human-readable tracked participant fields for clean before/after Histori Perubahan diffs.
     *
     * @return array<string, string>
     */
    public function extractTrackedAuditValues(YudisiumApplication $app): array
    {
        $app->loadMissing('yudisiumPeriod.academicPeriod');

        return [
            __('yudisium.participants.form.fields.yudisium_period_id') => $this->formatYudisiumPeriodColumnLabel($app->yudisiumPeriod),
            __('yudisium.participants.form.fields.graduation_date') => AcademicPeriod::formatLocalizedDate($app->graduation_date) ?? '-',
            __('yudisium.participants.form.fields.sk_date') => AcademicPeriod::formatLocalizedDate($app->sk_date) ?? '-',
            __('yudisium.participants.form.fields.sk_number') => filled($app->sk_number) ? (string) $app->sk_number : '-',
            __('yudisium.participants.form.fields.diploma_date') => AcademicPeriod::formatLocalizedDate($app->diploma_date) ?? '-',
            __('yudisium.participants.form.fields.diploma_number') => filled($app->diploma_number) ? (string) $app->diploma_number : '-',
            __('yudisium.participants.form.fields.transcript_date') => AcademicPeriod::formatLocalizedDate($app->transcript_date) ?? '-',
            __('yudisium.participants.form.fields.transcript_number') => filled($app->transcript_number) ? (string) $app->transcript_number : '-',
            __('yudisium.participants.form.fields.skpi_number') => filled($app->skpi_number) ? (string) $app->skpi_number : '-',
            __('yudisium.participants.form.fields.skpi_date') => AcademicPeriod::formatLocalizedDate($app->skpi_date) ?? '-',
            __('yudisium.participants.form.fields.pisn_number') => filled($app->pisn_number) ? (string) $app->pisn_number : '-',
            __('yudisium.participants.form.fields.is_diploma_collected') => $app->is_diploma_collected
                ? __('yudisium.detail.yes')
                : __('yudisium.detail.no'),
            __('yudisium.participants.form.fields.diploma_collected_at') => AcademicPeriod::formatLocalizedDate($app->diploma_collected_at) ?? '-',
        ];
    }

    /**
     * Record a clean human-readable audit diff entry in yudisium_application_histories.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function recordHistory(
        YudisiumApplication $app,
        string $actionLabel,
        ?array $oldValues,
        ?array $newValues,
        ?int $userId = null,
        ?string $userName = null,
    ): YudisiumApplicationHistory {
        $resolvedOld = $oldValues;
        $resolvedNew = $newValues;

        if (is_array($oldValues) && is_array($newValues)) {
            $diffOld = [];
            $diffNew = [];
            $allKeys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));

            foreach ($allKeys as $key) {
                $before = $oldValues[$key] ?? '-';
                $after = $newValues[$key] ?? '-';
                if ((string) $before !== (string) $after) {
                    $diffOld[$key] = $before;
                    $diffNew[$key] = $after;
                }
            }

            if ($diffOld !== [] || $diffNew !== []) {
                $resolvedOld = $diffOld;
                $resolvedNew = $diffNew;
            }
        }

        $authUser = Auth::user();
        $resolvedUserId = $userId ?? ($authUser instanceof User ? (int) $authUser->getKey() : null);
        $resolvedUserName = $userName
            ?? ($authUser instanceof User ? (string) $authUser->name : 'System');

        return YudisiumApplicationHistory::query()->create([
            'yudisium_application_id' => (int) $app->getKey(),
            'action_label' => $actionLabel,
            'user_id' => $resolvedUserId,
            'user_name' => $resolvedUserName,
            'old_values' => $resolvedOld,
            'new_values' => $resolvedNew,
            'occurred_at' => now(),
        ]);
    }

    /**
     * Format JSON history payload into readable multi-line "Field: Value" text for Data Awal / Data Baru columns.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public function formatHistoryPayload(?array $payload): string
    {
        if (! is_array($payload) || $payload === []) {
            return '-';
        }

        $lines = [];
        foreach ($payload as $key => $value) {
            $formattedValue = match (true) {
                is_bool($value) => $value ? __('yudisium.detail.yes') : __('yudisium.detail.no'),
                $value === null || $value === '' => '-',
                is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE) ?: '-',
                default => (string) $value,
            };

            $lines[] = sprintf('%s: %s', (string) $key, $formattedValue);
        }

        return implode("\n", $lines);
    }

    /**
     * Finalize a YudisiumPisnImportLog row cleanly with duration and counts.
     *
     * @param  list<string>  $errorDetails
     */
    public function finalizePisnImportLog(
        ?YudisiumPisnImportLog $log,
        CarbonInterface $startedAt,
        int $totalRows,
        int $successCount,
        int $failedCount,
        string $status,
        ?string $notes = null,
        array $errorDetails = [],
    ): void {
        if (! $log instanceof YudisiumPisnImportLog) {
            return;
        }

        $finishedAt = now();
        $durationSeconds = max(0, (int) $startedAt->diffInSeconds($finishedAt));

        $log->update([
            'finished_at' => $finishedAt,
            'duration_seconds' => $durationSeconds,
            'total_rows' => $totalRows,
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'status' => $status,
            'notes' => $notes,
            'error_details' => $errorDetails !== [] ? $errorDetails : null,
        ]);
    }

    /**
     * Build logic-free view-model rows for the "Daftar Proses Impor PISN" modal table.
     *
     * @return list<array<string, mixed>>
     */
    public function buildPisnImportLogsViewData(int $limit = 30): array
    {
        if (! Schema::hasTable('yudisium_pisn_import_logs')) {
            return [];
        }

        $logs = YudisiumPisnImportLog::query()
            ->with(['yudisiumPeriod', 'createdByUser'])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $rows = [];
        foreach ($logs as $log) {
            $status = (string) ($log->status ?: YudisiumPisnImportLog::STATUS_COMPLETED);
            $statusColor = match ($status) {
                YudisiumPisnImportLog::STATUS_RUNNING => 'info',
                YudisiumPisnImportLog::STATUS_FAILED => 'danger',
                default => 'success',
            };
            $statusLabel = match ($status) {
                YudisiumPisnImportLog::STATUS_RUNNING => __('yudisium.participants.pisn_status.statuses.running'),
                YudisiumPisnImportLog::STATUS_FAILED => __('yudisium.participants.pisn_status.statuses.failed'),
                default => __('yudisium.participants.pisn_status.statuses.completed'),
            };

            $duration = (int) $log->duration_seconds;
            $durationLabel = $duration >= 60
                ? sprintf('%d m %d dtk', intdiv($duration, 60), $duration % 60)
                : sprintf('%d dtk', $duration);

            $errors = is_array($log->error_details) ? $log->error_details : [];

            $rows[] = [
                'id' => (int) $log->getKey(),
                'started_at_label' => $this->yudisiumService->formatDateTime($log->started_at),
                'total_rows' => (int) $log->total_rows,
                'success_count' => (int) $log->success_count,
                'failed_count' => (int) $log->failed_count,
                'notes' => filled($log->notes) ? (string) $log->notes : '-',
                'duration_label' => $durationLabel,
                'status' => $status,
                'status_label' => $statusLabel,
                'status_color' => $statusColor,
                'has_errors' => $errors !== [],
                'errors_summary' => $errors !== [] ? implode(' | ', array_slice($errors, 0, 3)) : null,
            ];
        }

        return $rows;
    }

    /**
     * Build logic-free 2-column detail view-model for ViewYudisiumParticipant (Data Yudisium).
     *
     * @return array{
     *     left: list<array{label: string, value: string, badge: ?string, boolean: ?bool}>,
     *     right: list<array{label: string, value: string, badge: ?string, boolean: ?bool}>
     * }
     */
    public function buildParticipantDetailViewData(YudisiumApplication $app): array
    {
        $app->loadMissing([
            'student.studyProgram',
            'student.entryPeriod',
            'student.semesterStatuses.academicPeriod',
            'yudisiumPeriod.academicPeriod',
        ]);

        $student = $app->student;
        $statusDisplay = $this->resolveStudentStatusDisplay($student);
        $metrics = $student instanceof Student
            ? $this->resolveStudentMetrics($student)
            : ['semester' => '-', 'credits' => '-', 'ipk_formatted' => '-'];

        $studentLabel = $student instanceof Student
            ? sprintf('%s - %s', (string) $student->nim, (string) $student->full_name)
            : '-';

        return [
            'left' => [
                [
                    'label' => __('yudisium.participants.form.fields.student_id'),
                    'value' => $studentLabel,
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.columns.student_status'),
                    'value' => $statusDisplay['label'],
                    'badge' => $statusDisplay['color'],
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.yudisium_period_id'),
                    'value' => $this->formatYudisiumPeriodColumnLabel($app->yudisiumPeriod),
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.graduation_date'),
                    'value' => AcademicPeriod::formatLocalizedDate($app->graduation_date, true) ?? '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.sk_date'),
                    'value' => AcademicPeriod::formatLocalizedDate($app->sk_date, true) ?? '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.sk_number'),
                    'value' => filled($app->sk_number) ? (string) $app->sk_number : '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.diploma_date'),
                    'value' => AcademicPeriod::formatLocalizedDate($app->diploma_date, true) ?? '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.diploma_number'),
                    'value' => filled($app->diploma_number) ? (string) $app->diploma_number : '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.transcript_date'),
                    'value' => AcademicPeriod::formatLocalizedDate($app->transcript_date, true) ?? '-',
                    'badge' => null,
                    'boolean' => null,
                ],
            ],
            'right' => [
                [
                    'label' => __('yudisium.participants.form.fields.transcript_number'),
                    'value' => filled($app->transcript_number) ? (string) $app->transcript_number : '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.skpi_number'),
                    'value' => filled($app->skpi_number) ? (string) $app->skpi_number : '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.skpi_date'),
                    'value' => AcademicPeriod::formatLocalizedDate($app->skpi_date, true) ?? '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.pisn_number'),
                    'value' => filled($app->pisn_number) ? (string) $app->pisn_number : '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.is_diploma_collected'),
                    'value' => $app->is_diploma_collected ? __('yudisium.detail.yes') : __('yudisium.detail.no'),
                    'badge' => null,
                    'boolean' => (bool) $app->is_diploma_collected,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.diploma_collected_at'),
                    'value' => AcademicPeriod::formatLocalizedDate($app->diploma_collected_at, true) ?? '-',
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.semester'),
                    'value' => (string) $metrics['semester'],
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.passed_credits'),
                    'value' => (string) $metrics['credits'],
                    'badge' => null,
                    'boolean' => null,
                ],
                [
                    'label' => __('yudisium.participants.form.fields.passed_ipk'),
                    'value' => (string) $metrics['ipk_formatted'],
                    'badge' => null,
                    'boolean' => null,
                ],
            ],
        ];
    }

    /**
     * Build logic-free 2-column student summary strip for ViewYudisiumParticipantHistory.
     *
     * @return array{
     *     left: list<array{label: string, value: string, badge: ?string}>,
     *     right: list<array{label: string, value: string, badge: ?string}>
     * }
     */
    public function buildParticipantHistoryStudentStrip(YudisiumApplication $app): array
    {
        $app->loadMissing([
            'student.studyProgram',
            'student.entryPeriod',
            'student.semesterStatuses.academicPeriod',
        ]);

        $student = $app->student;
        $statusDisplay = $this->resolveStudentStatusDisplay($student);
        $metrics = $student instanceof Student
            ? $this->resolveStudentMetrics($student)
            : ['semester' => '-', 'credits' => '-', 'ipk_formatted' => '-'];

        return [
            'left' => [
                [
                    'label' => __('yudisium.participants.history.strip.nim'),
                    'value' => (string) ($student?->nim ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.participants.history.strip.student_name'),
                    'value' => (string) ($student?->full_name ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.participants.history.strip.study_program'),
                    'value' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.participants.history.strip.credits_and_ipk'),
                    'value' => sprintf('%s / %s', (string) $metrics['credits'], (string) $metrics['ipk_formatted']),
                    'badge' => null,
                ],
            ],
            'right' => [
                [
                    'label' => __('yudisium.participants.history.strip.curriculum_year'),
                    'value' => filled($student?->curriculum_year) ? (string) $student->curriculum_year : '-',
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.participants.history.strip.semester'),
                    'value' => (string) $metrics['semester'],
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.participants.history.strip.student_status'),
                    'value' => $statusDisplay['label'],
                    'badge' => $statusDisplay['color'],
                ],
                [
                    'label' => __('yudisium.participants.history.strip.entry_period'),
                    'value' => $student instanceof Student
                        ? $this->yudisiumService->formatStudentCohortLabel($student)
                        : '-',
                    'badge' => null,
                ],
            ],
        ];
    }
}
