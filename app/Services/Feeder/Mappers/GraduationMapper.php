<?php

namespace App\Services\Feeder\Mappers;

use App\Enums\GraduationExitType;
use App\Models\Academic\Graduation;

/**
 * Maps local Graduation / Drop-Out / Withdrawal records to/from Neo Feeder InsertMahasiswaLulusDO payloads.
 */
class GraduationMapper
{
    /**
     * Transform a local Graduation model into Neo Feeder InsertMahasiswaLulusDO record attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(Graduation $graduation): array
    {
        $graduation->loadMissing(['student', 'academicPeriod']);

        $periodCode = trim((string) ($graduation->academicPeriod?->feeder_id ?: $graduation->academicPeriod?->code ?: ''));

        $exitTypeCode = match ($graduation->exit_type) {
            GraduationExitType::Graduated => '1',
            GraduationExitType::DroppedOut => '3',
            GraduationExitType::Withdrawn => '4',
            default => '1',
        };

        $payload = [
            'id_registrasi_mahasiswa' => (string) ($graduation->student?->feeder_registration_id ?? ''),
            'id_jenis_keluar' => $exitTypeCode,
            'tanggal_keluar' => $graduation->graduation_date?->format('Y-m-d') ?? '',
            'id_periode_keluar' => $periodCode,
            'keterangan' => filled($graduation->notes) ? trim((string) $graduation->notes) : '',
            'nomor_sk_yudisium' => filled($graduation->decree_number) ? trim((string) $graduation->decree_number) : '',
            'tanggal_sk_yudisium' => $graduation->decree_date?->format('Y-m-d') ?? '',
        ];

        if ($graduation->exit_type === GraduationExitType::Graduated) {
            $payload['ipk'] = round((float) $graduation->final_gpa, 2);
            $payload['nomor_ijazah'] = filled($graduation->national_diploma_number)
                ? trim((string) $graduation->national_diploma_number)
                : '';
        }

        return $payload;
    }

    /**
     * Build the Neo Feeder record key selector for UpdateMahasiswaLulusDO.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(Graduation $graduation): array
    {
        $graduation->loadMissing('student');

        return [
            'id_registrasi_mahasiswa' => (string) ($graduation->student?->feeder_registration_id ?? ''),
        ];
    }

    /**
     * Extract the returned identifier from a Neo Feeder InsertMahasiswaLulusDO response.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_registrasi_mahasiswa'] ?? $data['id_mahasiswa_lulus_do'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
