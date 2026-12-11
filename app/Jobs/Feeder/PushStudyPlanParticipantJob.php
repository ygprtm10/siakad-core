<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\StudyPlanItemMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes approved Study Plan (KRS) participants to Neo Feeder via InsertPesertaKelasKuliah.
 */
class PushStudyPlanParticipantJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::StudyPlanItem;
    }

    protected function modelClass(): string
    {
        return StudyPlanItem::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertPesertaKelasKuliah';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $item = StudyPlanItem::query()
            ->with(['studyPlan.student', 'courseClass'])
            ->find($recordId);

        if ($item === null) {
            throw new FeederException('Study plan item record not found.', '900');
        }

        $mapper = app(StudyPlanItemMapper::class);
        $action = 'InsertPesertaKelasKuliah';
        $payload = ['record' => $mapper->toEnrollmentPayload($item)];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);
        $syncedAt = now();

        $item->forceFill([
            'feeder_id' => $feederId ?? $item->feeder_id,
            'feeder_synced_at' => $syncedAt,
            'feeder_enrollment_synced_at' => $syncedAt,
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
