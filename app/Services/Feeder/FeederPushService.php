<?php

namespace App\Services\Feeder;

use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\FeederSyncDirection;
use App\Exceptions\FeederException;
use App\Jobs\Feeder\AbstractFeederPushJob;
use App\Jobs\Feeder\PushClassLecturerJob;
use App\Jobs\Feeder\PushCourseClassJob;
use App\Jobs\Feeder\PushCourseGradeJob;
use App\Jobs\Feeder\PushCourseJob;
use App\Jobs\Feeder\PushCurriculumCourseJob;
use App\Jobs\Feeder\PushCurriculumJob;
use App\Jobs\Feeder\PushGraduationJob;
use App\Jobs\Feeder\PushStudentActivityJob;
use App\Jobs\Feeder\PushStudentBiodataJob;
use App\Jobs\Feeder\PushStudentRegistrationJob;
use App\Jobs\Feeder\PushStudyPlanParticipantJob;
use App\Models\Feeder\FeederSyncBatch;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Bus;

/**
 * Orchestrates Pre-Flight validated Laravel Queue Bus::batch push synchronization to Neo Feeder PDDikti.
 */
class FeederPushService
{
    public function __construct(
        private readonly FeederPreFlightService $preFlightService,
        private readonly IntegrationSettings $settings,
    ) {}

    /**
     * Validate a single entity type with Pre-Flight Check and dispatch a Laravel Bus::batch for ready records.
     *
     * @param  list<int>|null  $onlyRecordIds
     */
    public function dispatchEntityPush(
        FeederEntityType $entityType,
        ?AcademicPeriod $period = null,
        ?User $actor = null,
        ?array $onlyRecordIds = null,
    ): FeederSyncBatch {
        $preFlight = $this->preFlightService->checkEntity($entityType, $period, $onlyRecordIds);
        $readyIds = $preFlight['ready_ids'];
        $blockedCount = $preFlight['blocked_count'];

        $syncBatch = FeederSyncBatch::query()->create([
            'academic_period_id' => $period?->id,
            'entity_type' => $entityType,
            'direction' => FeederSyncDirection::Push,
            'total_records' => count($readyIds),
            'skipped_count' => $blockedCount,
            'status' => $readyIds === []
                ? ($blockedCount > 0 ? FeederBatchStatus::PreFlightFailed : FeederBatchStatus::Completed)
                : FeederBatchStatus::Queued,
            'triggered_by' => $actor?->id,
            'started_at' => now(),
            'finished_at' => $readyIds === [] ? now() : null,
        ]);

        if ($readyIds === []) {
            return $syncBatch->refresh();
        }

        $chunkSize = max(1, (int) $this->settings->feeder_batch_chunk_size);
        $jobs = [];

        foreach (array_chunk($readyIds, $chunkSize) as $chunk) {
            $jobs[] = $this->makeJob($entityType, $syncBatch->id, $chunk, $period?->id);
        }

        $syncBatchId = $syncBatch->id;
        $laravelBatch = Bus::batch($jobs)
            ->name(sprintf('feeder-push:%s:%d', $entityType->value, $syncBatchId))
            ->allowFailures()
            ->finally(static function () use ($syncBatchId): void {
                FeederSyncBatch::finalizeBatch($syncBatchId);
            })
            ->dispatch();

        FeederSyncBatch::query()
            ->whereKey($syncBatchId)
            ->update(['laravel_batch_id' => $laravelBatch->id]);

        return $syncBatch->refresh();
    }

    /**
     * Dispatch a complete sequential 1-semester Neo Feeder push cycle (Stages 1-7) via Bus::batch chain.
     */
    public function dispatchSemesterCyclePush(AcademicPeriod $period, ?User $actor = null): FeederSyncBatch
    {
        $syncBatch = FeederSyncBatch::query()->create([
            'academic_period_id' => $period->id,
            'entity_type' => FeederEntityType::SemesterCycle,
            'direction' => FeederSyncDirection::Push,
            'total_records' => 0,
            'status' => FeederBatchStatus::Queued,
            'triggered_by' => $actor?->id,
            'started_at' => now(),
        ]);

        $chain = [];
        foreach (FeederEntityType::pushOrder() as $entityType) {
            $chain[] = $this->makeJob($entityType, $syncBatch->id, null, $period->id);
        }

        $syncBatchId = $syncBatch->id;
        $laravelBatch = Bus::batch([$chain])
            ->name(sprintf('feeder-semester-cycle:%s:%d', $period->code, $syncBatchId))
            ->allowFailures()
            ->finally(static function () use ($syncBatchId): void {
                FeederSyncBatch::finalizeBatch($syncBatchId);
            })
            ->dispatch();

        FeederSyncBatch::query()
            ->whereKey($syncBatchId)
            ->update(['laravel_batch_id' => $laravelBatch->id]);

        return $syncBatch->refresh();
    }

