<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Reference\RefMeetingType;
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
 * Generates the exact 3-sheet "Template Rincian RPS.xlsx" workbook ("Format Isian",
 * "Contoh Isian", "Daftar Jenis Pertemuan") and parses uploaded learning plan workbooks
 * using the installed OpenSpout XLSX engine.
 */
class CourseLearningPlanExcelService
{
    public const MIME_TYPE_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public const MIME_TYPE_XLS = 'application/vnd.ms-excel';

    public const SHEET_INPUT = 'Format Isian';

    public const SHEET_EXAMPLE = 'Contoh Isian';

    public const SHEET_MEETING_TYPES = 'Daftar Jenis Pertemuan';

    public const TEMPLATE_FILENAME = 'Template Rincian RPS.xlsx';

    /**
     * Exact 10-column header labels matching Template Rincian RPS.xlsx (A-J).
     *
     * @var list<string>
     */
    private const HEADERS = [
        'Pertemuan Ke-',
        'CPMK & Sub-CPMK',
        'ID Jenis Pertemuan (Lihat Daftar Jenis Pertemuan)',
        'Materi Pembelajaran (IND)',
        'Materi Pembelajaran (EN)',
        'Indikator Penilaian',
        'Bentuk & Kriteria Penilaian',
        'Metode Pembelajaran Luring',
        'Metode Pembelajaran Daring',
        'Bobot Penilaian (%)',
    ];

    /**
     * Required normalized header keys that must exist on the import sheet.
     *
     * @var list<string>
     */
    private const REQUIRED_HEADER_KEYS = [
        'pertemuan ke-',
        'id jenis pertemuan (lihat daftar jenis pertemuan)',
        'materi pembelajaran (ind)',
    ];

    /**
     * Stream "Template Rincian RPS.xlsx" as an authenticated downloadable file response.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'learning_plan_template_');

        if ($tempBase === false) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.temp_file_error'));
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
     * Write the exact 3-sheet color-coded "Template Rincian RPS.xlsx" workbook to disk.
     */
    public function writeTemplate(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        try {
            $headerStyles = $this->buildHeaderStyles();
            $bodyStyle = (new Style)
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@');

            // Sheet 1: Format Isian (header row only)
            $inputSheet = $writer->getCurrentSheet()->setName(self::SHEET_INPUT);
            $this->applyDataSheetColumnWidths($inputSheet);
            $writer->addRow($this->buildHeaderRow($headerStyles));

            // Sheet 2: Contoh Isian (same 10 headers + 2 sample rows)
            $exampleSheet = $writer->addNewSheetAndMakeItCurrent()->setName(self::SHEET_EXAMPLE);
            $this->applyDataSheetColumnWidths($exampleSheet);
            $writer->addRow($this->buildHeaderRow($headerStyles));

            $sampleRows = [
                [
                    '1',
                    'CPMK-1',
                    'K',
                    'Hakikat pengetahuan, ilmu, etika, dan filsafat penelitian',
                    'The nature of knowledge, science, ethics, and philosophy of research',
                    'Ketepatan menjelaskan hakikat pengetahuan ilmiah, kaidah etika penelitian, serta ruang lingkup filsafat ilmu.',
                    'Kriteria: Ketepatan analisis dan argumentasi.\nBentuk: Diskusi kelas dan resume tertulis.',
                    'Kuliah interaktif dan diskusi kelompok (2 x 50 menit).',
                    'Forum diskusi LMS dan telaah bacaan mandiri (2 x 60 menit).',
                    '15',
                ],
                [
                    '2',
                    'CPMK-2,CPMK-3',
                    'K',
                    'Perbedaan karakteristik serta tahapan metode penelitian kualitatif dan kuantitatif',
                    'Differences in characteristics and stages of qualitative and quantitative research methods',
                    'Ketepatan membandingkan paradigma, desain, serta tahapan penyusunan penelitian kualitatif dan kuantitatif.',
                    'Kriteria: Kelengkapan matriks perbandingan metodologi.\nBentuk: Tugas terstruktur dan presentasi singkat.',
                    'Ceramah terstruktur dan studi kasus artikel ilmiah (2 x 50 menit).',
                    'Kuis pemahaman dan unggah lembar kerja melalui LMS (2 x 60 menit).',
                    '15',
                ],
            ];

            foreach ($sampleRows as $rowValues) {
                $cells = array_map(
                    static fn (string $value): StringCell => new StringCell(str_replace('\n', "\n", $value), $bodyStyle),
                    $rowValues,
                );
                $writer->addRow(new Row($cells));
            }

            // Sheet 3: Daftar Jenis Pertemuan (dynamic from ref_meeting_types)
            $meetingSheet = $writer->addNewSheetAndMakeItCurrent()->setName(self::SHEET_MEETING_TYPES);
            $meetingSheet->setColumnWidth(24, 1);
            $meetingSheet->setColumnWidth(40, 2);

            $refHeaderStyle = (new Style)
                ->setFontBold()
                ->setFontColor(Color::BLACK)
                ->setShouldWrapText(true)
                ->setFormat('@')
                ->setBackgroundColor('00B0F0');

            $writer->addRow((new Row([
                new StringCell('ID Jenis Pertemuan', $refHeaderStyle),
                new StringCell('Nama Jenis Pertemuan', $refHeaderStyle),
            ]))->setHeight(28));

            $meetingTypes = RefMeetingType::query()
                ->orderBy('code')
                ->get(['code', 'name']);

            foreach ($meetingTypes as $meetingType) {
                $writer->addRow(new Row([
                    new StringCell((string) $meetingType->code, $bodyStyle),
                    new StringCell((string) $meetingType->name, $bodyStyle),
                ]));
            }
        } finally {
            $writer->close();
        }
    }

