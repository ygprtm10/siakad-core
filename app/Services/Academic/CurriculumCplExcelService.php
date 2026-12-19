<?php

namespace App\Services\Academic;

use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCplIndicator;
use App\Models\Academic\StudyProgramCurriculum;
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
 * Generates the exact 2-sheet CPL Excel workbook ("Format Isian" & "Daftar Kategori")
 * for blank templates and existing CPL + IK exports, and parses uploaded .xlsx files
 * in a clean 2-pass DB transaction using the installed OpenSpout XLSX engine.
 */
class CurriculumCplExcelService
{
    public const MIME_TYPE_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public const SHEET_INPUT = 'Format Isian';

    public const SHEET_CATEGORIES = 'Daftar Kategori';

    /**
     * Exact 5-column header labels for the CPL input sheet (A-E).
     *
     * @var list<string>
     */
    private const HEADERS = [
        'Kode CPL',
        'Deskripsi CPL',
        'Deskripsi CPL (Inggris)',
        'Kategori',
        'Kode CPL Parent',
    ];

    /**
     * Normalized required header keys that must exist on the import worksheet.
     *
     * @var list<string>
     */
    private const REQUIRED_HEADER_KEYS = [
        'kode cpl',
        'deskripsi cpl',
    ];

    /**
     * Map normalized English category keys to Excel short codes.
     *
     * @var array<string, string>
     */
    private const KEY_TO_CODE = [
        OutcomeManagementService::CATEGORY_ATTITUDE => 'S',
        OutcomeManagementService::CATEGORY_KNOWLEDGE => 'P',
        OutcomeManagementService::CATEGORY_GENERAL_SKILL => 'KU',
        OutcomeManagementService::CATEGORY_SPECIFIC_SKILL => 'KK',
    ];

    /**
     * Map lowercase accepted category inputs (short codes, Indonesian labels, English labels, keys)
     * to canonical English category keys.
     *
     * @var array<string, string>
     */
    private const INPUT_TO_KEY = [
        's' => OutcomeManagementService::CATEGORY_ATTITUDE,
        'sikap' => OutcomeManagementService::CATEGORY_ATTITUDE,
        'attitude' => OutcomeManagementService::CATEGORY_ATTITUDE,
        'p' => OutcomeManagementService::CATEGORY_KNOWLEDGE,
        'pengetahuan' => OutcomeManagementService::CATEGORY_KNOWLEDGE,
        'knowledge' => OutcomeManagementService::CATEGORY_KNOWLEDGE,
        'ku' => OutcomeManagementService::CATEGORY_GENERAL_SKILL,
        'keterampilan umum' => OutcomeManagementService::CATEGORY_GENERAL_SKILL,
        'general skill' => OutcomeManagementService::CATEGORY_GENERAL_SKILL,
        'general skills' => OutcomeManagementService::CATEGORY_GENERAL_SKILL,
        'general_skill' => OutcomeManagementService::CATEGORY_GENERAL_SKILL,
        'kk' => OutcomeManagementService::CATEGORY_SPECIFIC_SKILL,
        'keterampilan khusus' => OutcomeManagementService::CATEGORY_SPECIFIC_SKILL,
        'specific skill' => OutcomeManagementService::CATEGORY_SPECIFIC_SKILL,
        'specific skills' => OutcomeManagementService::CATEGORY_SPECIFIC_SKILL,
        'specific_skill' => OutcomeManagementService::CATEGORY_SPECIFIC_SKILL,
    ];

    /**
     * Convert a canonical category key ('attitude', 'knowledge', 'general_skill', 'specific_skill')
     * into its Excel short code ('S', 'P', 'KU', 'KK').
     */
    public static function categoryCodeFromKey(?string $key): string
    {
        $normalized = mb_strtolower(trim((string) ($key ?? '')));

        return self::KEY_TO_CODE[$normalized] ?? '';
    }

