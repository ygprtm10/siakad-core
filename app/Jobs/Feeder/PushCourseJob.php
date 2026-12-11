<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\Course;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\CourseMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Course master records to Neo Feeder via InsertMataKuliah / UpdateMataKuliah.
 */
class PushCourseJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::Course;
    }

    protected function modelClass(): string
    {
        return Course::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertMataKuliah';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $course = Course::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->find($recordId);

        if ($course === null) {
            throw new FeederException('Course record not found.', '900');
        }

        $mapper = app(CourseMapper::class);
        $recordPayload = $mapper->toFeederPayload($course);

        if (filled($course->feeder_id)) {
            $action = 'UpdateMataKuliah';
            $payload = [
                'key' => $mapper->toUpdateKey($course),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $course->forceFill(['feeder_synced_at' => now()])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertMataKuliah';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);

        $course->forceFill([
            'feeder_id' => $feederId ?? $course->feeder_id,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
