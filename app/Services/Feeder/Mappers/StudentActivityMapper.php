<?php

namespace App\Services\Feeder\Mappers;

use App\Enums\StudentActivityStatus;
use App\Models\Academic\StudentActivity;

/**
 * Maps local StudentActivity (AKM) records to/from Neo Feeder InsertPerkuliahanMahasiswa payloads.
 */
class StudentActivityMapper
{
    /**
     * Transform a local StudentActivity model into Neo Feeder AKM record attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(StudentActivity $activity, ?string $resolvedFinancingCode = null): array
    {
        $activity->loadMissing(['student', 'academicPeriod']);

        $periodCode = trim((string) ($activity->academicPeriod?->feeder_id ?: $activity->academicPeriod?->code ?: ''));

        $statusCode = match ($activity->status) {
            StudentActivityStatus::Active => 'A',
            StudentActivityStatus::Leave => 'C',
            StudentActivityStatus::Inactive => 'N',
            default => 'A',
        };

        $financingCode = trim((string) (
            $resolvedFinancingCode
            ?? $activity->feeder_financing_code
            ?? $activity->student?->feeder_financing_code
            ?? '1'
        ));

        return [
            'id_registrasi_mahasiswa' => (string) ($activity->student?->feeder_registration_id ?? ''),
            'id_semester' => $periodCode,
            'id_status_mahasiswa' => $statusCode,
            'ips' => round((float) $activity->semester_gpa, 2),
            'ipk' => round((float) $activity->cumulative_gpa, 2),
            'sks_semester' => (int) $activity->semester_credits,
            'total_sks' => (int) $activity->total_credits,
            'biaya_kuliah_smt' => round((float) $activity->tuition_fee, 2),
            'id_pembiayaan' => $financingCode,
        ];
    }

    /**
     * Build the composite key selector for UpdatePerkuliahanMahasiswa.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(StudentActivity $activity): array
    {
        $activity->loadMissing(['student', 'academicPeriod']);

        $periodCode = trim((string) ($activity->academicPeriod?->feeder_id ?: $activity->academicPeriod?->code ?: ''));

        return [
            'id_registrasi_mahasiswa' => (string) ($activity->student?->feeder_registration_id ?? ''),
            'id_semester' => $periodCode,
        ];
    }

    /**
     * Extract the AKM identifier returned by Neo Feeder.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_perkuliahan_mahasiswa'] ?? $data['id_registrasi_mahasiswa'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
