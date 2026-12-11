<?php

namespace App\Services\Feeder\Mappers;

use App\Models\Academic\ClassLecturer;

/**
 * Maps local ClassLecturer records to/from Neo Feeder InsertDosenPengajarKelasKuliah payloads.
 */
class ClassLecturerMapper
{
    /**
     * Transform a local ClassLecturer pivot into Neo Feeder teaching assignment attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(ClassLecturer $classLecturer): array
    {
        $classLecturer->loadMissing(['courseClass', 'lecturer']);

        return [
            'id_registrasi_dosen' => (string) ($classLecturer->lecturer?->feeder_assignment_id ?? ''),
            'id_kelas_kuliah' => (string) ($classLecturer->courseClass?->feeder_id ?? ''),
            'sks_substansi_total' => (float) $classLecturer->credit_allocation,
            'rencana_minggu_pertemuan' => (int) $classLecturer->planned_meetings,
            'realisasi_minggu_pertemuan' => (int) $classLecturer->actual_meetings,
            'id_jenis_evaluasi' => '1',
        ];
    }

    /**
     * Build the Neo Feeder key selector for UpdateDosenPengajarKelasKuliah.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(ClassLecturer $classLecturer): array
    {
        return [
            'id_aktivitas_mengajar' => (string) $classLecturer->feeder_id,
        ];
    }

    /**
     * Extract the teaching activity UUID returned by Neo Feeder.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_aktivitas_mengajar'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
