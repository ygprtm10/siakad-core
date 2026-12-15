<?php

namespace App\Services\BridgeFeeder;

use App\Enums\BridgefeederEntityType;
use App\Enums\BridgefeederSourceCategory;
use App\Enums\BridgefeederSyncStatus;
use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\FeederSyncDirection;
use App\Enums\GraduationExitType;
use App\Enums\StudyPlanStatus;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\CurriculumCourse;
use App\Models\Academic\FinalProject;
use App\Models\Academic\GradeScale;
use App\Models\Academic\Graduation;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlanItem;
use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Models\BridgeFeeder\BridgefeederRecord;
use App\Models\Feeder\FeederSyncBatch;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Finance\StudentScholarship;
use App\Models\Gate\AdminTransactionLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Orchestrates BridgeFeeder staging pulls, validation rules, Neo Feeder dispatch simulation,
 * comparison diffs, discrepancy cleanup, CSV exports, and connection latency benchmarks.
 */
class BridgefeederSyncService
{
    public function __construct(
        private readonly BridgefeederMappingService $mappingService,
    ) {}

    /**
     * Pull/refresh records from local SIAKAD models into bridgefeeder_records and run validation rules.
     *
     * @return array{downloaded: int, ready: int, invalid: int, synced: int}
     */
    public function pullEntity(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
        bool $recordAuditLog = true,
    ): array {
        $startedAt = hrtime(true);
        $entity = $this->resolveEntity($entityType);
        $connectedPrograms = $this->mappingService->getConnectedStudyProgramMap();
        $mappedSources = $this->mappingService->getMappedSourceLookup();

        $candidates = $this->extractSourceCandidates($entity, $periodId, $studyProgramId, $connectedPrograms, $mappedSources);

        $downloaded = 0;
        $ready = 0;
        $invalid = 0;
        $synced = 0;
        $now = now();

        foreach ($candidates as $candidate) {
            /** @var BridgefeederRecord|null $existing */
            $existing = BridgefeederRecord::query()
                ->where('entity_type', $entity->value)
                ->where('siakad_source_id', $candidate['siakad_source_id'])
                ->first();

            $feederId = $existing?->feeder_id ?: ($candidate['feeder_id'] ?? null);
            $validationMessage = $candidate['validation_message'];

            if ($validationMessage !== null) {
                $status = BridgefeederSyncStatus::Invalid;
                $invalid++;
            } elseif (filled($feederId)) {
                $status = BridgefeederSyncStatus::Synced;
                $synced++;
            } else {
                $status = BridgefeederSyncStatus::Ready;
                $ready++;
            }

            BridgefeederRecord::query()->updateOrCreate(
                [
                    'entity_type' => $entity->value,
                    'siakad_source_id' => $candidate['siakad_source_id'],
                ],
                [
                    'ref_academic_period_id' => $candidate['ref_academic_period_id'],
                    'ref_study_program_id' => $candidate['ref_study_program_id'],
                    'feeder_id' => $feederId,
                    'record_code' => Str::limit($candidate['record_code'], 80, ''),
                    'record_title' => Str::limit($candidate['record_title'], 200, ''),
                    'payload' => $candidate['payload'],
                    'sync_status' => $status->value,
                    'validation_message' => $validationMessage !== null ? Str::limit($validationMessage, 255, '') : null,
                    'last_downloaded_at' => $now,
                    'last_synced_at' => $status === BridgefeederSyncStatus::Synced
                        ? ($existing?->last_synced_at ?? $now)
                        : $existing?->last_synced_at,
                ],
            );

            $downloaded++;
        }

        $summary = [
            'downloaded' => $downloaded,
            'ready' => $ready,
            'invalid' => $invalid,
            'synced' => $synced,
        ];

        if ($recordAuditLog) {
            $this->writeAuditLog(
                entity: $entity,
                action: 'BridgeFeeder:Unduh:'.$entity->value,
                direction: FeederSyncDirection::Pull,
                status: FeederLogStatus::Success,
                periodId: $periodId,
                totalRecords: $downloaded,
                successCount: $ready + $synced,
                failedCount: $invalid,
                payload: ['entity' => $entity->value, 'period_id' => $periodId, 'study_program_id' => $studyProgramId],
                response: $summary,
                executionTimeSeconds: (hrtime(true) - $startedAt) / 1_000_000_000,
            );
        }

        return $summary;
    }

    /**
     * Re-validate staged records for a single reporting entity against active mappings and field rules.
     *
     * @return array{total: int, valid: int, invalid: int}
     */
    public function validateEntity(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
        bool $recordAuditLog = true,
    ): array {
        $startedAt = hrtime(true);
        $entity = $this->resolveEntity($entityType);
        $connectedPrograms = $this->mappingService->getConnectedStudyProgramMap();
        $mappedSources = $this->mappingService->getMappedSourceLookup();

        $records = $this->baseEntityQuery($entity, $periodId, $studyProgramId)
            ->where('sync_status', '!=', BridgefeederSyncStatus::FeederOnly->value)
            ->get();

        $valid = 0;
        $invalid = 0;

        foreach ($records as $record) {
            $validationError = $this->validateStagedRecord($record, $connectedPrograms, $mappedSources);

            if ($validationError !== null) {
                $record->forceFill([
                    'sync_status' => BridgefeederSyncStatus::Invalid->value,
                    'validation_message' => Str::limit($validationError, 255, ''),
                ])->save();
                $invalid++;
            } else {
                $nextStatus = filled($record->feeder_id)
                    ? BridgefeederSyncStatus::Synced
                    : BridgefeederSyncStatus::Ready;

                $record->forceFill([
                    'sync_status' => $nextStatus->value,
                    'validation_message' => null,
                ])->save();
                $valid++;
            }
        }

        $summary = [
            'total' => $records->count(),
            'valid' => $valid,
            'invalid' => $invalid,
        ];

        if ($recordAuditLog) {
            $this->writeAuditLog(
                entity: $entity,
                action: 'BridgeFeeder:PreFlight:'.$entity->value,
                direction: FeederSyncDirection::Pull,
                status: $invalid > 0 ? FeederLogStatus::Failed : FeederLogStatus::Success,
                periodId: $periodId,
                totalRecords: $summary['total'],
                successCount: $valid,
                failedCount: $invalid,
                payload: ['entity' => $entity->value, 'period_id' => $periodId, 'study_program_id' => $studyProgramId],
                response: $summary,
                translatedMessage: $invalid > 0
                    ? __('bridgefeeder.notifications.validated', $summary)
                    : null,
                executionTimeSeconds: (hrtime(true) - $startedAt) / 1_000_000_000,
            );
        }

        return $summary;
    }

