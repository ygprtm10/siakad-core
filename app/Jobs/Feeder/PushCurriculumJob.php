<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\Curriculum;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\CurriculumMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Curriculum master records to Neo Feeder via InsertKurikulum / UpdateKurikulum.
 */
class PushCurriculumJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::Curriculum;
    }

    protected function modelClass(): string
    {
        return Curriculum::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertKurikulum';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $curriculum = Curriculum::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'academicPeriod'])
            ->find($recordId);

        if ($curriculum === null) {
            throw new FeederException('Curriculum record not found.', '900');
        }

        $mapper = app(CurriculumMapper::class);
        $recordPayload = $mapper->toFeederPayload($curriculum);

        if (filled($curriculum->feeder_id)) {
            $action = 'UpdateKurikulum';
            $payload = [
                'key' => $mapper->toUpdateKey($curriculum),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $curriculum->forceFill(['feeder_synced_at' => now()])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertKurikulum';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);

        $curriculum->forceFill([
            'feeder_id' => $feederId ?? $curriculum->feeder_id,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
