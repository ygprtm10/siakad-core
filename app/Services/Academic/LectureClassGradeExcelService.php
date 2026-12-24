<?php

namespace App\Services\Academic;

use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassGradeLog;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\LectureClassStudentScoreLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Excel template generator and score importer for SIM Akademik Kelas Kuliah > Nilai Perkuliahan
 * using PhpOffice\PhpSpreadsheet. Dynamically mirrors active evaluation components & Skala Nilai
 * formulas (plus direct Nilai column for component-less / Skripsi classes) and records EXCEL audit logs.
 */
class LectureClassGradeExcelService
{
    public const SHEET_NAME = 'Form Inputan';

    public function __construct(
        private readonly LectureClassGradingService $gradingService,
        private readonly LectureClassBatchService $batchService,
    ) {}

    /**
     * Stream an .xlsx workbook containing a single "Form Inputan" sheet tailored to the
     * lecture class's active evaluation components, Skala Nilai, and enrolled students.
     */
    public function downloadTemplate(LectureClass $class): StreamedResponse
    {
        $class->loadMissing(['academicPeriod', 'course.courseType', 'studyProgram']);

        $components = $this->gradingService->ensureClassEvaluationComponents($class);
        $scales = $this->gradingService->resolveClassGradeScales($class);
        $isComponentMode = $components->isNotEmpty() && ! $this->gradingService->isThesisCourse($class);

        $enrollments = $class->enrollments()
            ->with('scores')
            ->orderBy('student_nim')
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(self::SHEET_NAME);

        // Build ordered headers
        $headers = [
            __('academic.class_data.class_grades.excel.columns.no'),
            __('academic.class_data.class_grades.excel.columns.nim'),
            __('academic.class_data.class_grades.excel.columns.student_name'),
        ];

        $componentMeta = [];
        $colCursor = 4;

        if ($isComponentMode) {
            foreach ($components as $component) {
                $name = mb_strtoupper(trim((string) ($component->gradeElement?->name ?? 'KOMPONEN')));
                $weight = round((float) $component->weight, 2);
                $weightShort = LectureClassService::formatSksNumber($weight);
                $colLetter = Coordinate::stringFromColumnIndex($colCursor);

                $headers[] = sprintf('%s (%s%%)', $name, $weightShort);
                $componentMeta[] = [
                    'id' => (int) $component->getKey(),
                    'col_index' => $colCursor,
                    'col_letter' => $colLetter,
                    'weight_ratio' => $weight / 100.0,
                ];
                $colCursor++;
            }
        }

        $nilaiColIndex = $colCursor++;
        $nilaiColLetter = Coordinate::stringFromColumnIndex($nilaiColIndex);
        $headers[] = __('academic.class_data.class_grades.excel.columns.final_score');

        $gradeColIndex = $colCursor++;
        $gradeColLetter = Coordinate::stringFromColumnIndex($gradeColIndex);
        $headers[] = __('academic.class_data.class_grades.excel.columns.grade');

        $notesColIndex = $colCursor;
        $notesColLetter = Coordinate::stringFromColumnIndex($notesColIndex);
        $headers[] = __('academic.class_data.class_grades.excel.columns.notes');

        // Write header row
        foreach ($headers as $idx => $label) {
            $colIndex = $idx + 1;
            $colLetter = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter.'1', $label);

            $style = $sheet->getStyle($colLetter.'1');
            $style->getFont()->setBold(true)->getColor()->setRGB('18181B');
            $style->getAlignment()
                ->setHorizontal($colIndex === 3 || $colIndex === $notesColIndex ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('94A3B8');

            $isHighlightCol = ($colIndex === $nilaiColIndex || $colIndex === $gradeColIndex);
            $style->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setRGB($isHighlightCol ? 'C5DAF1' : 'E6F2F8');

            $width = match (true) {
                $colIndex === 1 => 7,
                $colIndex === 2 => 18,
                $colIndex === 3 => 30,
                $colIndex === $nilaiColIndex => 13,
                $colIndex === $gradeColIndex => 12,
                $colIndex === $notesColIndex => 28,
                default => max(16, min(28, mb_strlen($label) + 4)),
            };
            $sheet->getColumnDimension($colLetter)->setWidth($width);
        }

        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->freezePane('A2');

        // Sort scales ascending by max_score for nested =IF(...) formula
        $scalesAsc = $scales;
        usort($scalesAsc, static fn (array $a, array $b): int => (float) $a['max_score'] <=> (float) $b['max_score']);

        $rowNum = 2;
        foreach ($enrollments as $index => $enrollment) {
            $sheet->setCellValue('A'.$rowNum, $index + 1);
            $sheet->setCellValueExplicit('B'.$rowNum, (string) $enrollment->student_nim, DataType::TYPE_STRING);
            $sheet->getStyle('B'.$rowNum)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            $sheet->setCellValueExplicit('C'.$rowNum, (string) $enrollment->student_name, DataType::TYPE_STRING);

            if ($isComponentMode) {
                $scoresByComp = $enrollment->scores->keyBy('lecture_class_evaluation_component_id');
                $firstCompLetter = $componentMeta[0]['col_letter'];
                $lastCompLetter = $componentMeta[count($componentMeta) - 1]['col_letter'];
                $formulaTerms = [];

                foreach ($componentMeta as $meta) {
                    $cellRef = $meta['col_letter'].$rowNum;
                    /** @var LectureClassStudentScore|null $existing */
                    $existing = $scoresByComp->get($meta['id']);
                    if ($existing instanceof LectureClassStudentScore && $existing->score !== null) {
                        $sheet->setCellValue($cellRef, round((float) $existing->score, 2));
                    }
                    $sheet->getStyle($cellRef)->getNumberFormat()->setFormatCode('0.00');
                    $sheet->getStyle($cellRef)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $ratioStr = number_format((float) $meta['weight_ratio'], 4, '.', '');
                    $formulaTerms[] = sprintf('%s*%s', $cellRef, $ratioStr);
                }

                $weightedFormula = sprintf(
                    '=IF(COUNTA(%s%d:%s%d)=0,"",ROUND(%s,2))',
                    $firstCompLetter,
                    $rowNum,
                    $lastCompLetter,
                    $rowNum,
                    implode('+', $formulaTerms),
                );
                $sheet->setCellValue($nilaiColLetter.$rowNum, $weightedFormula);
            } elseif ($enrollment->final_score !== null) {
                $sheet->setCellValue($nilaiColLetter.$rowNum, round((float) $enrollment->final_score, 2));
            }

            $sheet->getStyle($nilaiColLetter.$rowNum)->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle($nilaiColLetter.$rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($nilaiColLetter.$rowNum)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setRGB('C5DAF1');

            $gradeFormula = $this->buildGradeFormula($nilaiColLetter.$rowNum, $scalesAsc);
            $sheet->setCellValue($gradeColLetter.$rowNum, $gradeFormula);
            $sheet->getStyle($gradeColLetter.$rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($gradeColLetter.$rowNum)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setRGB('C5DAF1');

            $noteParts = [];
            if ($class->is_grade_locked) {
                $noteParts[] = __('academic.class_data.class_grades.notes.krs_grade_locked');
            }
            if ((bool) ($enrollment->is_krs_edited ?? false)) {
                $noteParts[] = __('academic.class_data.class_grades.notes.krs_edited');
            }
            if (filled($enrollment->notes)) {
                $noteParts[] = (string) $enrollment->notes;
            }
            $sheet->setCellValueExplicit($notesColLetter.$rowNum, implode('; ', $noteParts), DataType::TYPE_STRING);

            $sheet->getStyle("A{$rowNum}:{$notesColLetter}{$rowNum}")
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setRGB('CBD5E1');
            $sheet->getStyle('A'.$rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        $periodSlug = $this->sanitizeFilenamePart((string) ($class->academicPeriod?->name ?? 'periode'));
        $courseSlug = $this->sanitizeFilenamePart((string) ($class->course?->code ?? 'mk'));
        $classSlug = $this->sanitizeFilenamePart((string) ($class->name ?? 'kelas'));
        $filename = sprintf('template_nilai_%s_%s_%s.xlsx', $periodSlug, $courseSlug, $classSlug);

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
     * Parse an uploaded .xls / .xlsx file matching Form Inputan, save component or direct scores
     * inside a transaction, recalculate final grades, and write EXCEL audit trail entries.
     *
     * @return array{updated: int, skipped: int, errors: list<string>}
     */
    public function importScores(LectureClass $class, string $absolutePath, ?int $userId): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new InvalidArgumentException(__('academic.class_data.class_grades.excel.errors.file_unreadable'));
        }

        $class->refresh();
        if ($class->is_grade_locked) {
            throw new InvalidArgumentException(__('academic.class_data.class_grades.notifications.class_locked'));
        }

        try {
            $spreadsheet = IOFactory::load($absolutePath);
        } catch (Throwable) {
            throw new InvalidArgumentException(__('academic.class_data.class_grades.excel.errors.invalid_workbook'));
        }

        try {
            $sheet = $spreadsheet->getSheetByName(self::SHEET_NAME) ?? $spreadsheet->getActiveSheet();
            $highestRow = (int) $sheet->getHighestDataRow();
            $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

            if ($highestRow < 2) {
                return ['updated' => 0, 'skipped' => 0, 'errors' => [__('academic.class_data.class_grades.excel.errors.empty_sheet')]];
            }

            // Inspect row 1 headers
            $headers = [];
            for ($c = 1; $c <= $highestColIndex; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $headers[$c] = trim((string) $sheet->getCell($colLetter.'1')->getCalculatedValue());
            }

            $nimColIndex = null;
            $nilaiColIndex = null;
            foreach ($headers as $c => $headerText) {
                $normalized = mb_strtolower($headerText);
                if ($normalized === 'nim' || str_contains($normalized, 'nim')) {
                    $nimColIndex ??= $c;
                } elseif (in_array($normalized, ['nilai', 'nilai akhir', 'score', 'final score'], true)) {
                    $nilaiColIndex ??= $c;
                }
            }

            if ($nimColIndex === null) {
                throw new InvalidArgumentException(__('academic.class_data.class_grades.excel.errors.missing_nim_column'));
            }

            $components = $this->gradingService->ensureClassEvaluationComponents($class);
            $isThesis = $this->gradingService->isThesisCourse($class);
            $componentColumns = [];

            if ($components->isNotEmpty() && ! $isThesis) {
                $componentsByName = [];
                foreach ($components as $component) {
                    $key = mb_strtoupper(trim((string) ($component->gradeElement?->name ?? '')));
                    if ($key !== '' && ! isset($componentsByName[$key])) {
                        $componentsByName[$key] = (int) $component->getKey();
                    }
                }

                foreach ($headers as $c => $headerText) {
                    if ($c === $nimColIndex || $c === $nilaiColIndex) {
                        continue;
                    }
                    $stripped = mb_strtoupper(trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $headerText)));
                    if ($stripped !== '' && isset($componentsByName[$stripped])) {
                        $componentColumns[$c] = $componentsByName[$stripped];
                    }
                }
            }

            $useComponentMode = $componentColumns !== [];
            if (! $useComponentMode && $nilaiColIndex === null) {
                throw new InvalidArgumentException(__('academic.class_data.class_grades.excel.errors.missing_score_columns'));
            }

            // Read all candidate rows first before entering transaction
            $parsedRows = [];
            for ($r = 2; $r <= $highestRow; $r++) {
                $nimRaw = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($nimColIndex).$r)->getCalculatedValue());

                $hasAnyData = $nimRaw !== '';
                $componentValues = [];
                $directNilai = null;

                if ($useComponentMode) {
                    foreach ($componentColumns as $c => $compId) {
                        $val = $this->readCellScalar($sheet, $c, $r);
                        if ($val !== null && $val !== '') {
                            $hasAnyData = true;
                        }
                        $componentValues[$compId] = $val;
                    }
                } else {
                    $directNilai = $this->readCellScalar($sheet, (int) $nilaiColIndex, $r);
                    if ($directNilai !== null && $directNilai !== '') {
                        $hasAnyData = true;
                    }
                }

                if (! $hasAnyData) {
                    continue;
                }

                $parsedRows[] = [
                    'row_num' => $r,
                    'nim' => $nimRaw,
                    'components' => $componentValues,
                    'direct_nilai' => $directNilai,
                ];
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return DB::transaction(function () use ($class, $parsedRows, $useComponentMode, $userId): array {
            /** @var LectureClass $lockedClass */
            $lockedClass = LectureClass::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->findOrFail($class->getKey());

            $this->batchService->authorizeUpdate($lockedClass);

            if ($lockedClass->is_grade_locked) {
                throw new InvalidArgumentException(__('academic.class_data.class_grades.notifications.class_locked'));
            }

            $components = $this->gradingService->ensureClassEvaluationComponents($lockedClass);
            $scales = $this->gradingService->resolveClassGradeScales($lockedClass);
            $enrollmentsByNim = $lockedClass->enrollments()
                ->with('scores')
                ->lockForUpdate()
                ->get()
                ->keyBy(static fn (LectureClassEnrollment $e): string => trim((string) $e->student_nim));

            $updated = 0;
            $skipped = 0;
            $errors = [];

            foreach ($parsedRows as $row) {
                $rowNum = (int) $row['row_num'];
                $nim = (string) $row['nim'];

                /** @var LectureClassEnrollment|null $enrollment */
                $enrollment = $enrollmentsByNim->get($nim);
                if (! $enrollment instanceof LectureClassEnrollment) {
                    $skipped++;
                    $errors[] = __('academic.class_data.class_grades.excel.errors.unknown_nim', [
                        'row' => $rowNum,
                        'nim' => $nim !== '' ? $nim : '-',
                    ]);

                    continue;
                }

                if ($useComponentMode) {
                    $normalizedCells = [];
                    $rowValid = true;

                    foreach ($row['components'] as $compId => $rawVal) {
                        $parsedScore = $this->parseOptionalScore($rawVal);
                        if ($parsedScore === false) {
                            $rowValid = false;
                            $errors[] = __('academic.class_data.class_grades.excel.errors.invalid_score', [
                                'row' => $rowNum,
                                'nim' => $nim,
                                'value' => (string) $rawVal,
                            ]);
                            break;
                        }
                        $normalizedCells[(int) $compId] = $parsedScore;
                    }

                    if (! $rowValid) {
                        $skipped++;

                        continue;
                    }

                    $existingByComp = $enrollment->scores->keyBy('lecture_class_evaluation_component_id');
                    $changed = false;

                    foreach ($normalizedCells as $compId => $newScore) {
                        /** @var LectureClassStudentScore|null $existing */
                        $existing = $existingByComp->get($compId);
                        $oldScore = ($existing instanceof LectureClassStudentScore && $existing->score !== null)
                            ? round((float) $existing->score, 2)
                            : null;

                        if ($newScore === $oldScore) {
                            continue;
                        }

                        $changed = true;

                        if ($newScore === null) {
                            if ($existing instanceof LectureClassStudentScore) {
                                $existing->update([
                                    'score' => null,
                                    'is_whitened' => false,
                                ]);
                            }
                        } else {
                            LectureClassStudentScore::query()->updateOrCreate(
                                [
                                    'lecture_class_enrollment_id' => $enrollment->getKey(),
                                    'lecture_class_evaluation_component_id' => $compId,
                                ],
                                [
                                    'score' => $newScore,
                                    'is_whitened' => false,
                                ],
                            );
                        }

                        $this->gradingService->recordStudentScoreLog(
                            classId: (int) $lockedClass->getKey(),
                            enrollmentId: (int) $enrollment->getKey(),
                            componentId: $compId,
                            previousScore: $oldScore,
                            newScore: $newScore,
                            userId: $userId,
                            source: LectureClassStudentScoreLog::SOURCE_EXCEL,
                        );
                    }

                    if ($changed) {
                        if ($enrollment->is_default_grade) {
                            $enrollment->is_default_grade = false;
                            $enrollment->save();
                        }

                        $this->gradingService->recalculateEnrollmentGrade($enrollment, $components, $scales);
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    $parsedScore = $this->parseOptionalScore($row['direct_nilai']);
                    if ($parsedScore === false) {
                        $skipped++;
                        $errors[] = __('academic.class_data.class_grades.excel.errors.invalid_score', [
                            'row' => $rowNum,
                            'nim' => $nim,
                            'value' => (string) $row['direct_nilai'],
                        ]);

                        continue;
                    }

                    $existingFinal = $enrollment->final_score !== null ? round((float) $enrollment->final_score, 2) : null;
                    if ($parsedScore === $existingFinal) {
                        $skipped++;

                        continue;
                    }

                    if ($parsedScore === null) {
                        $enrollment->update([
                            'final_score' => null,
                            'grade_letter' => null,
                            'grade_point' => null,
                            'is_passed' => null,
                            'is_default_grade' => false,
                        ]);
                    } else {
                        $matched = $this->gradingService->matchScaleForScore($parsedScore, $scales);
                        $gradeLetter = $matched !== null ? (string) $matched['grade'] : null;
                        $gradePoint = $matched !== null ? round((float) $matched['grade_point'], 2) : null;
                        $isPassed = $gradePoint !== null && $gradePoint >= 1.00;

                        $enrollment->update([
                            'final_score' => $parsedScore,
                            'grade_letter' => $gradeLetter,
                            'grade_point' => $gradePoint,
                            'is_passed' => $isPassed,
                            'is_default_grade' => false,
                        ]);
                    }

                    $updated++;
                }
            }

            if ($updated > 0) {
                $lockedClass->update(['grades_recalculated_at' => now()]);

                LectureClassGradeLog::query()->create([
                    'lecture_class_id' => $lockedClass->getKey(),
                    'user_id' => $userId,
                    'action_type' => LectureClassGradeLog::ACTION_EXCEL_IMPORT,
                    'description' => __('academic.class_data.class_grades.log_descriptions.excel_import', [
                        'count' => $updated,
                    ]),
                    'affected_count' => $updated,
                    'metadata' => [
                        'updated' => $updated,
                        'skipped' => $skipped,
                        'error_count' => count($errors),
                    ],
                ]);
            }

            return [
                'updated' => $updated,
                'skipped' => $skipped,
                'errors' => $errors,
            ];
        });
    }

    /**
     * Build dynamic nested Excel =IF(...) grade formula from ascending Skala Nilai rows.
     *
     * @param  list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>  $scalesAsc
     */
    private function buildGradeFormula(string $cellRef, array $scalesAsc): string
    {
        if ($scalesAsc === []) {
            return sprintf('=IF(OR(ISBLANK(%s),%s=""),"","-")', $cellRef, $cellRef);
        }

        $invalidText = __('academic.class_data.class_grades.excel.invalid_score_formula_label');
        $inner = '"'.str_replace('"', '""', $invalidText).'"';

        for ($i = count($scalesAsc) - 1; $i >= 0; $i--) {
            $scale = $scalesAsc[$i];
            $maxStr = number_format((float) $scale['max_score'], 2, '.', '');
            $gradeStr = str_replace('"', '""', (string) $scale['grade']);
            $inner = sprintf('IF(%s<=%s,"%s",%s)', $cellRef, $maxStr, $gradeStr, $inner);
        }

        return sprintf('=IF(OR(ISBLANK(%s),%s=""),"",%s)', $cellRef, $cellRef, $inner);
    }

    /**
     * Safely read a cell's calculated or raw scalar value.
     */
    private function readCellScalar(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $colIndex, int $rowNum): mixed
    {
        $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($colIndex).$rowNum);

        try {
            return $cell->getCalculatedValue();
        } catch (Throwable) {
            return $cell->getValue();
        }
    }

    /**
     * Parse an optional numeric score in [0.00, 100.00], returning null for blank and false for invalid.
     */
    private function parseOptionalScore(mixed $raw): float|null|false
    {
        if ($raw === null) {
            return null;
        }

        if (is_string($raw)) {
            $trimmed = trim(str_replace(',', '.', $raw));
            if ($trimmed === '' || $trimmed === '-') {
                return null;
            }
            $raw = $trimmed;
        }

        if (! is_numeric($raw)) {
            return false;
        }

        $val = round((float) $raw, 2);

        if ($val < 0.0 || $val > 100.0) {
            return false;
        }

        return $val;
    }

    /**
     * Sanitize a filename segment into safe ASCII characters.
     */
    private function sanitizeFilenamePart(string $value): string
    {
        $clean = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $value), '_');

        return $clean !== '' ? $clean : 'data';
    }
}
