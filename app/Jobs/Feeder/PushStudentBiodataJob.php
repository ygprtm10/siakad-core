<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\StudentBiodataMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Student Biodata records to Neo Feeder via InsertBiodataMahasiswa / UpdateBiodataMahasiswa.
 */
class PushStudentBiodataJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::StudentBiodata;
    }

    protected function modelClass(): string
    {
        return Student::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertBiodataMahasiswa';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $student = Student::query()
            ->withoutUnitScope()
            ->with(['religion', 'districtRegion'])
            ->find($recordId);

        if ($student === null) {
            throw new FeederException('Student record not found.', '900');
        }

        $mapper = app(StudentBiodataMapper::class);
        $recordPayload = $mapper->toFeederPayload($student);

        if (filled($student->feeder_id)) {
            $action = 'UpdateBiodataMahasiswa';
            $payload = [
                'key' => $mapper->toUpdateKey($student),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $student->forceFill(['feeder_synced_at' => now()])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertBiodataMahasiswa';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);

        $student->forceFill([
            'feeder_id' => $feederId ?? $student->feeder_id,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
