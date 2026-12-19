<?php

namespace App\Services\Academic;

use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramGraduateProfile;
use DateTimeInterface;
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
 * Streams color-coded Graduate Profile (PL) Excel templates & exports and imports uploaded
 * .xlsx workbooks for a StudyProgramCurriculum using the installed OpenSpout XLSX engine.
 */
class GraduateProfileExcelService
{
    public const MIME_TYPE_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public const SHEET_NAME = 'Format Isian';

    /**
     * Exact 5-column header labels for the PL Excel workbook (A-E).
     *
     * @var list<string>
     */
    private const HEADERS = [
        'Kode PL',
        'Profil Lulusan',
        'Deskripsi PL',
        'Deskripsi PL (Inggris)',
        'Profesi Lulusan',
    ];

    /**
     * Normalized required header keys that must exist on the import worksheet.
     *
     * @var list<string>
     */
    private const REQUIRED_HEADER_KEYS = [
        'kode pl',
        'profil lulusan',
        'deskripsi pl',
        'profesi lulusan',
    ];

    /**
     * Stream an empty template workbook ("template_pl_{year}.xlsx") with header row only.
     */
    public function downloadTemplate(StudyProgramCurriculum $curriculum): BinaryFileResponse
    {
        $year = $this->sanitizeFilenameSegment((string) $curriculum->curriculum_year, 'year');
        $filename = sprintf('template_pl_%s.xlsx', $year);

        return $this->streamWorkbook($filename, []);
    }

    /**
     * Stream an export workbook ("data_pl_{prodi_code}_{year}.xlsx") pre-populated with
     * existing graduate profiles for the given curriculum.
     */
    public function downloadExistingData(StudyProgramCurriculum $curriculum): BinaryFileResponse
    {
        $curriculum->loadMissing(['studyProgram', 'graduateProfiles']);

        $prodiCode = $this->sanitizeFilenameSegment((string) ($curriculum->studyProgram?->code ?? 'prodi'), 'prodi');
        $year = $this->sanitizeFilenameSegment((string) $curriculum->curriculum_year, 'year');
        $filename = sprintf('data_pl_%s_%s.xlsx', $prodiCode, $year);

        return $this->streamWorkbook($filename, $curriculum->graduateProfiles);
    }

    /**
     * Write the 5-column color-coded "Format Isian" workbook to disk.
     *
     * @param  iterable<int, StudyProgramGraduateProfile>  $profiles
     */
    public function writeWorkbook(string $path, iterable $profiles = []): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        try {
            $sheet = $writer->getCurrentSheet()->setName(self::SHEET_NAME);
            $sheet->setColumnWidth(18, 1);
            $sheet->setColumnWidth(32, 2);
            $sheet->setColumnWidth(48, 3, 4);
            $sheet->setColumnWidth(38, 5);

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
                0 => $requiredStyle, // A1: Kode PL
                1 => $requiredStyle, // B1: Profil Lulusan
                2 => $requiredStyle, // C1: Deskripsi PL
                3 => $optionalStyle, // D1: Deskripsi PL (Inggris)
                4 => $requiredStyle, // E1: Profesi Lulusan
            ];

            $headerCells = [];

            foreach (self::HEADERS as $index => $label) {
                $headerCells[] = new StringCell($label, $headerStyles[$index]);
            }

            $writer->addRow((new Row($headerCells))->setHeight(28));

            $bodyStyle = (new Style)
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@');