    /**
     * Parse and import per-session learning plans for a single course inside a DB transaction.
     *
     * @return array{imported: int, skipped: int, warnings: list<string>, errors: list<string>}
     */
    public function importForCourse(Course $course, string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.unreadable_file'));
        }

        if ($this->isLegacyBinaryXls($absolutePath)) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.legacy_xls_unsupported'));
        }

        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        $reader = new Reader($options);

        try {
            $reader->open($absolutePath);
        } catch (Throwable) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.invalid_workbook'));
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

            if ($targetSheet instanceof Sheet) {
                return DB::transaction(fn (): array => $this->importSheet($course, $targetSheet));
            }

            if ($fallbackSheet instanceof Sheet) {
                return DB::transaction(fn (): array => $this->importSheet($course, $fallbackSheet));
            }

            throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.missing_sheet'));
        } finally {
            $reader->close();
        }
    }

    /**
     * Validate headers and upsert every non-blank learning plan row for the given course.
     *
     * @return array{imported: int, skipped: int, warnings: list<string>, errors: list<string>}
     */
    private function importSheet(Course $course, Sheet $sheet): array
    {
        $meetingTypesByCode = [];
        $meetingTypesByName = [];

        foreach (RefMeetingType::query()->get(['id', 'code', 'name']) as $meetingType) {
            $meetingTypesByCode[mb_strtolower(trim((string) $meetingType->code))] = (int) $meetingType->getKey();
            $meetingTypesByName[mb_strtolower(trim((string) $meetingType->name))] = (int) $meetingType->getKey();
        }

        $cpmksByCode = $course->cpmks()
            ->get(['id', 'code'])
            ->mapWithKeys(static fn (CourseCpmk $cpmk): array => [
                mb_strtolower(trim((string) $cpmk->code)) => (int) $cpmk->getKey(),
            ])
            ->all();

        $headerMap = null;
        $imported = 0;
        $skipped = 0;
        $warnings = [];
        $errors = [];

        foreach ($sheet->getRowIterator() as $rowNumber => $row) {
            $rawValues = $row->toArray();

            if ($rowNumber === 1) {
                $headerMap = $this->resolveHeaderMap($rawValues);

                continue;
            }

            if ($headerMap === null) {
                throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.missing_headers'));
            }

            if ($this->isBlankRow($rawValues)) {
                continue;
            }

            $result = $this->processRow(
                course: $course,
                rowNumber: $rowNumber,
                rawValues: $rawValues,
                headerMap: $headerMap,
                meetingTypesByCode: $meetingTypesByCode,
                meetingTypesByName: $meetingTypesByName,
                cpmksByCode: $cpmksByCode,
            );

            if ($result['error'] !== null) {
                $skipped++;
                $errors[] = __('academic.curriculum_management.courses.learning_plans.import.row_error', [
                    'row' => $rowNumber,
                    'error' => $result['error'],
                ]);

                continue;
            }

            if ($result['warning'] !== null) {
                $warnings[] = __('academic.curriculum_management.courses.learning_plans.import.row_error', [
                    'row' => $rowNumber,
                    'error' => $result['warning'],
                ]);
            }

            $imported++;
        }

        if ($headerMap === null) {
            throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.missing_headers'));
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'warnings' => $warnings,
            'errors' => $errors,
        ];
    }

    /**
     * Validate and upsert a single session row with optional comma-separated CPMK code mapping.
     *
     * @param  array<int, mixed>  $rawValues
     * @param  array<string, int>  $headerMap
     * @param  array<string, int>  $meetingTypesByCode
     * @param  array<string, int>  $meetingTypesByName
     * @param  array<string, int>  $cpmksByCode
     * @return array{error: ?string, warning: ?string}
     */
    private function processRow(
        Course $course,
        int $rowNumber,
        array $rawValues,
        array $headerMap,
        array $meetingTypesByCode,
        array $meetingTypesByName,
        array $cpmksByCode,
    ): array {
        $rawSession = $this->getStringValue($rawValues, $headerMap, 'pertemuan ke-');
        $rawCpmkCodes = $this->getStringValue($rawValues, $headerMap, 'cpmk & sub-cpmk');
        $rawMeetingType = $this->getStringValue($rawValues, $headerMap, 'id jenis pertemuan (lihat daftar jenis pertemuan)');
        $rawMaterialId = $this->getStringValue($rawValues, $headerMap, 'materi pembelajaran (ind)');
        $rawMaterialEn = $this->getStringValue($rawValues, $headerMap, 'materi pembelajaran (en)');
        $rawIndicator = $this->getStringValue($rawValues, $headerMap, 'indikator penilaian');
        $rawCriteria = $this->getStringValue($rawValues, $headerMap, 'bentuk & kriteria penilaian');
        $rawOffline = $this->getStringValue($rawValues, $headerMap, 'metode pembelajaran luring');
        $rawOnline = $this->getStringValue($rawValues, $headerMap, 'metode pembelajaran daring');
        $rawWeight = $this->getStringValue($rawValues, $headerMap, 'bobot penilaian (%)');

        if ($rawSession === '' || ! ctype_digit($rawSession) || (int) $rawSession < 1) {
            return [
                'error' => __('academic.curriculum_management.courses.learning_plans.import.errors.invalid_session'),
                'warning' => null,
            ];
        }

        $sessionNumber = (int) $rawSession;

        if ($rawMeetingType === '') {
            return [
                'error' => __('academic.curriculum_management.courses.learning_plans.import.errors.meeting_type_required'),
                'warning' => null,
            ];
        }

        $meetingTypeKey = mb_strtolower($rawMeetingType);
        $meetingTypeId = $meetingTypesByCode[$meetingTypeKey] ?? $meetingTypesByName[$meetingTypeKey] ?? null;

        if ($meetingTypeId === null) {
            return [
                'error' => __('academic.curriculum_management.courses.learning_plans.import.errors.meeting_type_not_found', [
                    'code' => $rawMeetingType,
                ]),
                'warning' => null,
            ];
        }

        if ($rawMaterialId === '') {
            return [
                'error' => __('academic.curriculum_management.courses.learning_plans.import.errors.material_id_required'),
                'warning' => null,
            ];
        }

        $assessmentWeight = null;

        if ($rawWeight !== '') {
            $normalizedWeight = str_replace(',', '.', $rawWeight);

            if (! is_numeric($normalizedWeight)) {
                return [
                    'error' => __('academic.curriculum_management.courses.learning_plans.import.errors.invalid_weight'),
                    'warning' => null,
                ];
            }

            $numericWeight = round((float) $normalizedWeight, 2);

            if ($numericWeight < 0 || $numericWeight > 100) {
                return [
                    'error' => __('academic.curriculum_management.courses.learning_plans.import.errors.invalid_weight'),
                    'warning' => null,
                ];
            }

            $assessmentWeight = $numericWeight;
        }

        $matchedCpmkIds = [];
        $unknownCpmkCodes = [];

        if ($rawCpmkCodes !== '') {
            foreach (explode(',', $rawCpmkCodes) as $token) {
                $code = trim($token);

                if ($code === '') {
                    continue;
                }

                $lookup = mb_strtolower($code);

                if (isset($cpmksByCode[$lookup])) {
                    $matchedCpmkIds[] = $cpmksByCode[$lookup];
                } else {
                    $unknownCpmkCodes[] = $code;
                }
            }
        }

        $plan = CourseLearningPlan::query()->updateOrCreate(
            [
                'course_id' => $course->getKey(),
                'session_number' => $sessionNumber,
            ],
            [
                'meeting_type_id' => $meetingTypeId,
                'material_id' => $this->plainTextToSafeHtml($rawMaterialId),
                'material_en' => $rawMaterialEn !== '' ? $this->plainTextToSafeHtml($rawMaterialEn) : null,
                'assessment_indicator' => $rawIndicator !== '' ? $this->plainTextToSafeHtml($rawIndicator) : null,
                'assessment_criteria' => $rawCriteria !== '' ? $this->plainTextToSafeHtml($rawCriteria) : null,
                'offline_method' => $rawOffline !== '' ? $this->plainTextToSafeHtml($rawOffline) : null,
                'online_method' => $rawOnline !== '' ? $this->plainTextToSafeHtml($rawOnline) : null,
                'assessment_weight' => $assessmentWeight,
            ],
        );

        $plan->cpmks()->sync(array_values(array_unique($matchedCpmkIds)));

        $warning = $unknownCpmkCodes !== []
            ? __('academic.curriculum_management.courses.learning_plans.import.warnings.unknown_cpmk', [
                'codes' => implode(', ', array_values(array_unique($unknownCpmkCodes))),
            ])
            : null;

        return [
            'error' => null,
            'warning' => $warning,
        ];
    }

    /**
     * Build the color-coded 10-column header styles matching Template Rincian RPS.xlsx.
     *
     * @return array<int, Style>
     */
    private function buildHeaderStyles(): array
    {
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

        return [
            0 => $keyStyle,      // A1: Pertemuan Ke-
            1 => $optionalStyle, // B1: CPMK & Sub-CPMK
            2 => $requiredStyle, // C1: ID Jenis Pertemuan (Lihat Daftar Jenis Pertemuan)
            3 => $requiredStyle, // D1: Materi Pembelajaran (IND)
            4 => $optionalStyle, // E1: Materi Pembelajaran (EN)
            5 => $optionalStyle, // F1: Indikator Penilaian
            6 => $optionalStyle, // G1: Bentuk & Kriteria Penilaian
            7 => $optionalStyle, // H1: Metode Pembelajaran Luring
            8 => $optionalStyle, // I1: Metode Pembelajaran Daring
            9 => $optionalStyle, // J1: Bobot Penilaian (%)
        ];
    }

    /**
     * Build the styled 10-column header row shared across Format Isian and Contoh Isian.
     *
     * @param  array<int, Style>  $headerStyles
     */
    private function buildHeaderRow(array $headerStyles): Row
    {
        $cells = [];

        foreach (self::HEADERS as $index => $label) {
            $cells[] = new StringCell($label, $headerStyles[$index]);
        }

        return (new Row($cells))->setHeight(36);
    }

    /**
     * Apply readable column widths to the 10-column input and example sheets.
     */
    private function applyDataSheetColumnWidths(\OpenSpout\Common\Entity\Sheet $sheet): void
    {
        $sheet->setColumnWidth(16, 1);
        $sheet->setColumnWidth(22, 2);
        $sheet->setColumnWidth(32, 3);
        $sheet->setColumnWidth(40, 4, 5, 6, 7);
        $sheet->setColumnWidth(36, 8, 9);
        $sheet->setColumnWidth(20, 10);
    }

    /**
     * Convert multi-line plain spreadsheet text into safe paragraph/line-break HTML for RichEditor.
     */
    private function plainTextToSafeHtml(string $text): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($text));

        if ($normalized === '') {
            return '';
        }

        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [$normalized];
        $htmlParts = [];

        foreach ($paragraphs as $paragraph) {
            $trimmed = trim($paragraph);

            if ($trimmed === '') {
                continue;
            }

            $htmlParts[] = '<p>'.nl2br(e($trimmed), false).'</p>';
        }

        return implode('', $htmlParts);
    }

    /**
     * Map normalized header labels to zero-based column indexes and validate required headers.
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
                throw new UnexpectedValueException(__('academic.curriculum_management.courses.learning_plans.import.missing_headers'));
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
     * Detect legacy OLE2 binary .xls files by their 8-byte header signature.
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
     * Fetch a trimmed string value by normalized header key.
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
