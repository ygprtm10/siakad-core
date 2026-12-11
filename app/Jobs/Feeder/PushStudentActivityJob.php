<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\StudentActivity;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\StudentActivityMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Student Semester Activities (AKM) to Neo Feeder via InsertPerkuliahanMahasiswa / UpdatePerkuliahanMahasiswa.
 */
class PushStudentActivityJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::StudentActivity;
    }

    protected function modelClass(): string
    {
        return StudentActivity::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertPerkuliahanMahasiswa';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $activity = StudentActivity::query()
            ->with(['student.studentScholarships.scholarship', 'student.studentScholarships.startPeriod', 'student.studentScholarships.endPeriod', 'academicPeriod'])
            ->find($recordId);

        if ($activity === null) {
            throw new FeederException('Student activity (AKM) record not found.', '900');
        }

        $financingCode = filled($activity->feeder_financing_code)
            ? trim((string) $activity->feeder_financing_code)
            : ($activity->student !== null
                ? $preFlightService->resolveEffectiveFinancingCode($activity->student, $activity->academicPeriod ?? $period)
                : null);

        $mapper = app(StudentActivityMapper::class);
        $recordPayload = $mapper->toFeederPayload($activity, $financingCode);

        if ($activity->feeder_synced_at !== null) {
            $action = 'UpdatePerkuliahanMahasiswa';
            $payload = [
                'key' => $mapper->toUpdateKey($activity),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $activity->forceFill([
                'feeder_financing_code' => $financingCode ?? $activity->feeder_financing_code,
                'feeder_synced_at' => now(),
            ])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertPerkuliahanMahasiswa';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);

        $activity->forceFill([
            'feeder_id' => $feederId ?? $activity->feeder_id,
            'feeder_financing_code' => $financingCode ?? $activity->feeder_financing_code,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
