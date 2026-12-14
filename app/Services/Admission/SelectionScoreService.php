<?php

namespace App\Services\Admission;

use App\Enums\SelectionPassingStatus;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\Applicant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Handles applicant selection score calculations, weighted composition aggregation,
 * CSV template streaming, and CSV/XLSX bulk score imports.
 */
class SelectionScoreService
{
    /**
     * Normalize composition score entries into a consistent JSON-serializable list.
     *
     * @param  array<int, array<string, mixed>>  $compositionScores
     * @return list<array{composition_id: int|null, composition_name: string, weight: float, score: float|null}>
     */
    public function normalizeCompositions(array $compositionScores): array
    {
        $normalized = [];

        foreach ($compositionScores as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['composition_name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $rawScore = $row['score'] ?? null;
            $score = ($rawScore !== null && $rawScore !== '') ? round((float) $rawScore, 2) : null;

            $normalized[] = [
                'composition_id' => filled($row['composition_id'] ?? null) ? (int) $row['composition_id'] : null,
                'composition_name' => $name,
                'weight' => round(max(0.0, (float) ($row['weight'] ?? 0)), 2),
                'score' => $score,
            ];
        }

        return $normalized;
    }

    /**
     * Compute a weighted final score from composition rows, falling back to an explicit score.
     *
     * @param  array<int, array<string, mixed>>  $compositionScores
     */
    public function calculateWeightedScore(array $compositionScores, ?float $fallbackScore = null): ?float
    {
        $items = $this->normalizeCompositions($compositionScores);
        $scored = array_values(array_filter(
            $items,
            static fn (array $item): bool => $item['score'] !== null,
        ));

        if ($scored === []) {
            return $fallbackScore !== null ? round($fallbackScore, 2) : null;
        }

        $totalWeight = array_sum(array_column($scored, 'weight'));

        if ($totalWeight > 0.0) {
            $weightedSum = 0.0;

            foreach ($scored as $item) {
                $weightedSum += ((float) $item['score']) * $item['weight'];
            }

            return round($weightedSum / $totalWeight, 2);
        }

        $simpleSum = array_sum(array_map(static fn (array $item): float => (float) $item['score'], $scored));

        return round($simpleSum / count($scored), 2);
    }

    /**
     * Upsert an applicant's selection stage score and synchronize their aggregate selection score.
     *
     * @param  array{
     *     exam_number?: string|null,
     *     score?: float|int|string|null,
     *     composition_scores?: array<int, array<string, mixed>>|null,
     *     passing_status?: string|SelectionPassingStatus|null,
     *     document_path?: string|null,
     *     notes?: string|null
     * }  $attributes
     */
    public function upsertSelectionScore(
        Applicant $applicant,
        int $selectionTypeId,
        array $attributes,
    ): AdmissionApplicantSelection {
        return DB::transaction(function () use ($applicant, $selectionTypeId, $attributes): AdmissionApplicantSelection {
            $compositions = isset($attributes['composition_scores']) && is_array($attributes['composition_scores'])
                ? $this->normalizeCompositions($attributes['composition_scores'])
                : null;

            $explicitScore = isset($attributes['score']) && $attributes['score'] !== ''
                ? round((float) $attributes['score'], 2)
                : null;

            $computedScore = ($compositions !== null && $compositions !== [])
                ? $this->calculateWeightedScore($compositions, $explicitScore)
                : $explicitScore;

            $passingStatus = $attributes['passing_status'] ?? SelectionPassingStatus::Pending;
            if ($passingStatus instanceof SelectionPassingStatus) {
                $passingStatus = $passingStatus->value;
            }

            $payload = [
                'score' => $computedScore,
                'passing_status' => $this->resolvePassingStatusValue((string) $passingStatus),
            ];

            if (array_key_exists('exam_number', $attributes)) {
                $payload['exam_number'] = filled($attributes['exam_number']) ? trim((string) $attributes['exam_number']) : null;
            }

            if (array_key_exists('composition_scores', $attributes)) {
                $payload['composition_scores'] = $compositions !== [] ? $compositions : null;
            }

            if (array_key_exists('document_path', $attributes)) {
                $payload['document_path'] = filled($attributes['document_path']) ? (string) $attributes['document_path'] : null;
            }

            if (array_key_exists('notes', $attributes)) {
                $payload['notes'] = filled($attributes['notes']) ? trim((string) $attributes['notes']) : null;
            }

            /** @var AdmissionApplicantSelection $record */
            $record = AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $applicant->getKey(),
                    'ref_selection_type_id' => $selectionTypeId,
                ],
                $payload,
            );

            $this->syncApplicantAggregateScore($applicant);

            return $record;
        });
    }

    /**
     * Recalculate and persist the average selection score on the parent applicant record.
     */
    public function syncApplicantAggregateScore(Applicant $applicant): void
    {
        $average = AdmissionApplicantSelection::query()
            ->where('admission_applicant_id', $applicant->getKey())
            ->whereNotNull('score')
            ->avg('score');

        $applicant->forceFill([
            'selection_score' => $average !== null ? round((float) $average, 2) : null,
        ])->save();
    }

    /**
     * Stream a valid CSV import template matching the SPMB Selection Score import specification.
     */
    public function streamImportTemplate(): StreamedResponse
    {
        $filename = sprintf('template-nilai-seleksi-%s.csv', now()->format('Ymd'));

        return response()->streamDownload(static function (): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'registration_number',
                'exam_number',
                'score',
                'passing_status',
                'notes',
            ]);

            fputcsv($handle, [
                'PMB-2026-SEL-0001',
                'UJN2610001',
                '85.50',
                'passed',
                'Lulus sesuai batas nilai minimal',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Parse and import selection scores from an uploaded CSV or XLSX file.
     *
     * @return array{imported: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importFromFile(
        string $storedPath,
        int $selectionTypeId,
        ?int $admissionTrackId = null,
        ?int $programTypeId = null,
        string $disk = 'local',
    ): array {
        $absolutePath = $this->resolveAbsolutePath($storedPath, $disk);

        if ($absolutePath === null || ! is_file($absolutePath)) {
            return [
                'imported' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [__('spmb.selection.scores.import.errors.file_not_found')],
            ];
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $rows = $extension === 'xlsx'
            ? $this->parseXlsxRows($absolutePath)
            : $this->parseCsvRows($absolutePath);

        if ($rows === []) {
            return [
                'imported' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [__('spmb.selection.scores.import.errors.empty_file')],
            ];
        }

        $headers = array_map(
            static fn (string $header): string => Str::snake(strtolower(trim($header))),
            array_shift($rows),
        );

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $rowIndex => $values) {
            $lineNumber = $rowIndex + 2;
            $assoc = $this->mapRowToHeaders($headers, $values);
            $registrationNumber = trim((string) ($assoc['registration_number'] ?? ''));

            if ($registrationNumber === '') {
                $skipped++;

                continue;
            }

            $applicant = Applicant::query()
                ->where('registration_number', $registrationNumber)
                ->when(
                    $admissionTrackId !== null,
                    static fn (Builder $query): Builder => $query->where('admission_track_id', $admissionTrackId),
                )
                ->when(
                    $programTypeId !== null,
                    static fn (Builder $query): Builder => $query->whereHas(
                        'track.programTypes',
                        static fn (Builder $sub): Builder => $sub->where('ref_program_type_id', $programTypeId),
                    ),
                )
                ->first();

            if ($applicant === null) {
                $skipped++;
                $errors[] = __('spmb.selection.scores.import.errors.applicant_not_found', [
                    'line' => $lineNumber,
                    'registration_number' => $registrationNumber,
                ]);

                continue;
            }

            $existed = AdmissionApplicantSelection::query()
                ->where('admission_applicant_id', $applicant->getKey())
                ->where('ref_selection_type_id', $selectionTypeId)
                ->exists();

            $rawScore = str_replace(',', '.', trim((string) ($assoc['score'] ?? '')));
            $score = is_numeric($rawScore) ? round((float) $rawScore, 2) : null;

            $this->upsertSelectionScore($applicant, $selectionTypeId, [
                'exam_number' => $assoc['exam_number'] ?? null,
                'score' => $score,
                'passing_status' => $this->resolvePassingStatusValue((string) ($assoc['passing_status'] ?? 'pending')),
                'notes' => $assoc['notes'] ?? null,
            ]);

            if ($existed) {
                $updated++;
            } else {
                $imported++;
            }
        }

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Normalize English and Indonesian passing status strings into a valid enum value.
     */
    private function resolvePassingStatusValue(string $value): string
    {
        $normalized = strtolower(trim($value));

        return match ($normalized) {
            'passed', 'lulus', 'pass', '1', 'true', 'ya' => SelectionPassingStatus::Passed->value,
            'failed', 'tidak lulus', 'tidak_lulus', 'fail', '0', 'false', 'tidak' => SelectionPassingStatus::Failed->value,
            default => SelectionPassingStatus::Pending->value,
        };
    }

    /**
     * Resolve an uploaded path to an existing absolute filesystem path.
     */
    private function resolveAbsolutePath(string $storedPath, string $disk): ?string
    {
        if (is_file($storedPath)) {
            return $storedPath;
        }

        foreach ([$disk, 'public', 'local'] as $candidateDisk) {
            if (Storage::disk($candidateDisk)->exists($storedPath)) {
                return Storage::disk($candidateDisk)->path($storedPath);
            }
        }

        return null;
    }

    /**
     * Parse rows from a UTF-8 CSV file with automatic comma/semicolon delimiter detection.
     *
     * @return list<list<string>>
     */
    private function parseCsvRows(string $absolutePath): array
    {
        $handle = fopen($absolutePath, 'r');

        if ($handle === false) {
            return [];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];
        $isFirst = true;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($row === [null]) {
                continue;
            }

            $cleaned = array_map(static fn (mixed $cell): string => trim((string) $cell), $row);

            if ($isFirst && isset($cleaned[0])) {
                $cleaned[0] = ltrim($cleaned[0], "\xEF\xBB\xBF");
                $isFirst = false;
            }

            $rows[] = $cleaned;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Parse rows from the first worksheet of an XLSX workbook using PHP's native ZipArchive and SimpleXML.
     *
     * @return list<list<string>>
     */
    private function parseXlsxRows(string $absolutePath): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');

        if ($sharedXml !== false) {
            $xml = @simplexml_load_string($sharedXml);

            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    $text = '';

                    if (isset($si->t)) {
                        $text = (string) $si->t;
                    } elseif (isset($si->r)) {
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                    }

                    $sharedStrings[] = $text;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || ! isset($sheet->sheetData->row)) {
            return [];
        }

        $rows = [];

        foreach ($sheet->sheetData->row as $row) {
            $parsedRow = [];

            foreach ($row->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = preg_replace('/\d+/', '', $ref) ?? '';
                $colIndex = $this->columnLettersToIndex($colLetters);
                $type = (string) ($cell['t'] ?? '');

                $value = '';
                if ($type === 's') {
                    $idx = (int) ($cell->v ?? -1);
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) ($cell->is->t ?? '');
                } else {
                    $value = (string) ($cell->v ?? '');
                }

                while (count($parsedRow) < $colIndex) {
                    $parsedRow[] = '';
                }

                $parsedRow[$colIndex] = trim($value);
            }

            if ($parsedRow !== []) {
                $rows[] = array_values($parsedRow);
            }
        }

        return $rows;
    }

    /**
     * Convert Excel column letters (A, B, ..., AA) to a 0-based column index.
     */
    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;

        for ($i = 0; $i < strlen($letters); $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * Combine normalized header names with row values safely.
     *
     * @param  list<string>  $headers
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private function mapRowToHeaders(array $headers, array $values): array
    {
        $mapped = [];

        foreach ($headers as $index => $header) {
            if ($header !== '') {
                $mapped[$header] = $values[$index] ?? '';
            }
        }

        return $mapped;
    }
}
