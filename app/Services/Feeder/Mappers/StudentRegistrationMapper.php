<?php

namespace App\Services\Feeder\Mappers;

use App\Models\Academic\Student;

/**
 * Maps local Student enrollment records to/from Neo Feeder InsertRiwayatPendidikanMahasiswa payloads.
 */
class StudentRegistrationMapper
{
    /**
     * Transform a local Student model into Neo Feeder registration history attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(Student $student, ?string $resolvedFinancingCode = null, float $entryFee = 0.0): array
    {
        $student->loadMissing(['studyProgram', 'entryPeriod', 'registrationType']);

        $periodCode = trim((string) ($student->entryPeriod?->feeder_id ?: $student->entryPeriod?->code ?: ''));
        $registrationDate = $student->entryPeriod?->start_date?->format('Y-m-d')
            ?? $student->created_at?->format('Y-m-d')
            ?? now()->format('Y-m-d');

        $financingCode = trim((string) ($resolvedFinancingCode ?? $student->feeder_financing_code ?? '1'));
        $registrationTypeCode = trim((string) ($student->registrationType?->feeder_code ?? '1'));

        return [
            'id_mahasiswa' => (string) $student->feeder_id,
            'nim' => trim((string) $student->nim),
            'id_jenis_daftar' => $registrationTypeCode,
            'id_jalur_daftar' => '12',
            'id_periode_masuk' => $periodCode,
            'tanggal_daftar' => $registrationDate,
            'id_prodi' => (string) ($student->studyProgram?->feeder_id ?? ''),
            'id_pembiayaan' => $financingCode,
            'biaya_masuk' => round($entryFee, 2),
        ];
    }

    /**
     * Build the Neo Feeder key selector for UpdateRiwayatPendidikanMahasiswa.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(Student $student): array
    {
        return [
            'id_registrasi_mahasiswa' => (string) $student->feeder_registration_id,
        ];
    }

    /**
     * Extract the student registration UUID returned by Neo Feeder.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_registrasi_mahasiswa'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
