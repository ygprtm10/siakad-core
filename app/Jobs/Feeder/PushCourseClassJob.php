<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\CourseClass;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\CourseClassMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Course Class offerings to Neo Feeder via InsertKelasKuliah / UpdateKelasKuliah.
 */
class PushCourseClassJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::CourseClass;
    }

    protected function modelClass(): string
    {
        return CourseClass::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertKelasKuliah';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $courseClass = CourseClass::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'academicPeriod', 'course'])
            ->find($recordId);

        if ($courseClass === null) {
            throw new FeederException('Course class record not found.', '900');
        }

        $mapper = app(CourseClassMapper::class);
        $recordPayload = $mapper->toFeederPayload($courseClass);

        if (filled($courseClass->feeder_id)) {
            $action = 'UpdateKelasKuliah';
            $payload = [
                'key' => $mapper->toUpdateKey($courseClass),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $courseClass->forceFill(['feeder_synced_at' => now()])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertKelasKuliah';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);

        $courseClass->forceFill([
            'feeder_id' => $feederId ?? $courseClass->feeder_id,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