    /**
     * Dispatch a targeted retry Bus::batch containing only failed records from a previous sync batch.
     */
    public function retryFailedBatch(FeederSyncBatch $originalBatch, ?User $actor = null): FeederSyncBatch
    {
        $failedLogs = FeederSyncLog::query()
            ->where('sync_batch_id', $originalBatch->id)
            ->where('status', FeederLogStatus::Failed->value)
            ->whereNotNull('entity_id')
            ->get();

        if ($failedLogs->isEmpty()) {
            throw new FeederException(__('feeder.errors.no_failed_items_to_retry'));
        }

        $grouped = $failedLogs->groupBy(static fn (FeederSyncLog $log): string => $log->entity_type->value);
        $period = $originalBatch->academicPeriod;

        $syncBatch = FeederSyncBatch::query()->create([
            'academic_period_id' => $originalBatch->academic_period_id,
            'entity_type' => $originalBatch->entity_type,
            'direction' => FeederSyncDirection::Push,
            'total_records' => 0,
            'status' => FeederBatchStatus::Queued,
            'triggered_by' => $actor?->id,
            'started_at' => now(),
        ]);

        $chunkSize = max(1, (int) $this->settings->feeder_batch_chunk_size);
        $jobs = [];
        $totalReady = 0;
        $totalBlocked = 0;

        foreach (FeederEntityType::pushOrder() as $entityType) {
            if (! $grouped->has($entityType->value)) {
                continue;
            }

            $ids = $grouped->get($entityType->value)
                ->pluck('entity_id')
                ->filter()
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $preFlight = $this->preFlightService->checkEntity($entityType, $period, $ids);
            $totalReady += $preFlight['ready_count'];
            $totalBlocked += $preFlight['blocked_count'];

            foreach (array_chunk($preFlight['ready_ids'], $chunkSize) as $chunk) {
                $jobs[] = $this->makeJob($entityType, $syncBatch->id, $chunk, $originalBatch->academic_period_id);
            }
        }

        $syncBatch->forceFill([
            'total_records' => $totalReady,
            'skipped_count' => $totalBlocked,
        ])->save();

        if ($jobs === []) {
            $syncBatch->forceFill([
                'status' => $totalBlocked > 0 ? FeederBatchStatus::PreFlightFailed : FeederBatchStatus::Completed,
                'finished_at' => now(),
            ])->save();

            return $syncBatch->refresh();
        }

        $syncBatchId = $syncBatch->id;
        $laravelBatch = Bus::batch([$jobs])
            ->name(sprintf('feeder-retry:%d:%d', $originalBatch->id, $syncBatchId))
            ->allowFailures()
            ->finally(static function () use ($syncBatchId): void {
                FeederSyncBatch::finalizeBatch($syncBatchId);
            })
            ->dispatch();

        FeederSyncBatch::query()
            ->whereKey($syncBatchId)
            ->update(['laravel_batch_id' => $laravelBatch->id]);

        return $syncBatch->refresh();
    }

    /**
     * Instantiate the entity-specific Push Job for a given FeederEntityType.
     *
     * @param  list<int>|null  $recordIds
     */
    private function makeJob(
        FeederEntityType $entityType,
        int $syncBatchId,
        ?array $recordIds,
        ?int $academicPeriodId,
    ): AbstractFeederPushJob {
        return match ($entityType) {
            FeederEntityType::StudentBiodata => new PushStudentBiodataJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::StudentRegistration => new PushStudentRegistrationJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::Curriculum => new PushCurriculumJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::Course => new PushCourseJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::CurriculumCourse => new PushCurriculumCourseJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::CourseClass => new PushCourseClassJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::ClassLecturer => new PushClassLecturerJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::StudyPlanItem => new PushStudyPlanParticipantJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::CourseGrade => new PushCourseGradeJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::StudentActivity => new PushStudentActivityJob($syncBatchId, $recordIds, $academicPeriodId),
            FeederEntityType::Graduation => new PushGraduationJob($syncBatchId, $recordIds, $academicPeriodId),
            default => throw new FeederException(sprintf('Entity type [%s] does not support push synchronization.', $entityType->value)),
        };
    }
}