    /**
     * Parse an Excel category cell (short code S/P/KU/KK or Indonesian/English label)
     * into a canonical category key, returning null for blank values.
     */
    public static function categoryKeyFromInput(?string $input): ?string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim((string) ($input ?? '')));
        $normalized = mb_strtolower((string) $collapsed);

        if ($normalized === '') {
            return null;
        }

        return self::INPUT_TO_KEY[$normalized] ?? null;
    }

    /**
     * Determine whether a non-blank category input is recognized.
     */
    public static function isRecognizedCategoryInput(?string $input): bool
    {
        $trimmed = trim((string) ($input ?? ''));

        if ($trimmed === '') {
            return true;
        }

        return self::categoryKeyFromInput($trimmed) !== null;
    }

    /**
     * Return the canonical 4 rows for Sheet 2 ("Daftar Kategori").
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function categoryReferenceRows(): array
    {
        return [
            ['S', 'Sikap'],
            ['P', 'Pengetahuan'],
            ['KU', 'Keterampilan Umum'],
            ['KK', 'Keterampilan Khusus'],
        ];
    }

    /**
     * Stream an empty 2-sheet template workbook ("template_cpl_{year}.xlsx").
     */
    public function downloadTemplate(StudyProgramCurriculum $curriculum): BinaryFileResponse
    {
        $year = $this->sanitizeFilenameSegment((string) $curriculum->curriculum_year, 'year');
        $filename = sprintf('template_cpl_%s.xlsx', $year);

        return $this->streamWorkbook($filename, []);
    }

    /**
     * Stream an export workbook ("data_cpl_{year}.xlsx") pre-populated with parent CPLs
     * followed directly by each CPL's child IK rows (with Kode CPL Parent filled).
     */
    public function downloadExistingData(StudyProgramCurriculum $curriculum): BinaryFileResponse
    {
        $cpls = $curriculum->programCplsQuery()
            ->with('indicators')
            ->get();

        $rows = [];

        foreach ($cpls as $cpl) {
            $rows[] = [
                (string) $cpl->code,
                (string) $cpl->description_id,
                (string) ($cpl->description_en ?? ''),
                self::categoryCodeFromKey($cpl->category),
                '',
            ];

            foreach ($cpl->indicators as $indicator) {
                $rows[] = [
                    (string) $indicator->code,
                    (string) $indicator->description_id,
                    (string) ($indicator->description_en ?? ''),
                    self::categoryCodeFromKey($indicator->category),
                    (string) $cpl->code,
                ];
            }
        }

        $year = $this->sanitizeFilenameSegment((string) $curriculum->curriculum_year, 'year');
        $filename = sprintf('data_cpl_%s.xlsx', $year);

        return $this->streamWorkbook($filename, $rows);
    }

    /**
     * Write the exact 2-sheet color-coded CPL workbook to disk.
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string}>  $rows
     */
    public function writeWorkbook(string $path, array $rows = []): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        try {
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

            $refHeaderStyle = (new Style)
                ->setFontBold()
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@')
                ->setBackgroundColor('00B0F0');

            $bodyStyle = (new Style)
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@');

            // Sheet 1: Format Isian
            $inputSheet = $writer->getCurrentSheet()->setName(self::SHEET_INPUT);
            $inputSheet->setColumnWidth(18, 1);
            $inputSheet->setColumnWidth(50, 2, 3);
            $inputSheet->setColumnWidth(16, 4);
            $inputSheet->setColumnWidth(22, 5);

            $headerStyles = [
                0 => $requiredStyle, // A1: Kode CPL
                1 => $requiredStyle, // B1: Deskripsi CPL
                2 => $optionalStyle, // C1: Deskripsi CPL (Inggris)
                3 => $optionalStyle, // D1: Kategori
                4 => $optionalStyle, // E1: Kode CPL Parent
            ];

            $headerCells = [];

            foreach (self::HEADERS as $index => $label) {
                $headerCells[] = new StringCell($label, $headerStyles[$index]);
            }

            $writer->addRow((new Row($headerCells))->setHeight(28));

            foreach ($rows as $rowValues) {
                $writer->addRow(new Row([
                    new StringCell($rowValues[0], $bodyStyle),
                    new StringCell($rowValues[1], $bodyStyle),
                    new StringCell($rowValues[2], $bodyStyle),
                    new StringCell($rowValues[3], $bodyStyle),
                    new StringCell($rowValues[4], $bodyStyle),
                ]));
            }

            // Sheet 2: Daftar Kategori
            $categorySheet = $writer->addNewSheetAndMakeItCurrent()->setName(self::SHEET_CATEGORIES);
            $categorySheet->setColumnWidth(18, 1);
            $categorySheet->setColumnWidth(32, 2);

            $writer->addRow((new Row([
                new StringCell('Kategori', $refHeaderStyle),
                new StringCell('Nama Kategori', $refHeaderStyle),
            ]))->setHeight(26));

            foreach (self::categoryReferenceRows() as [$code, $label]) {
                $writer->addRow(new Row([
                    new StringCell($code, $bodyStyle),
                    new StringCell($label, $bodyStyle),
                ]));
            }
        } finally {
            $writer->close();
        }
    }

    /**
     * Parse and import CPL (Pass 1) and child IK (Pass 2) rows inside a single DB transaction.
     *
     * @return array{imported_cpls: int, imported_iks: int, skipped: int, errors: list<string>}
     */
    public function importForCurriculum(StudyProgramCurriculum $curriculum, string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.unreadable_file'));
        }

        if ($this->isLegacyBinaryXls($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.legacy_xls_unsupported'));
        }

        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        $reader = new Reader($options);

        try {
            $reader->open($absolutePath);
        } catch (Throwable) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.invalid_workbook'));
        }

        try {
            $targetSheet = null;
            $fallbackSheet = null;

            foreach ($reader->getSheetIterator() as $sheet) {
                if ($fallbackSheet === null) {
                    $fallbackSheet = $sheet;
                }

                if (mb_strtolower(trim($sheet->getName())) === mb_strtolower(self::SHEET_INPUT)) {
                    $targetSheet = $sheet;
                    break;
                }
            }

            $resolvedSheet = $targetSheet instanceof Sheet ? $targetSheet : $fallbackSheet;

            if (! $resolvedSheet instanceof Sheet) {
                throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.missing_sheet'));
            }

            return DB::transaction(fn (): array => $this->importSheet($curriculum, $resolvedSheet));
        } finally {
            $reader->close();
        }
    }

    /**
     * Validate headers and process parent CPL rows (Pass 1) then child IK rows (Pass 2).
     *
     * @return array{imported_cpls: int, imported_iks: int, skipped: int, errors: list<string>}
     */
    private function importSheet(StudyProgramCurriculum $curriculum, Sheet $sheet): array
    {
        $headerMap = null;
        $parentCandidates = [];
        $childCandidates = [];

        foreach ($sheet->getRowIterator() as $rowNumber => $row) {
            $rawValues = $row->toArray();

            if ($rowNumber === 1) {
                $headerMap = $this->resolveHeaderMap($rawValues);

                continue;
            }

            if ($headerMap === null) {
                throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.missing_headers'));
            }

            if ($this->isBlankRow($rawValues)) {
                continue;
            }

            $entry = [
                'row' => $rowNumber,
                'code' => $this->getStringValue($rawValues, $headerMap, 'kode cpl'),
                'description_id' => $this->getStringValue($rawValues, $headerMap, 'deskripsi cpl'),
                'description_en' => $this->getNullableStringValue($rawValues, $headerMap, 'deskripsi cpl (inggris)'),
                'category_raw' => $this->getStringValue($rawValues, $headerMap, 'kategori'),
                'parent_code' => $this->getStringValue($rawValues, $headerMap, 'kode cpl parent'),
            ];

            if ($entry['parent_code'] === '') {
                $parentCandidates[] = $entry;
            } else {
                $childCandidates[] = $entry;
            }
        }

        if ($headerMap === null) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.missing_headers'));
        }

        $importedCpls = 0;
        $importedIks = 0;
        $skipped = 0;
        $errors = [];

        $nextCplSortOrder = (int) (StudyProgramCpl::query()
            ->where('study_program_id', $curriculum->study_program_id)
            ->where('curriculum_year', $curriculum->curriculum_year)
            ->max('sort_order') ?? 0) + 1;

        // Pass 1: Parent StudyProgramCpl rows (Kode CPL Parent is blank)
        foreach ($parentCandidates as $entry) {
            $validationError = $this->validateEntry($entry);

            if ($validationError !== null) {
                $skipped++;
                $errors[] = __('academic.curriculum_management.outcome_management.cpl.import.row_error', [
                    'row' => $entry['row'],
                    'error' => $validationError,
                ]);

                continue;
            }

            $categoryKey = self::categoryKeyFromInput($entry['category_raw']);

            $existing = StudyProgramCpl::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($entry['code'])])
                ->first();

            $targetCode = $existing instanceof StudyProgramCpl ? (string) $existing->code : $entry['code'];
            $sortOrder = $existing instanceof StudyProgramCpl ? (int) $existing->sort_order : $nextCplSortOrder++;

            StudyProgramCpl::query()->updateOrCreate(
                [
                    'study_program_id' => $curriculum->study_program_id,
                    'curriculum_year' => $curriculum->curriculum_year,
                    'code' => $targetCode,
                ],
                [
                    'description_id' => $entry['description_id'],
                    'description_en' => $entry['description_en'],
                    'category' => $categoryKey,
                    'sort_order' => $sortOrder,
                ],
            );

            $importedCpls++;
        }

        // Build case-insensitive lookup of all parent CPLs in this prodi + curriculum year
        $parentsByCode = StudyProgramCpl::query()
            ->where('study_program_id', $curriculum->study_program_id)
            ->where('curriculum_year', $curriculum->curriculum_year)
            ->get()
            ->keyBy(static fn (StudyProgramCpl $cpl): string => mb_strtolower(trim((string) $cpl->code)));

        // Pass 2: Child StudyProgramCplIndicator (IK) rows (Kode CPL Parent is non-empty)
        foreach ($childCandidates as $entry) {
            $validationError = $this->validateEntry($entry);

            if ($validationError !== null) {
                $skipped++;
                $errors[] = __('academic.curriculum_management.outcome_management.cpl.import.row_error', [
                    'row' => $entry['row'],
                    'error' => $validationError,
                ]);

                continue;
            }

            $parentKey = mb_strtolower($entry['parent_code']);
            $parentCpl = $parentsByCode->get($parentKey);

            if (! $parentCpl instanceof StudyProgramCpl) {
                $skipped++;
                $errors[] = __('academic.curriculum_management.outcome_management.cpl.import.row_error', [
                    'row' => $entry['row'],
                    'error' => __('academic.curriculum_management.outcome_management.cpl.import.errors.parent_not_found', [
                        'parent' => $entry['parent_code'],
                    ]),
                ]);

                continue;
            }

            $categoryKey = self::categoryKeyFromInput($entry['category_raw']);

            $existingIk = StudyProgramCplIndicator::query()
                ->where('study_program_cpl_id', $parentCpl->getKey())
                ->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($entry['code'])])
                ->first();

            $targetIkCode = $existingIk instanceof StudyProgramCplIndicator
                ? (string) $existingIk->code
                : $entry['code'];

            $ikSortOrder = $existingIk instanceof StudyProgramCplIndicator
                ? (int) $existingIk->sort_order
                : ((int) (StudyProgramCplIndicator::query()
                    ->where('study_program_cpl_id', $parentCpl->getKey())
                    ->max('sort_order') ?? 0) + 1);

            StudyProgramCplIndicator::query()->updateOrCreate(
                [
                    'study_program_cpl_id' => $parentCpl->getKey(),
                    'code' => $targetIkCode,
                ],
                [
                    'description_id' => $entry['description_id'],
                    'description_en' => $entry['description_en'],
                    'category' => $categoryKey,
                    'sort_order' => $ikSortOrder,
                ],
            );

            $importedIks++;
        }

        return [
            'imported_cpls' => $importedCpls,
            'imported_iks' => $importedIks,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Validate a parsed CPL or IK spreadsheet entry, returning a localized error string on failure.
     *
     * @param  array{row: int, code: string, description_id: string, description_en: ?string, category_raw: string, parent_code: string}  $entry
     */
    private function validateEntry(array $entry): ?string
    {
        if ($entry['code'] === '') {
            return __('academic.curriculum_management.outcome_management.cpl.import.errors.code_required');
        }

        if (mb_strlen($entry['code']) > 30) {
            return __('academic.curriculum_management.outcome_management.cpl.import.errors.code_too_long');
        }

        if ($entry['description_id'] === '') {
            return __('academic.curriculum_management.outcome_management.cpl.import.errors.description_id_required');
        }

        if (! self::isRecognizedCategoryInput($entry['category_raw'])) {
            return __('academic.curriculum_management.outcome_management.cpl.import.errors.invalid_category', [
                'value' => $entry['category_raw'],
            ]);
        }

        return null;
    }

    /**
     * Stream a generated workbook to the browser and remove the temporary file afterwards.
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string}>  $rows
     */
    private function streamWorkbook(string $filename, array $rows): BinaryFileResponse
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'cpl_workbook_');

        if ($tempBase === false) {
            throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.temp_file_error'));
        }

        $xlsxPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $this->writeWorkbook($xlsxPath, $rows);

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => self::MIME_TYPE_XLSX,
            ])
            ->deleteFileAfterSend(true);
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
                throw new UnexpectedValueException(__('academic.curriculum_management.outcome_management.cpl.import.missing_headers'));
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
