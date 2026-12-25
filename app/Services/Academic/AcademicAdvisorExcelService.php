<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * 3-sheet Excel template exporter and .xlsx/.xls importer for
 * SIM Akademik Perkuliahan > Administrasi > Pembimbing Akademik (list-mhspa).
 */
class AcademicAdvisorExcelService
{
    public const SHEET_INPUT = 'Format Isian';

    public const SHEET_PERIODS = 'Daftar Periode Akademik';

    public const SHEET_LECTURERS = 'Daftar Dosen';

    /**
     * @var list<string>
     */
    public const INPUT_HEADERS = [
        'NIM Mahasiswa',
        'ID Periode Akademik',
        'NIP Dosen',
        'No. SK',
        'Tanggal SK (YYYY-MM-DD)',
    ];

    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
    ) {}

    /**
     * Stream template_import_pembimbing_akademik.xlsx with exact 3 sheets:
     * 1. Format Isian
     * 2. Daftar Periode Akademik
     * 3. Daftar Dosen
     */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Format Isian
        $inputSheet = $spreadsheet->getActiveSheet();
        $inputSheet->setTitle(self::SHEET_INPUT);
        $this->populateSheetHeaders($inputSheet, self::INPUT_HEADERS, [22, 24, 24, 26, 26]);
        $inputSheet->getStyle('A2:C500')->getNumberFormat()->setFormatCode('@');

        // Sheet 2: Daftar Periode Akademik
        $periodSheet = $spreadsheet->createSheet();
        $periodSheet->setTitle(self::SHEET_PERIODS);
        $this->populateSheetHeaders($periodSheet, ['ID Periode Akademik', 'Nama Periode Akademik'], [24, 38]);

        $periods = AcademicPeriod::query()
            ->orderByDesc('code')
            ->get(['code', 'name']);

        $rowNum = 2;
        foreach ($periods as $period) {
            $periodSheet->setCellValueExplicit([1, $rowNum], (string) $period->code, DataType::TYPE_STRING);
            $periodSheet->setCellValueExplicit([2, $rowNum], (string) $period->name, DataType::TYPE_STRING);
            $this->applyRowBorders($periodSheet, $rowNum, 2);
            $rowNum++;
        }

        // Sheet 3: Daftar Dosen
        $lecturerSheet = $spreadsheet->createSheet();
        $lecturerSheet->setTitle(self::SHEET_LECTURERS);
        $this->populateSheetHeaders($lecturerSheet, ['NIP', 'Nama Dosen'], [26, 44]);

        $lecturers = Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();

        $rowNum = 2;
        foreach ($lecturers as $lecturer) {
            $identifier = (string) ($lecturer->nip ?: $lecturer->nidn ?: '');
            $lecturerSheet->setCellValueExplicit([1, $rowNum], $identifier, DataType::TYPE_STRING);
            $lecturerSheet->setCellValueExplicit([2, $rowNum], (string) $lecturer->full_name_with_titles, DataType::TYPE_STRING);
            $this->applyRowBorders($lecturerSheet, $rowNum, 2);
            $rowNum++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'template_import_pembimbing_akademik.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Parse an uploaded .xlsx / .xls file and upsert StudentSemesterStatus advisor assignments
     * while syncing students.academic_advisor_id & students.advisor_lecturer_id.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importAdvisors(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [__('academic.administrasi.academic_advisor.import.file_missing')],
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
                    'errors' => [__('academic.administrasi.academic_advisor.import.empty_file')],
                ];
            }

            // Build lookup maps for fast O(1) matching
            $studentsByNim = Student::query()
                ->withoutUnitScope()
                ->get()
                ->keyBy(static fn (Student $student): string => trim((string) $student->nim));

            $periodsByCode = AcademicPeriod::query()
                ->get()
                ->keyBy(static fn (AcademicPeriod $period): string => trim((string) $period->code));

            $employees = Employee::query()->withoutUnitScope()->get();
            $employeesByNip = [];
            $employeesByNidn = [];

            foreach ($employees as $employee) {
                if (filled($employee->nip)) {
                    $employeesByNip[trim((string) $employee->nip)] = $employee;
                }
                if (filled($employee->nidn)) {
                    $employeesByNidn[trim((string) $employee->nidn)] = $employee;
                }
            }

            $imported = 0;
            $skipped = 0;
            $errors = [];

            DB::transaction(function () use (
                $sheet,
                $highestRow,
                $studentsByNim,
                $periodsByCode,
                $employeesByNip,
                $employeesByNidn,
                &$imported,
                &$skipped,
                &$errors,
            ): void {
                $hasStudentAdvisorCol = Schema::hasColumn('academic_students', 'academic_advisor_id');

                for ($rowIndex = 2; $rowIndex <= $highestRow; $rowIndex++) {
                    $nim = $this->readCellString($sheet->getCell("A{$rowIndex}")->getValue());
                    $periodCode = $this->readCellString($sheet->getCell("B{$rowIndex}")->getValue());
                    $nip = $this->readCellString($sheet->getCell("C{$rowIndex}")->getValue());
                    $skNumber = $this->readCellString($sheet->getCell("D{$rowIndex}")->getValue());
                    $skDateRaw = $sheet->getCell("E{$rowIndex}")->getValue();

                    // Skip completely blank rows
                    if ($nim === '' && $periodCode === '' && $nip === '' && $skNumber === '' && ($skDateRaw === null || trim((string) $skDateRaw) === '')) {
                        continue;
                    }

                    if ($nim === '' || $periodCode === '' || $nip === '') {
                        $skipped++;
                        $errors[] = __('academic.administrasi.academic_advisor.import.row_missing_required', ['row' => $rowIndex]);
                        continue;
                    }

                    /** @var Student|null $student */
                    $student = $studentsByNim->get($nim);
                    if (! $student instanceof Student) {
                        $skipped++;
                        $errors[] = __('academic.administrasi.academic_advisor.import.row_student_not_found', ['row' => $rowIndex, 'nim' => $nim]);
                        continue;
                    }

                    /** @var AcademicPeriod|null $period */
                    $period = $periodsByCode->get($periodCode);
                    if (! $period instanceof AcademicPeriod) {
                        $skipped++;
                        $errors[] = __('academic.administrasi.academic_advisor.import.row_period_not_found', ['row' => $rowIndex, 'period' => $periodCode]);
                        continue;
                    }

                    /** @var Employee|null $employee */
                    $employee = $employeesByNip[$nip] ?? $employeesByNidn[$nip] ?? null;
                    if (! $employee instanceof Employee) {
                        $skipped++;
                        $errors[] = __('academic.administrasi.academic_advisor.import.row_lecturer_not_found', ['row' => $rowIndex, 'nip' => $nip]);
                        continue;
                    }

                    $parsedDate = $this->parseExcelDateValue($skDateRaw);
                    if ($skDateRaw !== null && trim((string) $skDateRaw) !== '' && $parsedDate === null) {
                        $skipped++;
                        $errors[] = __('academic.administrasi.academic_advisor.import.row_invalid_date', ['row' => $rowIndex]);
                        continue;
                    }

                    $existing = StudentSemesterStatus::query()
                        ->where('student_id', $student->getKey())
                        ->where('ref_academic_period_id', $period->getKey())
                        ->first();

                    if ($existing instanceof StudentSemesterStatus) {
                        $existing->advisor_employee_id = (int) $employee->getKey();
                        $existing->academic_advisor_id = $employee->user_id;
                        $existing->advisor_sk_number = $skNumber !== '' ? $skNumber : $existing->advisor_sk_number;
                        $existing->advisor_sk_date = $parsedDate ?? $existing->advisor_sk_date;
                        $existing->save();
                    } else {
                        StudentSemesterStatus::query()->create([
                            'student_id' => $student->getKey(),
                            'ref_academic_period_id' => $period->getKey(),
                            'semester_number' => $this->semesterStatusService->computeSemesterNumber($student, $period),
                            'status' => StudentSemesterStatus::STATUS_INACTIVE,
                            'status_code' => StudentSemesterStatus::statusSlugToCode(StudentSemesterStatus::STATUS_INACTIVE),
                            'krs_status' => StudentSemesterStatus::KRS_NOT_SUBMITTED,
                            'is_krs_submitted' => false,
                            'is_krs_approved' => false,
                            'advisor_employee_id' => (int) $employee->getKey(),
                            'academic_advisor_id' => $employee->user_id,
                            'advisor_sk_number' => $skNumber !== '' ? $skNumber : null,
                            'advisor_sk_date' => $parsedDate,
                        ]);
                    }

                    $studentUpdate = ['advisor_lecturer_id' => (int) $employee->getKey()];
                    if ($hasStudentAdvisorCol) {
                        $studentUpdate['academic_advisor_id'] = (int) $employee->getKey();
                    }

                    Student::query()
                        ->withoutUnitScope()
                        ->whereKey($student->getKey())
                        ->update($studentUpdate);

                    $imported++;
                }
            });

            return [
                'imported' => $imported,
                'skipped' => $skipped,
                'errors' => $errors,
            ];
        } catch (Throwable $exception) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [$exception->getMessage()],
            ];
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }

    /**
     * Parse both string dates (YYYY-MM-DD, d-m-Y, d/m/Y) and Excel serial numbers cleanly.
     */
    public function parseExcelDateValue(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 100000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $text = trim((string) $raw);

        if ($text === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $text);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (Throwable) {
                // Continue trying supported formats
            }
        }

        try {
            return Carbon::parse($text)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Normalize an Excel cell value to a trimmed string while preserving numeric IDs cleanly.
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
     * Render styled bold header row on a worksheet.
     *
     * @param  list<string>  $headers
     * @param  list<int>  $widths
     */
    public function populateSheetHeaders(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $headers, array $widths): void
    {
        foreach ($headers as $index => $header) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($col.'1', $header);
            $sheet->getColumnDimension($col)->setWidth($widths[$index] ?? 22);

            $style = $sheet->getStyle($col.'1');
            $style->getFont()->setBold(true)->getColor()->setRGB('18181B');
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F2F8');
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('18181B');
        }
    }

    /**
     * Apply crisp thin borders across a worksheet data row.
     */
    public function applyRowBorders(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $rowNum, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setRGB('18181B');
    }
}
