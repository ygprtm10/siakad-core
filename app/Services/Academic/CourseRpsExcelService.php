<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CourseRps;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use UnexpectedValueException;

/**
 * Generates the exact 11-column "Template RPS.xlsx" workbook ("Format Isian") and parses
 * uploaded RPS workbooks using the installed OpenSpout XLSX engine.
 */
class CourseRpsExcelService
{
    public const MIME_TYPE_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public const MIME_TYPE_XLS = 'application/vnd.ms-excel';

    public const SHEET_NAME = 'Format Isian';

    public const TEMPLATE_FILENAME = 'Template RPS.xlsx';

    /**
     * Exact 11-column header labels matching SEVIMA Template RPS.xlsx (A-K).
     *
     * @var list<string>
     */
    private const HEADERS = [
        'Kurikulum',
        'Kode MK',
        'Tanggal Penyusunan',
        'Deskripsi Mata Kuliah (IND)',
        'Deskripsi Mata Kuliah (ENG)',
        'Tujuan Mata Kuliah',
        'Materi Pembelajaran',
        'Pustaka Utama',
        'Pustaka Pendukung',
        'Media Perangkat Lunak',
        'Media Perangkat Keras',
    ];

    /**
     * Required normalized header keys that must exist on the import sheet.
     *
     * @var list<string>
     */
    private const REQUIRED_HEADER_KEYS = [
        'kurikulum',
        'kode mk',
        'tanggal penyusunan',
        'deskripsi mata kuliah (ind)',
        'tujuan mata kuliah',
    ];

    /**
     * Stream "Template RPS.xlsx" as a clean downloadable file response.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'rps_template_');

        if ($tempBase === false) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.temp_file_error'));
        }

        $xlsxPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $this->writeTemplate($xlsxPath);

        return response()
            ->download($xlsxPath, self::TEMPLATE_FILENAME, [
                'Content-Type' => self::MIME_TYPE_XLSX,
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Write the exact 11-column color-coded "Template RPS.xlsx" workbook to the given path.
     */
    public function writeTemplate(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        try {
            $sheet = $writer->getCurrentSheet()->setName(self::SHEET_NAME);

            $sheet->setColumnWidth(16, 1);
            $sheet->setColumnWidth(18, 2);
            $sheet->setColumnWidth(22, 3);
            $sheet->setColumnWidth(42, 4, 5, 6, 7);
            $sheet->setColumnWidth(36, 8, 9);
            $sheet->setColumnWidth(30, 10, 11);

            $keyStyle = (new Style)
                ->setFontBold()
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@')
                ->setBackgroundColor('00B0F0');

            $requiredStyle = (new Style)
                ->setFontBold()
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@')
                ->setBackgroundColor('92D050');

            $optionalStyle = (new Style)
                ->setFontBold()
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@')
                ->setBackgroundColor('FEBF00');

            $headerStyles = [
                0 => $keyStyle,      // A1: Kurikulum
                1 => $keyStyle,      // B1: Kode MK
                2 => $requiredStyle, // C1: Tanggal Penyusunan
                3 => $requiredStyle, // D1: Deskripsi Mata Kuliah (IND)
                4 => $optionalStyle, // E1: Deskripsi Mata Kuliah (ENG)
                5 => $requiredStyle, // F1: Tujuan Mata Kuliah
                6 => $optionalStyle, // G1: Materi Pembelajaran
                7 => $optionalStyle, // H1: Pustaka Utama
                8 => $optionalStyle, // I1: Pustaka Pendukung
                9 => $optionalStyle, // J1: Media Perangkat Lunak
                10 => $optionalStyle, // K1: Media Perangkat Keras
            ];

            $headerCells = [];

            foreach (self::HEADERS as $index => $label) {
                $headerCells[] = new StringCell($label, $headerStyles[$index]);
            }

            $writer->addRow((new Row($headerCells))->setHeight(32));

            $bodyStyle = (new Style)
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@');

            $sampleValues = [
                '2017',
                'PBIO105',
                '2026-12-18',
                'Mata kuliah ini membahas konsep dasar fisika meliputi mekanika, fluida, termodinamika, gelombang, optika, serta listrik dan magnet sebagai landasan analisis fenomena alam dan penerapan sains.',
                '',
                'Mahasiswa mampu memahami hukum-hukum dasar fisika dan menerapkannya untuk memecahkan permasalahan kuantitatif di bidang sains dan biologi.',
                'Besaran dan Satuan; Kinematika dan Dinamika Newton; Usaha dan Energi; Fluida; Suhu dan Termodinamika; Gelombang dan Optika; Listrik dan Magnet.',
                'Halliday, D., Resnick, R., & Walker, J. (2018). Fundamentals of Physics (11th ed.). Wiley.',
                'Giancoli, D. C. (2014). Physics: Principles with Applications (7th ed.). Pearson.',
                'LMS, Microsoft PowerPoint, PhET Interactive Simulations',
                'Laptop, LCD Proyektor, Papan Tulis, Peralatan Laboratorium Fisika Dasar',
            ];

            $sampleCells = array_map(
                static fn (string $value): StringCell => new StringCell($value, $bodyStyle),
                $sampleValues,
            );

            $writer->addRow(new Row($sampleCells));
        } finally {
            $writer->close();
        }
    }