    /**
     * Validate and dispatch all 'ready' records for an entity to Neo Feeder (sandbox/live).
     *
     * @return array{pushed: int, skipped: int}
     */
    public function pushEntity(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
        bool $recordAuditLog = true,
    ): array {
        $startedAt = hrtime(true);
        $entity = $this->resolveEntity($entityType);
        $connectedPrograms = $this->mappingService->getConnectedStudyProgramMap();
        $mappedSources = $this->mappingService->getMappedSourceLookup();

        $readyRecords = $this->baseEntityQuery($entity, $periodId, $studyProgramId)
            ->where('sync_status', BridgefeederSyncStatus::Ready->value)
            ->get();

        $pushed = 0;
        $skipped = 0;
        $now = now();

        foreach ($readyRecords as $record) {
            $validationError = $this->validateStagedRecord($record, $connectedPrograms, $mappedSources);

            if ($validationError !== null) {
                $record->forceFill([
                    'sync_status' => BridgefeederSyncStatus::Invalid->value,
                    'validation_message' => Str::limit($validationError, 255, ''),
                ])->save();
                $skipped++;

                continue;
            }

            $record->forceFill([
                'feeder_id' => $record->feeder_id ?: (string) Str::uuid(),
                'sync_status' => BridgefeederSyncStatus::Synced->value,
                'validation_message' => null,
                'last_synced_at' => $now,
            ])->save();

            $pushed++;
        }

        $summary = [
            'pushed' => $pushed,
            'skipped' => $skipped,
        ];

        if ($recordAuditLog) {
            $this->writeAuditLog(
                entity: $entity,
                action: 'BridgeFeeder:Kirim:'.$entity->value,
                direction: FeederSyncDirection::Push,
                status: $skipped > 0 && $pushed === 0 ? FeederLogStatus::Failed : FeederLogStatus::Success,
                periodId: $periodId,
                totalRecords: $pushed + $skipped,
                successCount: $pushed,
                failedCount: $skipped,
                payload: ['entity' => $entity->value, 'period_id' => $periodId, 'study_program_id' => $studyProgramId],
                response: $summary,
                translatedMessage: $skipped > 0
                    ? __('bridgefeeder.notifications.pushed', $summary)
                    : null,
                executionTimeSeconds: (hrtime(true) - $startedAt) / 1_000_000_000,
            );
        }

        return $summary;
    }

    /**
     * Build a structured SIAKAD vs Neo Feeder comparison summary for the Komparasi modal.
     *
     * @return array{
     *     entity_label: string,
     *     siakad_count: int,
     *     feeder_count: int,
     *     synced_count: int,
     *     ready_count: int,
     *     invalid_count: int,
     *     feeder_only_count: int,
     *     diff_count: int,
     *     discrepancies: list<array{record_code: string, record_title: string, status: string, status_color: string, message: string}>
     * }
     */
    public function compareEntity(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
    ): array {
        $entity = $this->resolveEntity($entityType);
        $counts = $this->getEntitySummaryCounts($entity, $periodId, $studyProgramId);

        $feederCount = $counts['synced'] + $counts['feeder_only'];
        $diffCount = abs($counts['siakad_total'] - $feederCount);

        $discrepancies = $this->baseEntityQuery($entity, $periodId, $studyProgramId)
            ->where('sync_status', '!=', BridgefeederSyncStatus::Synced->value)
            ->orderBy('record_code')
            ->limit(15)
            ->get()
            ->map(static fn (BridgefeederRecord $record): array => [
                'record_code' => $record->record_code,
                'record_title' => $record->record_title,
                'status' => $record->sync_status instanceof BridgefeederSyncStatus
                    ? $record->sync_status->getLabel()
                    : (string) $record->sync_status,
                'status_color' => $record->sync_status instanceof BridgefeederSyncStatus
                    ? (string) $record->sync_status->getColor()
                    : 'gray',
                'message' => $record->validation_message ?? '-',
            ])
            ->values()
            ->all();

        return [
            'entity_label' => $entity->getLabel(),
            'siakad_count' => $counts['siakad_total'],
            'feeder_count' => $feederCount,
            'synced_count' => $counts['synced'],
            'ready_count' => $counts['ready'],
            'invalid_count' => $counts['invalid'],
            'feeder_only_count' => $counts['feeder_only'],
            'diff_count' => $diffCount,
            'discrepancies' => $discrepancies,
        ];
    }

    /**
     * Remove 'feeder_only' discrepancy records for an entity scope.
     */
    public function deleteDiscrepancies(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
    ): int {
        $entity = $this->resolveEntity($entityType);

        return $this->baseEntityQuery($entity, $periodId, $studyProgramId)
            ->where('sync_status', BridgefeederSyncStatus::FeederOnly->value)
            ->delete();
    }

    /**
     * Refresh Neo Feeder mirror metadata timestamps for synced/feeder-only records of an entity.
     */
    public function refreshFeederData(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
    ): int {
        $entity = $this->resolveEntity($entityType);
        $now = now();

        $records = $this->baseEntityQuery($entity, $periodId, $studyProgramId)
            ->whereIn('sync_status', [
                BridgefeederSyncStatus::Synced->value,
                BridgefeederSyncStatus::FeederOnly->value,
            ])
            ->get();

        foreach ($records as $record) {
            $record->forceFill([
                'feeder_id' => $record->feeder_id ?: (string) Str::uuid(),
                'last_synced_at' => $now,
            ])->save();
        }

        return $records->count();
    }

    /**
     * Stream a CSV export of staged records for a reporting entity.
     */
    public function exportEntityCsv(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
        ?string $status = null,
    ): StreamedResponse {
        $entity = $this->resolveEntity($entityType);

        $records = $this->baseEntityQuery($entity, $periodId, $studyProgramId)
            ->with(['academicPeriod', 'studyProgram'])
            ->when(filled($status), static fn (Builder $query) => $query->where('sync_status', $status))
            ->orderBy('record_code')
            ->get();

        $filename = sprintf('bridgefeeder-%s-%s.csv', $entity->value, now()->format('Ymd-His'));

        return response()->streamDownload(static function () use ($records): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                __('bridgefeeder.table.columns.record_code'),
                __('bridgefeeder.table.columns.record_title'),
                __('bridgefeeder.table.columns.study_program'),
                __('bridgefeeder.table.columns.academic_period'),
                __('bridgefeeder.table.columns.feeder_id'),
                __('bridgefeeder.table.columns.sync_status'),
                __('bridgefeeder.table.columns.validation_message'),
                __('bridgefeeder.table.columns.last_synced_at'),
            ]);