            foreach ($profiles as $profile) {
                $writer->addRow(new Row([
                    new StringCell((string) $profile->code, $bodyStyle),
                    new StringCell((string) $profile->name, $bodyStyle),
                    new StringCell((string) $profile->description_id, $bodyStyle),
                    new StringCell((string) ($profile->description_en ?? ''), $bodyStyle),
                    new StringCell((string) $profile->profession, $bodyStyle),
                ]));
            }
        } finally {
            $writer->close();
        }
    }

    /**
     * Parse and import Graduate Profile (PL) rows from an uploaded .xlsx file inside a transaction.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importForCurriculum(StudyProgramCurriculum $curriculum, string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.unreadable_file'));
        }

        if ($this->isLegacyBinaryXls($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.legacy_xls_unsupported'));
        }

        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        $reader = new Reader($options);

        try {
            $reader->open($absolutePath);
        } catch (Throwable) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.invalid_workbook'));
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

            $resolvedSheet = $targetSheet instanceof Sheet ? $targetSheet : $fallbackSheet;

            if (! $resolvedSheet instanceof Sheet) {
                throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.missing_sheet'));
            }

            return DB::transaction(fn (): array => $this->importSheet($curriculum, $resolvedSheet));
        } finally {
            $reader->close();
        }
    }

    /**
     * Stream a generated workbook to the browser and remove the temporary file afterwards.
     *
     * @param  iterable<int, StudyProgramGraduateProfile>  $profiles
     */
    private function streamWorkbook(string $filename, iterable $profiles): BinaryFileResponse
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'pl_workbook_');

        if ($tempBase === false) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.temp_file_error'));
        }

        $xlsxPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $this->writeWorkbook($xlsxPath, $profiles);

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => self::MIME_TYPE_XLSX,
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Validate headers and upsert every non-blank Graduate Profile row for the given curriculum.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    private function importSheet(StudyProgramCurriculum $curriculum, Sheet $sheet): array
    {
        $headerMap = null;
        $imported = 0;
        $skipped = 0;
        $errors = [];

        $nextSortOrder = (int) (StudyProgramGraduateProfile::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->max('sort_order') ?? 0) + 1;

        foreach ($sheet->getRowIterator() as $rowNumber => $row) {
            $rawValues = $row->toArray();

            if ($rowNumber === 1) {
                $headerMap = $this->resolveHeaderMap($rawValues);

                continue;
            }

            if ($headerMap === null) {
                throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.missing_headers'));
            }

            if ($this->isBlankRow($rawValues)) {
                continue;
            }

            $error = $this->processRow($curriculum, $rawValues, $headerMap, $nextSortOrder);

            if ($error !== null) {
                $skipped++;
                $errors[] = __('academic.curriculum_management.outcome_management.pl.import.row_error', [
                    'row' => $rowNumber,
                    'error' => $error,
                ]);

                continue;
            }

            $imported++;
        }

        if ($headerMap === null) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.missing_headers'));
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Validate and upsert a single Graduate Profile row.
     *
     * @param  array<int, mixed>  $rawValues
     * @param  array<string, int>  $headerMap
     */
    private function processRow(
        StudyProgramCurriculum $curriculum,
        array $rawValues,
        array $headerMap,
        int &$nextSortOrder,
    ): ?string {
        $code = $this->getStringValue($rawValues, $headerMap, 'kode pl');
        $name = $this->getStringValue($rawValues, $headerMap, 'profil lulusan');
        $descriptionId = $this->getStringValue($rawValues, $headerMap, 'deskripsi pl');
        $descriptionEn = $this->getNullableStringValue($rawValues, $headerMap, 'deskripsi pl (inggris)');
        $profession = $this->getStringValue($rawValues, $headerMap, 'profesi lulusan');

        if ($code === '') {
            return __('academic.curriculum_management.outcome_management.pl.import.errors.code_required');
        }

        if (mb_strlen($code) > 30) {
            return __('academic.curriculum_management.outcome_management.pl.import.errors.code_too_long');
        }

        if ($name === '') {
            return __('academic.curriculum_management.outcome_management.pl.import.errors.name_required');
        }

        if (mb_strlen($name) > 180) {
            return __('academic.curriculum_management.outcome_management.pl.import.errors.name_too_long');
        }

        if ($descriptionId === '') {
            return __('academic.curriculum_management.outcome_management.pl.import.errors.description_id_required');
        }

        if ($profession === '') {
            return __('academic.curriculum_management.outcome_management.pl.import.errors.profession_required');
        }

        $existing = StudyProgramGraduateProfile::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('code', $code)
            ->first();

        $sortOrder = $existing instanceof StudyProgramGraduateProfile
            ? (int) $existing->sort_order
            : $nextSortOrder++;

        StudyProgramGraduateProfile::query()->updateOrCreate(
            [
                'study_program_curriculum_id' => $curriculum->getKey(),
                'code' => $code,
            ],
            [
                'name' => $name,
                'description_id' => $descriptionId,
                'description_en' => $descriptionEn,
                'profession' => $profession,
                'sort_order' => $sortOrder,
            ],
        );

        return null;
    }

    /**
     * Map normalized header labels to zero-based column indexes and verify required columns exist.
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
                throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.pl.import.missing_headers'));
            }
        }

        return $map;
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
     * Detect legacy OLE2 binary .xls files by their 8-byte signature.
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
     * Fetch a trimmed string cell value by normalized header key.
     *
     * @param  array<int, mixed>  $rawValues
     * @param  array<string, int>  $headerMap
     */
    private function getStringValue(array $rawValues, array $headerMap, string $headerKey): string
    {
        if (! array_key_exists($headerKey, $headerMap)) {
            return '';
        }

        return trim($this->stringifyCell($rawValues[$headerMap[$headerKey]] ?? null));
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

    /**
     * Sanitize a dynamic filename segment to safe ASCII characters.
     */
    private function sanitizeFilenameSegment(string $value, string $fallback): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_-]+/', '_', trim($value));
        $trimmed = trim((string) $sanitized, '_');

        return $trimmed !== '' ? $trimmed : $fallback;
    }
}