    /**
     * Parse and import RPS rows from an uploaded Excel workbook inside a database transaction.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importFromFile(string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.unreadable_file'));
        }

        if ($this->isLegacyBinaryXls($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.legacy_xls_unsupported'));
        }

        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        $reader = new Reader($options);

        try {
            $reader->open($absolutePath);
        } catch (Throwable) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.invalid_workbook'));
        }

        try {
            $targetSheet = null;
            $fallbackSheet = null;

            foreach ($reader->getSheetIterator() as $sheet) {
                if ($fallbackSheet === null) {
                    $fallbackSheet = $sheet;
                }

                if (mb_strtolower(trim($sheet->getName())) === mb_strtolower(self::SHEET_NAME)) {
                    $targetSheet = $sheet;
                    break;
                }
            }

            if ($targetSheet instanceof Sheet) {
                return DB::transaction(fn (): array => $this->importSheet($targetSheet));
            }

            if ($fallbackSheet instanceof Sheet) {
                return DB::transaction(fn (): array => $this->importSheet($fallbackSheet));
            }

            throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.missing_sheet'));
        } finally {
            $reader->close();
        }
    }

    /**
     * Validate headers and process every non-blank data row from the resolved worksheet.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    private function importSheet(Sheet $sheet): array
    {
        $headerMap = null;
        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($sheet->getRowIterator() as $rowNumber => $row) {
            $rawValues = $row->toArray();

            if ($rowNumber === 1) {
                $headerMap = $this->resolveHeaderMap($rawValues);

                continue;
            }

            if ($headerMap === null) {
                throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.missing_headers'));
            }

            if ($this->isBlankRow($rawValues)) {
                continue;
            }

            $error = $this->processRow($rawValues, $headerMap);

            if ($error !== null) {
                $skipped++;
                $errors[] = __('academic.curriculum_management.courses.import.row_error', [
                    'row' => $rowNumber,
                    'error' => $error,
                ]);

                continue;
            }

            $imported++;
        }

        if ($headerMap === null) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.missing_headers'));
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Map normalized header labels to zero-based column indexes and verify required headers exist.
     *
     * @param  array<int, mixed>  $rawHeaderRow
     * @return array<string, int>
     */
    private function resolveHeaderMap(array $rawHeaderRow): array
    {
        $map = [];

        foreach ($rawHeaderRow as $index => $value) {
            $normalized = $this->normalizeHeader($this->stringifyCell($value));

            if ($normalized !== '' && ! array_key_exists($normalized, $map)) {
                $map[$normalized] = (int) $index;
            }
        }

        foreach (self::REQUIRED_HEADER_KEYS as $requiredKey) {
            if (! array_key_exists($requiredKey, $map)) {
                throw new UnexpectedValueException(__('academic.curriculum_management.courses.import.missing_headers'));
            }
        }

        return $map;
    }