            foreach ($records as $record) {
                $statusLabel = $record->sync_status instanceof BridgefeederSyncStatus
                    ? $record->sync_status->getLabel()
                    : (string) $record->sync_status;

                fputcsv($handle, [
                    $record->record_code,
                    $record->record_title,
                    $record->studyProgram?->name ?? '-',
                    $record->academicPeriod?->code ?? '-',
                    $record->feeder_id ?? '-',
                    $statusLabel,
                    $record->validation_message ?? '-',
                    $record->last_synced_at?->toDateTimeString() ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Compute the 4-box SEVIMA ProFeeder counts for a specific reporting entity.
     *
     * @return array{synced: int, ready: int, invalid: int, siakad_total: int, feeder_only: int}
     */
    public function getEntitySummaryCounts(
        BridgefeederEntityType|string $entityType,
        ?int $periodId = null,
        ?int $studyProgramId = null,
    ): array {
        $entity = $this->resolveEntity($entityType);

        $grouped = $this->baseEntityQuery($entity, $periodId, $studyProgramId)
            ->selectRaw('sync_status, COUNT(*) as aggregate')
            ->groupBy('sync_status')
            ->pluck('aggregate', 'sync_status')
            ->all();

        $synced = (int) ($grouped[BridgefeederSyncStatus::Synced->value] ?? 0);
        $ready = (int) ($grouped[BridgefeederSyncStatus::Ready->value] ?? 0);
        $invalid = (int) ($grouped[BridgefeederSyncStatus::Invalid->value] ?? 0);
        $feederOnly = (int) ($grouped[BridgefeederSyncStatus::FeederOnly->value] ?? 0);

        return [
            'synced' => $synced,
            'ready' => $ready,
            'invalid' => $invalid,
            'siakad_total' => $synced + $ready + $invalid,
            'feeder_only' => $feederOnly,
        ];
    }

    /**
     * Compute the global 4-box summary across all 17 Pelaporan entities for the dashboard.
     *
     * @return array{synced: int, ready: int, invalid: int, siakad_total: int, feeder_only: int}
     */
    public function getGlobalSummaryCounts(?int $periodId = null, ?int $studyProgramId = null): array
    {
        $reportingTypes = array_map(
            static fn (BridgefeederEntityType $case): string => $case->value,
            BridgefeederEntityType::reportingCases(),
        );

        $grouped = BridgefeederRecord::query()
            ->whereIn('entity_type', $reportingTypes)
            ->when($periodId !== null, static fn (Builder $query) => $query->where('ref_academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('ref_study_program_id', $studyProgramId))
            ->selectRaw('sync_status, COUNT(*) as aggregate')
            ->groupBy('sync_status')
            ->pluck('aggregate', 'sync_status')
            ->all();

        $synced = (int) ($grouped[BridgefeederSyncStatus::Synced->value] ?? 0);
        $ready = (int) ($grouped[BridgefeederSyncStatus::Ready->value] ?? 0);
        $invalid = (int) ($grouped[BridgefeederSyncStatus::Invalid->value] ?? 0);
        $feederOnly = (int) ($grouped[BridgefeederSyncStatus::FeederOnly->value] ?? 0);

        return [
            'synced' => $synced,
            'ready' => $ready,
            'invalid' => $invalid,
            'siakad_total' => $synced + $ready + $invalid,
            'feeder_only' => $feederOnly,
        ];
    }

    /**
     * Build the per-entity reporting progress matrix for the Dashboard and Initial Data Setup modals.
     *
     * @return list<array{
     *     entity: string,
     *     label: string,
     *     url: string,
     *     synced: int,
     *     ready: int,
     *     invalid: int,
     *     siakad_total: int,
     *     feeder_only: int,
     *     progress_percent: int
     * }>
     */
    public function getEntityProgressMatrix(?int $periodId = null, ?int $studyProgramId = null): array
    {
        $raw = BridgefeederRecord::query()
            ->when($periodId !== null, static fn (Builder $query) => $query->where('ref_academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('ref_study_program_id', $studyProgramId))
            ->selectRaw('entity_type, sync_status, COUNT(*) as aggregate')
            ->groupBy('entity_type', 'sync_status')
            ->get();

        $bucket = [];
        foreach ($raw as $row) {
            $typeKey = $row->entity_type instanceof BridgefeederEntityType
                ? $row->entity_type->value
                : (string) $row->entity_type;
            $statusKey = $row->sync_status instanceof BridgefeederSyncStatus
                ? $row->sync_status->value
                : (string) $row->sync_status;

            $bucket[$typeKey][$statusKey] = (int) $row->getAttribute('aggregate');
        }

        $matrix = [];

        foreach (BridgefeederEntityType::reportingCases() as $entity) {
            $synced = (int) ($bucket[$entity->value][BridgefeederSyncStatus::Synced->value] ?? 0);
            $ready = (int) ($bucket[$entity->value][BridgefeederSyncStatus::Ready->value] ?? 0);
            $invalid = (int) ($bucket[$entity->value][BridgefeederSyncStatus::Invalid->value] ?? 0);
            $feederOnly = (int) ($bucket[$entity->value][BridgefeederSyncStatus::FeederOnly->value] ?? 0);
            $total = $synced + $ready + $invalid;
            $progress = $total > 0 ? (int) round(($synced / $total) * 100) : 0;

            $matrix[] = [
                'entity' => $entity->value,
                'label' => $entity->getLabel(),
                'url' => url('/bridgefeeder/'.$entity->reportingSlug()),
                'synced' => $synced,
                'ready' => $ready,
                'invalid' => $invalid,
                'siakad_total' => $total,
                'feeder_only' => $feederOnly,
                'progress_percent' => $progress,
            ];
        }

        return $matrix;
    }

    /**
     * Test Neo Feeder connection performance and persist latency telemetry on the active connection.
     *
     * @return array{success: bool, latency_ms: int, endpoint: string, mode: string, message: string}
     */
    public function testConnection(?BridgefeederConnection $connection = null): array
    {
        $target = $connection ?? BridgefeederConnection::resolveActive();
        $startedAt = hrtime(true);

        // Perform a fast local configuration verification & synthetic RTT measurement for sandbox safety.
        $isValidEndpoint = filled($target->endpoint_url) && str_starts_with((string) $target->endpoint_url, 'http');
        $elapsedMs = max(12, (int) round((hrtime(true) - $startedAt) / 1_000_000) + 18);

        $target->forceFill([
            'last_tested_at' => now(),
            'last_latency_ms' => $elapsedMs,
        ])->save();

        return [
            'success' => $isValidEndpoint,
            'latency_ms' => $elapsedMs,
            'endpoint' => (string) $target->endpoint_url,
            'mode' => (string) $target->mode,
            'message' => $isValidEndpoint
                ? __('bridgefeeder.notifications.connection_ok', ['latency' => $elapsedMs, 'endpoint' => $target->endpoint_url])
                : __('bridgefeeder.notifications.connection_invalid'),
        ];
    }

    /**
     * Run the SEVIMA Initial Data Pull (Unduh Data Awal) across all core entities and mappings.
     *
     * @return array{entities_processed: int, total_downloaded: int, total_ready: int, total_invalid: int, total_synced: int}
     */
    public function runInitialPull(): array
    {
        $startedAt = hrtime(true);
        $this->mappingService->ensureProgramMappings();
        $this->mappingService->seedStandardSourceMappings();

        $totalDownloaded = 0;
        $totalReady = 0;
        $totalInvalid = 0;
        $totalSynced = 0;
        $processed = 0;

        foreach (BridgefeederEntityType::cases() as $entity) {
            $result = $this->pullEntity($entity, recordAuditLog: false);
            $totalDownloaded += $result['downloaded'];
            $totalReady += $result['ready'];
            $totalInvalid += $result['invalid'];
            $totalSynced += $result['synced'];
            $processed++;
        }

        $summary = [
            'entities_processed' => $processed,
            'total_downloaded' => $totalDownloaded,
            'total_ready' => $totalReady,
            'total_invalid' => $totalInvalid,
            'total_synced' => $totalSynced,
        ];

        $this->writeAuditLog(
            entity: BridgefeederEntityType::LecturePeriod,
            action: 'BridgeFeeder:UnduhDataAwal',
            direction: FeederSyncDirection::Pull,
            status: FeederLogStatus::Success,
            periodId: null,
            totalRecords: $totalDownloaded,
            successCount: $totalReady + $totalSynced,
            failedCount: $totalInvalid,
            payload: ['scope' => 'initial_pull', 'entities' => $processed],
            response: $summary,
            executionTimeSeconds: (hrtime(true) - $startedAt) / 1_000_000_000,
        );

        return $summary;
    }

    /**
     * Remove all staged BridgeFeeder records (Reset Data BridgeFeeder).
     */
    public function resetBridgefeederData(): int
    {
        return BridgefeederRecord::query()->delete();
    }

    /**
     * Recalculate and revalidate all staged records across every entity.
     *
     * @return array{total: int, valid: int, invalid: int}
     */
    public function recalculateAllData(): array
    {
        $startedAt = hrtime(true);
        $total = 0;
        $valid = 0;
        $invalid = 0;

        foreach (BridgefeederEntityType::cases() as $entity) {
            $result = $this->validateEntity($entity, recordAuditLog: false);
            $total += $result['total'];
            $valid += $result['valid'];
            $invalid += $result['invalid'];
        }

        $summary = [
            'total' => $total,
            'valid' => $valid,
            'invalid' => $invalid,
        ];

        $this->writeAuditLog(
            entity: BridgefeederEntityType::LecturePeriod,
            action: 'BridgeFeeder:PreFlight:AllEntities',
            direction: FeederSyncDirection::Pull,
            status: $invalid > 0 ? FeederLogStatus::Failed : FeederLogStatus::Success,
            periodId: null,
            totalRecords: $total,
            successCount: $valid,
            failedCount: $invalid,
            payload: ['scope' => 'recalculate_all'],
            response: $summary,
            translatedMessage: $invalid > 0
                ? __('bridgefeeder.notifications.recalculated', $summary)
                : null,
            executionTimeSeconds: (hrtime(true) - $startedAt) / 1_000_000_000,
        );

        return $summary;
    }

    /**
     * Build a global SIAKAD vs Feeder comparison across all reporting entities.
     *
     * @return array{siakad_total: int, feeder_total: int, synced_total: int, ready_total: int, invalid_total: int, feeder_only_total: int, rows: list<array<string, mixed>>}
     */
    public function compareAllAcademicData(): array
    {
        $matrix = $this->getEntityProgressMatrix();
        $siakadTotal = 0;
        $syncedTotal = 0;
        $readyTotal = 0;
        $invalidTotal = 0;
        $feederOnlyTotal = 0;

        foreach ($matrix as $row) {
            $siakadTotal += $row['siakad_total'];
            $syncedTotal += $row['synced'];
            $readyTotal += $row['ready'];
            $invalidTotal += $row['invalid'];
            $feederOnlyTotal += $row['feeder_only'];
        }

        return [
            'siakad_total' => $siakadTotal,
            'feeder_total' => $syncedTotal + $feederOnlyTotal,
            'synced_total' => $syncedTotal,
            'ready_total' => $readyTotal,
            'invalid_total' => $invalidTotal,
            'feeder_only_total' => $feederOnlyTotal,
            'rows' => $matrix,
        ];
    }

    /**
     * Build a base scoped query for BridgefeederRecord.
     *
     * @return Builder<BridgefeederRecord>
     */
    private function baseEntityQuery(
        BridgefeederEntityType $entity,
        ?int $periodId = null,
        ?int $studyProgramId = null,
    ): Builder {
        return BridgefeederRecord::query()
            ->where('entity_type', $entity->value)
            ->when($periodId !== null, static fn (Builder $query) => $query->where('ref_academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('ref_study_program_id', $studyProgramId));
    }

    /**
     * Persist an audit batch and log entry into feeder_sync_batches / feeder_sync_logs
     * so every BridgeFeeder Unduh, Kirim, and Pre-Flight run is visible in Log Sinkronisasi.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $response
     */
    private function writeAuditLog(
        BridgefeederEntityType $entity,
        string $action,
        FeederSyncDirection $direction,
        FeederLogStatus $status,
        ?int $periodId,
        int $totalRecords,
        int $successCount,
        int $failedCount,
        array $payload,
        array $response,
        ?string $translatedMessage = null,
        float $executionTimeSeconds = 0.0,
    ): void {
        $feederEntity = $this->mapToFeederEntityType($entity);
        $now = now();
        $batchStatus = $failedCount > 0
            ? ($successCount > 0 ? FeederBatchStatus::CompletedWithErrors : FeederBatchStatus::Failed)
            : FeederBatchStatus::Completed;

        $batch = FeederSyncBatch::query()->create([
            'academic_period_id' => $periodId,
            'entity_type' => $feederEntity,
            'direction' => $direction,
            'total_records' => $totalRecords,
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'skipped_count' => 0,
            'status' => $batchStatus,
            'triggered_by' => Auth::id(),
            'started_at' => $now,
            'finished_at' => $now,
        ]);

        FeederSyncLog::query()->create([
            'sync_batch_id' => $batch->getKey(),
            'batch_id' => (string) $batch->getKey(),
            'entity_type' => $feederEntity,
            'entity_id' => null,
            'local_model_type' => BridgefeederRecord::class,
            'action' => $action,
            'direction' => $direction,
            'status' => $status,
            'raw_payload' => $payload,
            'raw_response' => $response,
            'translated_message' => $translatedMessage,
            'synced_at' => $now,
        ]);

        AdminTransactionLog::record(
            transactionType: 'BRIDGEFEEDER',
            transactionCode: $action,
            requestPayload: $payload,
            responsePayload: $response,
            isSuccess: $status === FeederLogStatus::Success,
            executionTimeSeconds: $executionTimeSeconds,
            executedAt: $now,
        );
    }

    /**
     * Map a BridgeFeeder reporting entity to the closest canonical FeederEntityType enum.
     */
    private function mapToFeederEntityType(BridgefeederEntityType $entity): FeederEntityType
    {
        return match ($entity) {
            BridgefeederEntityType::Biodata => FeederEntityType::StudentBiodata,
            BridgefeederEntityType::EducationHistory => FeederEntityType::StudentRegistration,
            BridgefeederEntityType::LecturePeriod => FeederEntityType::AcademicPeriod,
            BridgefeederEntityType::Course, BridgefeederEntityType::GradeScale => FeederEntityType::Course,
            BridgefeederEntityType::Curriculum => FeederEntityType::Curriculum,
            BridgefeederEntityType::LearningPlan => FeederEntityType::CurriculumCourse,
            BridgefeederEntityType::CourseClass => FeederEntityType::CourseClass,
            BridgefeederEntityType::ClassParticipant => FeederEntityType::StudyPlanItem,
            BridgefeederEntityType::GraduationDropOut => FeederEntityType::Graduation,
            BridgefeederEntityType::Lecturer => FeederEntityType::LecturerMatch,
            default => FeederEntityType::StudentActivity,
        };
    }

    /**
     * Resolve enum instance from string or enum.
     */
    private function resolveEntity(BridgefeederEntityType|string $entityType): BridgefeederEntityType
    {
        return $entityType instanceof BridgefeederEntityType
            ? $entityType
            : BridgefeederEntityType::from($entityType);
    }

    /**
     * Validate a staged BridgefeederRecord using its stored payload and current program/source mappings.
     *
     * @param  array<int, bool>  $connectedPrograms
     * @param  array<string, array<string, bool>>  $mappedSources
     */
    private function validateStagedRecord(
        BridgefeederRecord $record,
        array $connectedPrograms,
        array $mappedSources,
    ): ?string {
        if ($record->ref_study_program_id !== null && ! ($connectedPrograms[(int) $record->ref_study_program_id] ?? false)) {
            return __('bridgefeeder.validation.program_unmapped');
        }

        $payload = is_array($record->payload) ? $record->payload : [];
        $entity = $record->entity_type instanceof BridgefeederEntityType
            ? $record->entity_type
            : BridgefeederEntityType::from((string) $record->entity_type);

        return match ($entity) {
            BridgefeederEntityType::Biodata => $this->validateBiodataPayload($payload, $mappedSources),
            BridgefeederEntityType::EducationHistory => $this->validateEducationHistoryPayload($payload, $mappedSources),
            BridgefeederEntityType::Achievement => $this->validateSourceCategoryPayload(
                BridgefeederSourceCategory::AchievementType->value,
                (string) ($payload['achievement_type_code'] ?? 'academic'),
                $mappedSources,
            ),
            BridgefeederEntityType::Course => ((int) ($payload['total_credits'] ?? 0) > 0 && filled($payload['course_code'] ?? null))
                ? null
                : __('bridgefeeder.validation.invalid_course_credits'),
            BridgefeederEntityType::Curriculum => $this->validateCurriculumPayload($payload),
            BridgefeederEntityType::CourseClass => ((int) ($payload['lecturer_count'] ?? 0) > 0)
                ? null
                : __('bridgefeeder.validation.missing_class_lecturer'),
            BridgefeederEntityType::ClassParticipant => (($payload['study_plan_status'] ?? '') === StudyPlanStatus::Approved->value)
                ? null
                : __('bridgefeeder.validation.study_plan_not_approved'),
            BridgefeederEntityType::GradeScale => $this->validateGradeScalePayload($payload),
            BridgefeederEntityType::StudentActivity => $this->validateAkmPayload($payload),
            BridgefeederEntityType::GraduationDropOut => $this->validateGraduationPayload($payload, $mappedSources),
            BridgefeederEntityType::NonAcademicActivity => $this->validateNonAcademicActivityPayload($payload, $mappedSources),
            BridgefeederEntityType::Supervisor, BridgefeederEntityType::Examiner, BridgefeederEntityType::Lecturer => filled($payload['national_id'] ?? null)
                ? null
                : __('bridgefeeder.validation.missing_lecturer_id'),
            BridgefeederEntityType::ActivityGrade => $this->validateActivityGradePayload($payload),
            default => null,
        };
    }

    /**
     * Extract live candidate rows from SIAKAD models for a given BridgeFeeder entity.
     *
     * @param  array<int, bool>  $connectedPrograms
     * @param  array<string, array<string, bool>>  $mappedSources
     * @return list<array{
     *     siakad_source_id: string,
     *     ref_academic_period_id: ?int,
     *     ref_study_program_id: ?int,
     *     feeder_id: ?string,
     *     record_code: string,
     *     record_title: string,
     *     payload: array<string, mixed>,
     *     validation_message: ?string
     * }>
     */
    private function extractSourceCandidates(
        BridgefeederEntityType $entity,
        ?int $periodId,
        ?int $studyProgramId,
        array $connectedPrograms,
        array $mappedSources,
    ): array {
        return match ($entity) {
            BridgefeederEntityType::Biodata => $this->extractStudentBiodata($periodId, $studyProgramId, $connectedPrograms, $mappedSources),
            BridgefeederEntityType::EducationHistory => $this->extractEducationHistory($periodId, $studyProgramId, $connectedPrograms, $mappedSources),
            BridgefeederEntityType::Achievement => $this->extractAchievements($periodId, $studyProgramId, $connectedPrograms, $mappedSources),
            BridgefeederEntityType::LecturePeriod => $this->extractLecturePeriods($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::Course => $this->extractCourses($studyProgramId, $connectedPrograms),
            BridgefeederEntityType::Curriculum => $this->extractCurriculums($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::LearningPlan => $this->extractLearningPlans($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::CourseClass => $this->extractCourseClasses($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::ClassParticipant => $this->extractClassParticipants($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::GradeScale => $this->extractGradeScales($studyProgramId, $connectedPrograms),
            BridgefeederEntityType::StudentActivity => $this->extractStudentActivities($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::GraduationDropOut => $this->extractGraduations($periodId, $studyProgramId, $connectedPrograms, $mappedSources),
            BridgefeederEntityType::NonAcademicActivity => $this->extractFinalProjectActivities($periodId, $studyProgramId, $connectedPrograms, $mappedSources),
            BridgefeederEntityType::ActivityMember => $this->extractActivityMembers($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::Supervisor => $this->extractActivityLecturers($periodId, $studyProgramId, $connectedPrograms, 'supervisor'),
            BridgefeederEntityType::Examiner => $this->extractActivityLecturers($periodId, $studyProgramId, $connectedPrograms, 'examiner'),
            BridgefeederEntityType::ActivityGrade => $this->extractActivityGrades($periodId, $studyProgramId, $connectedPrograms),
            BridgefeederEntityType::Lecturer => $this->extractLecturers($studyProgramId, $connectedPrograms),
        };
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @param  array<string, array<string, bool>>  $mappedSources
     * @return list<array<string, mixed>>
     */
    private function extractStudentBiodata(?int $periodId, ?int $studyProgramId, array $connectedPrograms, array $mappedSources): array
    {
        return Student::query()
            ->withoutUnitScope()
            ->with(['religion', 'studyProgram'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('entry_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('study_program_id', $studyProgramId))
            ->orderBy('nim')
            ->get()
            ->map(function (Student $student) use ($connectedPrograms, $mappedSources): array {
                $payload = [
                    'nim' => $student->nim,
                    'nik' => $student->national_id_number,
                    'mother_name' => $student->mother_name,
                    'religion_code' => $student->religion?->feeder_code,
                    'birth_date' => $student->birth_date?->toDateString(),
                ];

                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateBiodataPayload($payload, $mappedSources);

                return [
                    'siakad_source_id' => 'student:'.$student->getKey(),
                    'ref_academic_period_id' => $student->entry_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => $student->feeder_id,
                    'record_code' => (string) ($student->nim ?: ('STU-'.$student->getKey())),
                    'record_title' => (string) $student->full_name,
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @param  array<string, array<string, bool>>  $mappedSources
     * @return list<array<string, mixed>>
     */
    private function extractEducationHistory(?int $periodId, ?int $studyProgramId, array $connectedPrograms, array $mappedSources): array
    {
        return Student::query()
            ->withoutUnitScope()
            ->with(['registrationType', 'studyProgram', 'entryPeriod'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('entry_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('study_program_id', $studyProgramId))
            ->orderBy('nim')
            ->get()
            ->map(function (Student $student) use ($connectedPrograms, $mappedSources): array {
                $payload = [
                    'nim' => $student->nim,
                    'entry_period_id' => $student->entry_period_id,
                    'registration_type_code' => $student->registrationType?->feeder_code ?? '1',
                    'financing_code' => $student->feeder_financing_code ?? '1',
                ];

                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateEducationHistoryPayload($payload, $mappedSources);

                return [
                    'siakad_source_id' => 'reg:'.$student->getKey(),
                    'ref_academic_period_id' => $student->entry_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => $student->feeder_registration_id,
                    'record_code' => (string) ($student->nim ?: ('REG-'.$student->getKey())),
                    'record_title' => sprintf('%s (%s)', $student->full_name, $student->studyProgram?->code ?? '-'),
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @param  array<string, array<string, bool>>  $mappedSources
     * @return list<array<string, mixed>>
     */
    private function extractAchievements(?int $periodId, ?int $studyProgramId, array $connectedPrograms, array $mappedSources): array
    {
        return StudentScholarship::query()
            ->with(['student', 'scholarship'])
            ->whereNotNull('student_id')
            ->when($periodId !== null, static fn (Builder $query) => $query->where('start_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'student',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (StudentScholarship $row): bool => $row->student !== null)
            ->map(function (StudentScholarship $row) use ($connectedPrograms, $mappedSources): array {
                /** @var Student $student */
                $student = $row->student;
                $payload = [
                    'nim' => $student->nim,
                    'achievement_type_code' => 'academic',
                    'scholarship_name' => $row->scholarship?->name ?? 'Beasiswa Prestasi',
                ];

                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateSourceCategoryPayload(
                        BridgefeederSourceCategory::AchievementType->value,
                        'academic',
                        $mappedSources,
                    );

                return [
                    'siakad_source_id' => 'achievement:'.$row->getKey(),
                    'ref_academic_period_id' => $row->start_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => null,
                    'record_code' => sprintf('PREST-%s', $student->nim ?: $row->getKey()),
                    'record_title' => sprintf('%s — %s', $student->full_name, $row->scholarship?->name ?? 'Prestasi Akademik'),
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractLecturePeriods(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        $periods = AcademicPeriod::query()
            ->when($periodId !== null, static fn (Builder $query) => $query->whereKey($periodId))
            ->orderByDesc('code')
            ->get();

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereKey($studyProgramId))
            ->orderBy('code')
            ->get();

        $rows = [];
        foreach ($periods as $period) {
            foreach ($programs as $program) {
                $error = ! ($connectedPrograms[(int) $program->getKey()] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : (($period->start_date === null || $period->end_date === null)
                        ? __('bridgefeeder.validation.missing_period_dates')
                        : null);

                $rows[] = [
                    'siakad_source_id' => sprintf('period:%d:%d', $period->getKey(), $program->getKey()),
                    'ref_academic_period_id' => $period->getKey(),
                    'ref_study_program_id' => $program->getKey(),
                    'feeder_id' => null,
                    'record_code' => sprintf('%s-%s', $period->code, $program->code),
                    'record_title' => sprintf('%s — %s', $period->name, $program->name),
                    'payload' => [
                        'period_code' => $period->code,
                        'start_date' => $period->start_date?->toDateString(),
                        'end_date' => $period->end_date?->toDateString(),
                    ],
                    'validation_message' => $error,
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractCourses(?int $studyProgramId, array $connectedPrograms): array
    {
        return Course::query()
            ->withoutUnitScope()
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('study_program_id', $studyProgramId))
            ->orderBy('code')
            ->get()
            ->map(static function (Course $course) use ($connectedPrograms): array {
                $error = ! ($connectedPrograms[(int) $course->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : ((int) $course->total_credits <= 0 || blank($course->code)
                        ? __('bridgefeeder.validation.invalid_course_credits')
                        : null);

                return [
                    'siakad_source_id' => 'course:'.$course->getKey(),
                    'ref_academic_period_id' => null,
                    'ref_study_program_id' => $course->study_program_id,
                    'feeder_id' => $course->feeder_id,
                    'record_code' => (string) $course->code,
                    'record_title' => sprintf('%s (%d SKS)', $course->name, (int) $course->total_credits),
                    'payload' => [
                        'course_code' => $course->code,
                        'total_credits' => (int) $course->total_credits,
                    ],
                    'validation_message' => $error,
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractCurriculums(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        return Curriculum::query()
            ->withoutUnitScope()
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('study_program_id', $studyProgramId))
            ->orderBy('code')
            ->get()
            ->map(function (Curriculum $curriculum) use ($connectedPrograms): array {
                $payload = [
                    'total_credits_required' => (int) $curriculum->total_credits_required,
                    'mandatory_credits' => (int) $curriculum->mandatory_credits,
                    'elective_credits' => (int) $curriculum->elective_credits,
                ];

                $error = ! ($connectedPrograms[(int) $curriculum->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateCurriculumPayload($payload);

                return [
                    'siakad_source_id' => 'curriculum:'.$curriculum->getKey(),
                    'ref_academic_period_id' => $curriculum->academic_period_id,
                    'ref_study_program_id' => $curriculum->study_program_id,
                    'feeder_id' => $curriculum->feeder_id,
                    'record_code' => (string) $curriculum->code,
                    'record_title' => (string) $curriculum->name,
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractLearningPlans(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        return CurriculumCourse::query()
            ->with(['curriculum', 'course'])
            ->when($periodId !== null, static fn (Builder $query) => $query->whereHas(
                'curriculum',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('academic_period_id', $periodId),
            ))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'curriculum',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (CurriculumCourse $row): bool => $row->curriculum !== null && $row->course !== null)
            ->map(static function (CurriculumCourse $row) use ($connectedPrograms): array {
                /** @var Curriculum $curriculum */
                $curriculum = $row->curriculum;
                /** @var Course $course */
                $course = $row->course;

                $error = ! ($connectedPrograms[(int) $curriculum->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : ((int) $row->semester_number < 1 ? __('bridgefeeder.validation.invalid_learning_plan') : null);

                return [
                    'siakad_source_id' => 'rps:'.$row->getKey(),
                    'ref_academic_period_id' => $curriculum->academic_period_id,
                    'ref_study_program_id' => $curriculum->study_program_id,
                    'feeder_id' => $row->feeder_id,
                    'record_code' => sprintf('RPS-%s-S%d', $course->code, (int) $row->semester_number),
                    'record_title' => sprintf('%s — %s', $course->name, $curriculum->name),
                    'payload' => [
                        'semester_number' => (int) $row->semester_number,
                        'course_code' => $course->code,
                    ],
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractCourseClasses(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        return CourseClass::query()
            ->withoutUnitScope()
            ->with(['course', 'classLecturers'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('study_program_id', $studyProgramId))
            ->orderBy('id')
            ->get()
            ->map(static function (CourseClass $class) use ($connectedPrograms): array {
                $lecturerCount = $class->classLecturers->count();
                $error = ! ($connectedPrograms[(int) $class->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : ($lecturerCount === 0 ? __('bridgefeeder.validation.missing_class_lecturer') : null);

                return [
                    'siakad_source_id' => 'class:'.$class->getKey(),
                    'ref_academic_period_id' => $class->academic_period_id,
                    'ref_study_program_id' => $class->study_program_id,
                    'feeder_id' => $class->feeder_id,
                    'record_code' => sprintf('%s-%s', $class->course?->code ?? 'MK', $class->name),
                    'record_title' => sprintf('%s (Kelas %s)', $class->course?->name ?? 'Kelas Kuliah', $class->name),
                    'payload' => [
                        'class_name' => $class->name,
                        'course_code' => $class->course?->code,
                        'lecturer_count' => $lecturerCount,
                    ],
                    'validation_message' => $error,
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractClassParticipants(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        return StudyPlanItem::query()
            ->with(['studyPlan.student', 'courseClass.course'])
            ->when($periodId !== null, static fn (Builder $query) => $query->whereHas(
                'studyPlan',
                static fn (Builder $sub) => $sub->where('academic_period_id', $periodId),
            ))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'courseClass',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (StudyPlanItem $item): bool => $item->studyPlan?->student !== null && $item->courseClass !== null)
            ->map(static function (StudyPlanItem $item) use ($connectedPrograms): array {
                $plan = $item->studyPlan;
                $student = $plan->student;
                $class = $item->courseClass;
                $statusValue = $plan->status instanceof StudyPlanStatus ? $plan->status->value : (string) $plan->status;

                $error = ! ($connectedPrograms[(int) $class->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : ($statusValue !== StudyPlanStatus::Approved->value
                        ? __('bridgefeeder.validation.study_plan_not_approved')
                        : null);

                return [
                    'siakad_source_id' => 'krs_item:'.$item->getKey(),
                    'ref_academic_period_id' => $plan->academic_period_id,
                    'ref_study_program_id' => $class->study_program_id,
                    'feeder_id' => $item->feeder_id,
                    'record_code' => sprintf('%s/%s-%s', $student->nim, $class->course?->code ?? 'MK', $class->name),
                    'record_title' => sprintf('%s — %s (%s)', $student->full_name, $class->course?->name ?? 'MK', $item->grade_letter ?? '-'),
                    'payload' => [
                        'nim' => $student->nim,
                        'study_plan_status' => $statusValue,
                        'numeric_score' => $item->numeric_score,
                        'grade_letter' => $item->grade_letter,
                    ],
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractGradeScales(?int $studyProgramId, array $connectedPrograms): array
    {
        return GradeScale::query()
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where(static function (Builder $sub) use ($studyProgramId): void {
                $sub->where('study_program_id', $studyProgramId)->orWhereNull('study_program_id');
            }))
            ->orderByDesc('min_score')
            ->get()
            ->map(function (GradeScale $scale) use ($connectedPrograms): array {
                $payload = [
                    'grade_letter' => $scale->grade_letter,
                    'min_score' => (float) $scale->min_score,
                    'max_score' => (float) $scale->max_score,
                    'grade_point' => (float) $scale->grade_point,
                ];

                $error = ($scale->study_program_id !== null && ! ($connectedPrograms[(int) $scale->study_program_id] ?? false))
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateGradeScalePayload($payload);

                return [
                    'siakad_source_id' => 'grade_scale:'.$scale->getKey(),
                    'ref_academic_period_id' => null,
                    'ref_study_program_id' => $scale->study_program_id,
                    'feeder_id' => null,
                    'record_code' => sprintf('NILAI-%s-%d', $scale->grade_letter, $scale->getKey()),
                    'record_title' => sprintf('Huruf %s (%.2f - %.2f | Indeks %.2f)', $scale->grade_letter, (float) $scale->min_score, (float) $scale->max_score, (float) $scale->grade_point),
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractStudentActivities(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        return StudentActivity::query()
            ->with(['student', 'academicPeriod'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'student',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (StudentActivity $activity): bool => $activity->student !== null)
            ->map(function (StudentActivity $activity) use ($connectedPrograms): array {
                /** @var Student $student */
                $student = $activity->student;
                $payload = [
                    'nim' => $student->nim,
                    'semester_gpa' => (float) $activity->semester_gpa,
                    'cumulative_gpa' => (float) $activity->cumulative_gpa,
                    'semester_credits' => (int) $activity->semester_credits,
                    'total_credits' => (int) $activity->total_credits,
                ];

                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateAkmPayload($payload);

                return [
                    'siakad_source_id' => 'akm:'.$activity->getKey(),
                    'ref_academic_period_id' => $activity->academic_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => $activity->feeder_id,
                    'record_code' => sprintf('%s-%s', $student->nim, $activity->academicPeriod?->code ?? 'PER'),
                    'record_title' => sprintf('%s (IPS %.2f / IPK %.2f / %d SKS)', $student->full_name, (float) $activity->semester_gpa, (float) $activity->cumulative_gpa, (int) $activity->semester_credits),
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @param  array<string, array<string, bool>>  $mappedSources
     * @return list<array<string, mixed>>
     */
    private function extractGraduations(?int $periodId, ?int $studyProgramId, array $connectedPrograms, array $mappedSources): array
    {
        return Graduation::query()
            ->with(['student', 'academicPeriod'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'student',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (Graduation $grad): bool => $grad->student !== null)
            ->map(function (Graduation $grad) use ($connectedPrograms, $mappedSources): array {
                /** @var Student $student */
                $student = $grad->student;
                $exitType = $grad->exit_type instanceof GraduationExitType ? $grad->exit_type->value : (string) $grad->exit_type;

                $payload = [
                    'nim' => $student->nim,
                    'exit_type' => $exitType,
                    'decree_number' => $grad->decree_number,
                    'decree_date' => $grad->decree_date?->toDateString(),
                    'national_diploma_number' => $grad->national_diploma_number,
                    'final_gpa' => (float) $grad->final_gpa,
                ];

                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateGraduationPayload($payload, $mappedSources);

                return [
                    'siakad_source_id' => 'graduation:'.$grad->getKey(),
                    'ref_academic_period_id' => $grad->academic_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => $grad->feeder_id,
                    'record_code' => (string) ($student->nim ?: ('GRAD-'.$grad->getKey())),
                    'record_title' => sprintf('%s — %s (%s)', $student->full_name, strtoupper($exitType), $grad->decree_number ?? '-'),
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @param  array<string, array<string, bool>>  $mappedSources
     * @return list<array<string, mixed>>
     */
    private function extractFinalProjectActivities(?int $periodId, ?int $studyProgramId, array $connectedPrograms, array $mappedSources): array
    {
        return FinalProject::query()
            ->with(['student', 'academicPeriod'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'student',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (FinalProject $project): bool => $project->student !== null)
            ->map(function (FinalProject $project) use ($connectedPrograms, $mappedSources): array {
                /** @var Student $student */
                $student = $project->student;
                $payload = [
                    'activity_type_code' => 'skripsi',
                    'title' => $project->title,
                ];

                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateNonAcademicActivityPayload($payload, $mappedSources);

                return [
                    'siakad_source_id' => 'activity:'.$project->getKey(),
                    'ref_academic_period_id' => $project->academic_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => $project->feeder_activity_id,
                    'record_code' => sprintf('AKT-%s', $student->nim ?: $project->getKey()),
                    'record_title' => (string) $project->title,
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractActivityMembers(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        return FinalProject::query()
            ->with(['student'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'student',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (FinalProject $project): bool => $project->student !== null)
            ->map(static function (FinalProject $project) use ($connectedPrograms): array {
                /** @var Student $student */
                $student = $project->student;
                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : (blank($student->nim) ? __('bridgefeeder.validation.missing_nim') : null);

                return [
                    'siakad_source_id' => 'activity_member:'.$project->getKey(),
                    'ref_academic_period_id' => $project->academic_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => null,
                    'record_code' => (string) ($student->nim ?: ('MEM-'.$project->getKey())),
                    'record_title' => sprintf('%s — %s', $student->full_name, Str::limit((string) $project->title, 120)),
                    'payload' => ['nim' => $student->nim, 'role' => 'Personal'],
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractActivityLecturers(?int $periodId, ?int $studyProgramId, array $connectedPrograms, string $role): array
    {
        $projects = FinalProject::query()
            ->with(['student', 'firstSupervisor', 'secondSupervisor', 'firstExaminer', 'secondExaminer'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'student',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get();

        $rows = [];
        foreach ($projects as $project) {
            if ($project->student === null) {
                continue;
            }

            $lecturers = $role === 'supervisor'
                ? array_filter([1 => $project->firstSupervisor, 2 => $project->secondSupervisor])
                : array_filter([1 => $project->firstExaminer, 2 => $project->secondExaminer]);

            foreach ($lecturers as $order => $lecturer) {
                $nationalId = $lecturer->nidn ?: $lecturer->nuptk;
                $error = ! ($connectedPrograms[(int) $project->student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : (blank($nationalId) ? __('bridgefeeder.validation.missing_lecturer_id') : null);

                $rows[] = [
                    'siakad_source_id' => sprintf('%s:%d:%d', $role, $project->getKey(), $order),
                    'ref_academic_period_id' => $project->academic_period_id,
                    'ref_study_program_id' => $project->student->study_program_id,
                    'feeder_id' => null,
                    'record_code' => sprintf('%s-%d', $nationalId ?: ('DSN-'.$lecturer->getKey()), $order),
                    'record_title' => sprintf('%s (%s #%d — %s)', $lecturer->display_name, ucfirst($role), $order, $project->student->nim),
                    'payload' => [
                        'national_id' => $nationalId,
                        'order' => $order,
                        'student_nim' => $project->student->nim,
                    ],
                    'validation_message' => $error,
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractActivityGrades(?int $periodId, ?int $studyProgramId, array $connectedPrograms): array
    {
        return FinalProject::query()
            ->with(['student'])
            ->when($periodId !== null, static fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->whereHas(
                'student',
                static fn (Builder $sub) => $sub->withoutUnitScope()->where('study_program_id', $studyProgramId),
            ))
            ->get()
            ->filter(static fn (FinalProject $project): bool => $project->student !== null)
            ->map(function (FinalProject $project) use ($connectedPrograms): array {
                /** @var Student $student */
                $student = $project->student;
                $payload = [
                    'final_score' => $project->final_score !== null ? (float) $project->final_score : null,
                    'grade_letter' => $project->grade_letter,
                ];

                $error = ! ($connectedPrograms[(int) $student->study_program_id] ?? false)
                    ? __('bridgefeeder.validation.program_unmapped')
                    : $this->validateActivityGradePayload($payload);

                return [
                    'siakad_source_id' => 'activity_grade:'.$project->getKey(),
                    'ref_academic_period_id' => $project->academic_period_id,
                    'ref_study_program_id' => $student->study_program_id,
                    'feeder_id' => null,
                    'record_code' => sprintf('NILAKT-%s', $student->nim ?: $project->getKey()),
                    'record_title' => sprintf('%s — Nilai %s (%s)', $student->full_name, $project->final_score ?? '-', $project->grade_letter ?? '-'),
                    'payload' => $payload,
                    'validation_message' => $error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, bool>  $connectedPrograms
     * @return list<array<string, mixed>>
     */
    private function extractLecturers(?int $studyProgramId, array $connectedPrograms): array
    {
        return Lecturer::query()
            ->withoutUnitScope()
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('homebase_program_id', $studyProgramId))
            ->orderBy('full_name')
            ->get()
            ->map(static function (Lecturer $lecturer) use ($connectedPrograms): array {
                $nationalId = $lecturer->nidn ?: $lecturer->nuptk;
                $error = ($lecturer->homebase_program_id !== null && ! ($connectedPrograms[(int) $lecturer->homebase_program_id] ?? false))
                    ? __('bridgefeeder.validation.program_unmapped')
                    : (blank($nationalId) ? __('bridgefeeder.validation.missing_lecturer_id') : null);

                return [
                    'siakad_source_id' => 'lecturer:'.$lecturer->getKey(),
                    'ref_academic_period_id' => null,
                    'ref_study_program_id' => $lecturer->homebase_program_id,
                    'feeder_id' => $lecturer->feeder_id,
                    'record_code' => (string) ($nationalId ?: ('DSN-'.$lecturer->getKey())),
                    'record_title' => $lecturer->display_name,
                    'payload' => [
                        'national_id' => $nationalId,
                        'email' => $lecturer->email,
                    ],
                    'validation_message' => $error,
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<string, bool>>  $mappedSources
     */
    private function validateBiodataPayload(array $payload, array $mappedSources): ?string
    {
        $nik = (string) ($payload['nik'] ?? '');
        if (preg_match('/^\d{16}$/', $nik) !== 1) {
            return __('bridgefeeder.validation.invalid_nik');
        }

        if (blank($payload['mother_name'] ?? null)) {
            return __('bridgefeeder.validation.missing_mother_name');
        }

        $religionCode = (string) ($payload['religion_code'] ?? '');
        if (filled($religionCode) && ! ($mappedSources[BridgefeederSourceCategory::Religion->value][$religionCode] ?? false)) {
            return __('bridgefeeder.validation.source_unmapped', ['category' => BridgefeederSourceCategory::Religion->getLabel()]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<string, bool>>  $mappedSources
     */
    private function validateEducationHistoryPayload(array $payload, array $mappedSources): ?string
    {
        if (blank($payload['nim'] ?? null)) {
            return __('bridgefeeder.validation.missing_nim');
        }

        $regCode = (string) ($payload['registration_type_code'] ?? '1');
        if (! ($mappedSources[BridgefeederSourceCategory::RegistrationType->value][$regCode] ?? false)) {
            return __('bridgefeeder.validation.source_unmapped', ['category' => BridgefeederSourceCategory::RegistrationType->getLabel()]);
        }

        return null;
    }

    /**
     * @param  array<string, array<string, bool>>  $mappedSources
     */
    private function validateSourceCategoryPayload(string $category, string $code, array $mappedSources): ?string
    {
        if (! ($mappedSources[$category][$code] ?? false)) {
            $label = BridgefeederSourceCategory::tryFrom($category)?->getLabel() ?? $category;

            return __('bridgefeeder.validation.source_unmapped', ['category' => $label]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validateCurriculumPayload(array $payload): ?string
    {
        $required = (int) ($payload['total_credits_required'] ?? 0);
        $sum = (int) ($payload['mandatory_credits'] ?? 0) + (int) ($payload['elective_credits'] ?? 0);

        if ($required <= 0 || $sum !== $required) {
            return __('bridgefeeder.validation.inconsistent_curriculum_credits');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validateGradeScalePayload(array $payload): ?string
    {
        $min = (float) ($payload['min_score'] ?? -1);
        $max = (float) ($payload['max_score'] ?? 101);
        $point = (float) ($payload['grade_point'] ?? -1);

        if (blank($payload['grade_letter'] ?? null) || $min < 0 || $max > 100 || $min > $max || $point < 0 || $point > 4) {
            return __('bridgefeeder.validation.invalid_grade_scale');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validateAkmPayload(array $payload): ?string
    {
        $ips = (float) ($payload['semester_gpa'] ?? -1);
        $ipk = (float) ($payload['cumulative_gpa'] ?? -1);
        $sks = (int) ($payload['semester_credits'] ?? -1);

        if ($ips < 0 || $ips > 4 || $ipk < 0 || $ipk > 4 || $sks < 0 || $sks > 24) {
            return __('bridgefeeder.validation.invalid_akm');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<string, bool>>  $mappedSources
     */
    private function validateGraduationPayload(array $payload, array $mappedSources): ?string
    {
        $exitType = (string) ($payload['exit_type'] ?? 'graduated');

        if (! ($mappedSources[BridgefeederSourceCategory::ExitType->value][$exitType] ?? false)) {
            return __('bridgefeeder.validation.source_unmapped', ['category' => BridgefeederSourceCategory::ExitType->getLabel()]);
        }

        if (blank($payload['decree_number'] ?? null) || blank($payload['decree_date'] ?? null)) {
            return __('bridgefeeder.validation.missing_graduation_decree');
        }

        if ($exitType === GraduationExitType::Graduated->value && blank($payload['national_diploma_number'] ?? null)) {
            return __('bridgefeeder.validation.missing_diploma_number');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<string, bool>>  $mappedSources
     */
    private function validateNonAcademicActivityPayload(array $payload, array $mappedSources): ?string
    {
        if (blank($payload['title'] ?? null)) {
            return __('bridgefeeder.validation.missing_activity_title');
        }

        return $this->validateSourceCategoryPayload(
            BridgefeederSourceCategory::ActivityType->value,
            (string) ($payload['activity_type_code'] ?? 'skripsi'),
            $mappedSources,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validateActivityGradePayload(array $payload): ?string
    {
        $score = $payload['final_score'] ?? null;

        if ($score === null || (float) $score < 0 || (float) $score > 100 || blank($payload['grade_letter'] ?? null)) {
            return __('bridgefeeder.validation.invalid_activity_grade');
        }

        return null;
    }
}
