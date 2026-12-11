<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\FeederSyncDirection;
use App\Exceptions\FeederException;
use App\Models\Feeder\FeederSyncBatch;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederErrorTranslator;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\NeoFeederClient;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Base queued job for pushing a chunk of reportable entities to Neo Feeder with per-row fault isolation.
 */
abstract class AbstractFeederPushJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Create a new push sync job instance.
     *
     * @param  list<int>|null  $recordIds  Null resolves ready IDs dynamically via Pre-Flight Check at execution time.
     */
    public function __construct(
        public readonly int $syncBatchId,
        public readonly ?array $recordIds = null,
        public readonly ?int $academicPeriodId = null,
    ) {}

    /**
     * Return the reportable FeederEntityType handled by this job.
     */
    abstract protected function entityType(): FeederEntityType;

    /**
     * Return the local Eloquent model class name associated with this job.
     *
     * @return class-string
     */
    abstract protected function modelClass(): string;

    /**
     * Push a single record ID to Neo Feeder and return sync metadata for logging.
     *
     * @return array{action: string, payload: array<string, mixed>, response: array<string, mixed>}
     */
    abstract protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array;

    /**
     * Execute the queued push job, isolating failures per record so remaining batch items continue processing.
     */
    public function handle(
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        FeederErrorTranslator $errorTranslator,
    ): void {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $syncBatch = FeederSyncBatch::query()->find($this->syncBatchId);

        if ($syncBatch !== null && $syncBatch->status === FeederBatchStatus::Queued) {
            $syncBatch->forceFill([
                'status' => FeederBatchStatus::Running,
                'started_at' => $syncBatch->started_at ?? now(),
            ])->save();
        }

        $period = $this->academicPeriodId !== null
            ? AcademicPeriod::query()->find($this->academicPeriodId)
            : null;

        $targetIds = $this->recordIds;

        if ($targetIds === null) {
            $report = $preFlightService->checkEntity($this->entityType(), $period);
            $targetIds = $report['ready_ids'];

            if ($syncBatch !== null) {
                $syncBatch->increment('total_records', count($targetIds));

                if ($report['blocked_count'] > 0) {
                    $syncBatch->increment('skipped_count', $report['blocked_count']);
                }
            }
        }

        $batchIdentifier = $this->batch()?->id ?? (string) $this->syncBatchId;

        foreach ($targetIds as $recordId) {
            $action = $this->defaultAction();
            $payload = [];

            try {
                $result = $this->syncRecord($recordId, $client, $preFlightService, $period);
                $action = $result['action'];
                $payload = $result['payload'];

                FeederSyncLog::query()->create([
                    'sync_batch_id' => $this->syncBatchId,
                    'batch_id' => $batchIdentifier,
                    'entity_type' => $this->entityType(),
                    'entity_id' => $recordId,
                    'local_model_type' => $this->modelClass(),
                    'action' => $action,
                    'direction' => FeederSyncDirection::Push,
                    'status' => FeederLogStatus::Success,
                    'raw_payload' => $payload,
                    'raw_response' => $result['response'],
                    'synced_at' => now(),
                ]);

                FeederSyncBatch::query()->whereKey($this->syncBatchId)->increment('success_count');
            } catch (Throwable $exception) {
                $errorCode = $exception instanceof FeederException ? $exception->feederErrorCode : '900';
                $rawResponse = $exception instanceof FeederException ? $exception->rawResponse : null;
                $rawPayload = $payload !== []
                    ? $payload
                    : ($exception instanceof FeederException ? $exception->requestPayload : null);
                $translated = $errorTranslator->translate($errorCode, $exception->getMessage());

                FeederSyncLog::query()->create([
                    'sync_batch_id' => $this->syncBatchId,
                    'batch_id' => $batchIdentifier,
                    'entity_type' => $this->entityType(),
                    'entity_id' => $recordId,
                    'local_model_type' => $this->modelClass(),
                    'action' => $action,
                    'direction' => FeederSyncDirection::Push,
                    'status' => FeederLogStatus::Failed,
                    'raw_payload' => $rawPayload,
                    'raw_response' => $rawResponse,
                    'error_code' => $translated['error_code'],
                    'raw_error_message' => $exception->getMessage(),
                    'translated_message_key' => $translated['translation_key'],
                    'translated_message' => $translated['message'],
                    'synced_at' => now(),
                ]);

                FeederSyncBatch::query()->whereKey($this->syncBatchId)->increment('failed_count');
            }
        }
    }

    /**
     * Default Neo Feeder action name used if an exception occurs before the API call returns.
     */
    abstract protected function defaultAction(): string;
}
