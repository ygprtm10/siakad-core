<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\StudentRegistrationMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Student Registration / NIM records to Neo Feeder via InsertRiwayatPendidikanMahasiswa.
 */
class PushStudentRegistrationJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::StudentRegistration;
    }

    protected function modelClass(): string
    {
        return Student::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertRiwayatPendidikanMahasiswa';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $student = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'entryPeriod', 'registrationType', 'studentScholarships.scholarship', 'studentScholarships.startPeriod', 'studentScholarships.endPeriod'])
            ->find($recordId);

        if ($student === null) {
            throw new FeederException('Student record not found.', '900');
        }

        $financingCode = $preFlightService->resolveEffectiveFinancingCode($student, $period);
        $mapper = app(StudentRegistrationMapper::class);
        $recordPayload = $mapper->toFeederPayload($student, $financingCode);

        if (filled($student->feeder_registration_id)) {
            $action = 'UpdateRiwayatPendidikanMahasiswa';
            $payload = [
                'key' => $mapper->toUpdateKey($student),
                'record' => $recordPayload,
            ];
            $response = $client->post($action, $payload);

            $student->forceFill([
                'feeder_financing_code' => $financingCode ?? $student->feeder_financing_code,
                'feeder_synced_at' => now(),
            ])->save();

            return ['action' => $action, 'payload' => $payload, 'response' => $response];
        }

        $action = 'InsertRiwayatPendidikanMahasiswa';
        $payload = ['record' => $recordPayload];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $registrationId = $mapper->extractFeederId($data);

        $student->forceFill([
            'feeder_registration_id' => $registrationId ?? $student->feeder_registration_id,
            'feeder_financing_code' => $financingCode ?? $student->feeder_financing_code,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