    /**
     * Validate and upsert a single RPS data row, returning a human-readable error string on failure.
     *
     * @param  array<int, mixed>  $rawValues
     * @param  array<string, int>  $headerMap
     */
    private function processRow(array $rawValues, array $headerMap): ?string
    {
        $curriculumYear = $this->getStringValue($rawValues, $headerMap, 'kurikulum');
        $courseCode = $this->getStringValue($rawValues, $headerMap, 'kode mk');
        $rawCompiledDate = $this->getRawValue($rawValues, $headerMap, 'tanggal penyusunan');
        $descriptionId = $this->getStringValue($rawValues, $headerMap, 'deskripsi mata kuliah (ind)');
        $descriptionEn = $this->getNullableStringValue($rawValues, $headerMap, 'deskripsi mata kuliah (eng)');
        $objectives = $this->getStringValue($rawValues, $headerMap, 'tujuan mata kuliah');
        $learningMaterials = $this->getNullableStringValue($rawValues, $headerMap, 'materi pembelajaran');
        $primaryReferences = $this->getNullableStringValue($rawValues, $headerMap, 'pustaka utama');
        $secondaryReferences = $this->getNullableStringValue($rawValues, $headerMap, 'pustaka pendukung');
        $softwareMedia = $this->getNullableStringValue($rawValues, $headerMap, 'media perangkat lunak');
        $hardwareMedia = $this->getNullableStringValue($rawValues, $headerMap, 'media perangkat keras');

        if ($curriculumYear === '' || $courseCode === '') {
            return __('academic.curriculum_management.courses.import.errors.course_key_required');
        }

        $compiledDate = $this->parseCompiledDate($rawCompiledDate);

        if ($compiledDate === null) {
            return __('academic.curriculum_management.courses.import.errors.invalid_date');
        }

        if ($descriptionId === '') {
            return __('academic.curriculum_management.courses.import.errors.description_id_required');
        }

        if ($objectives === '') {
            return __('academic.curriculum_management.courses.import.errors.objectives_required');
        }

        $course = Course::query()
            ->where('curriculum_year', $curriculumYear)
            ->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($courseCode)])
            ->first();

        if (! $course instanceof Course) {
            return __('academic.curriculum_management.courses.import.errors.course_not_found', [
                'year' => $curriculumYear,
                'code' => $courseCode,
            ]);
        }

        CourseRps::query()->updateOrCreate(
            ['course_id' => $course->getKey()],
            [
                'compiled_date' => $compiledDate,
                'description_id' => $descriptionId,
                'description_en' => $descriptionEn,
                'objectives' => $objectives,
                'learning_materials' => $learningMaterials,
                'primary_references' => $primaryReferences,
                'secondary_references' => $secondaryReferences,
                'software_media' => $softwareMedia,
                'hardware_media' => $hardwareMedia,
            ],
        );

        return null;
    }

    /**
     * Parse Tanggal Penyusunan from DateTimeInterface, Excel serial number, YYYY-MM-DD, or dd-mm-yyyy.
     */
    private function parseCompiledDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_int($value) || is_float($value)) {
            return $this->parseExcelSerialDate((float) $value);
        }

        $text = trim($this->stringifyCell($value));

        if ($text === '') {
            return null;
        }

        if (is_numeric($text) && ! str_contains($text, '-') && ! str_contains($text, '/')) {
            return $this->parseExcelSerialDate((float) $text);
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $text);

                if ($parsed instanceof Carbon && $parsed->format($format) === $text) {
                    return $parsed->format('Y-m-d');
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * Convert an Excel 1900-system serial date number into a YYYY-MM-DD string.
     */
    private function parseExcelSerialDate(float $serial): ?string
    {
        if ($serial < 1 || $serial > 2958465) {
            return null;
        }

        $days = (int) floor($serial);

        return Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')
            ->addDays($days)
            ->format('Y-m-d');
    }

    /**
     * Determine whether every cell in a row is blank.
     *
     * @param  array<int, mixed>  $rawValues
     */
    private function isBlankRow(array $rawValues): bool
    {
        foreach ($rawValues as $value) {
            if ($value instanceof DateTimeInterface) {
                return false;
            }

            if (trim($this->stringifyCell($value)) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Detect legacy OLE2 binary .xls files by their 8-byte file header signature.
     */
    private function isLegacyBinaryXls(string $absolutePath): bool
    {
        $handle = @fopen($absolutePath, 'rb');

        if ($handle === false) {
            return false;
        }

        $signature = fread($handle, 8);
        fclose($handle);

        return $signature === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
    }

    /**
     * Fetch a raw cell value by normalized header key.
     *
     * @param  array<int, mixed>  $rawValues
     * @param  array<string, int>  $headerMap
     */
    private function getRawValue(array $rawValues, array $headerMap, string $headerKey): mixed
    {
        if (! array_key_exists($headerKey, $headerMap)) {
            return null;
        }

        return $rawValues[$headerMap[$headerKey]] ?? null;
    }

    /**
     * Fetch a trimmed string cell value by normalized header key.
     *
     * @param  array<int, mixed>  $rawValues
     * @param  array<string, int>  $headerMap
     */
    private function getStringValue(array $rawValues, array $headerMap, string $headerKey): string
    {
        return trim($this->stringifyCell($this->getRawValue($rawValues, $headerMap, $headerKey)));
    }

    /**
     * Fetch a trimmed nullable string cell value by normalized header key.
     *
     * @param  array<int, mixed>  $rawValues
     * @param  array<string, int>  $headerMap
     */
    private function getNullableStringValue(array $rawValues, array $headerMap, string $headerKey): ?string
    {
        $value = $this->getStringValue($rawValues, $headerMap, $headerKey);

        return $value !== '' ? $value : null;
    }

    /**
     * Convert a scalar or DateTimeInterface cell value safely into a plain string.
     */
    private function stringifyCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }

    /**
     * Normalize worksheet header strings for resilient matching.
     */
    private function normalizeHeader(string $header): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($header));

        return mb_strtolower((string) $collapsed);
    }
}
