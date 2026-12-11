<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\ClassLecturer;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\ClassLecturerMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Course Class Lecturer assignments to Neo Feeder via InsertDosenPengajarKelasKuliah.
 */
class PushClassLecturerJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::ClassLecturer;
    }

    protected function modelClass(): string
    {
        return ClassLecturer::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertDosenPengajarKelasKuliah';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $classLecturer = ClassLecturer::query()
            ->with(['courseClass', 'lecturer'])
            ->find($recordId);

        if ($classLecturer === null) {
            throw new FeederException('Class lecturer assignment record not found.', '900');
        }

        $mapper = app(ClassLecturerMapper::class);
        $recordPayload = $mapper->toFeederPayload($classLecturer);

        if (filled($classLecturer->feeder_id)) {
            $action = 'UpdateDosenPengajarKelasKuliah';
            $payload = [
                'key' => $mapper->toUpdateKey($classLecturer),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $classLecturer->forceFill(['feeder_synced_at' => now()])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertDosenPengajarKelasKuliah';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);

        $classLecturer->forceFill([
            'feeder_id' => $feederId ?? $classLecturer->feeder_id,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
