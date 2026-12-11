<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\Graduation;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\GraduationMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes approved Graduation / Drop-Out / Withdrawal records to Neo Feeder via InsertMahasiswaLulusDO / UpdateMahasiswaLulusDO.
 */
class PushGraduationJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::Graduation;
    }

    protected function modelClass(): string
    {
        return Graduation::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertMahasiswaLulusDO';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $graduation = Graduation::query()
            ->with(['student', 'academicPeriod'])
            ->find($recordId);

        if ($graduation === null) {
            throw new FeederException('Graduation record not found.', '900');
        }

        $mapper = app(GraduationMapper::class);
        $recordPayload = $mapper->toFeederPayload($graduation);

        if ($graduation->feeder_synced_at !== null) {
            $action = 'UpdateMahasiswaLulusDO';
            $payload = [
                'key' => $mapper->toUpdateKey($graduation),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $graduation->forceFill([
                'feeder_synced_at' => now(),
            ])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertMahasiswaLulusDO';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data) ?? $graduation->student?->feeder_registration_id;

        $graduation->forceFill([
            'feeder_id' => $feederId ?? $graduation->feeder_id,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
