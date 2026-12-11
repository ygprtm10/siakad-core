<?php

namespace App\Services\Feeder\Mappers;

use App\Models\Academic\StudyPlanItem;

/**
 * Maps local StudyPlanItem records to Neo Feeder InsertPesertaKelasKuliah and UpdateNilaiPerkuliahanKelas payloads.
 */
class StudyPlanItemMapper
{
    /**
     * Transform a local StudyPlanItem into Neo Feeder InsertPesertaKelasKuliah record attributes.
     *
     * @return array<string, string>
     */
    public function toEnrollmentPayload(StudyPlanItem $item): array
    {
        $item->loadMissing(['studyPlan.student', 'courseClass']);

        return [
            'id_kelas_kuliah' => (string) ($item->courseClass?->feeder_id ?? ''),
            'id_registrasi_mahasiswa' => (string) ($item->studyPlan?->student?->feeder_registration_id ?? ''),
        ];
    }

    /**
     * Build the composite key selector for Neo Feeder UpdateNilaiPerkuliahanKelas.
     *
     * @return array<string, string>
     */
    public function toGradeKey(StudyPlanItem $item): array
    {
        $item->loadMissing(['studyPlan.student', 'courseClass']);

        return [
            'id_kelas_kuliah' => (string) ($item->courseClass?->feeder_id ?? ''),
            'id_registrasi_mahasiswa' => (string) ($item->studyPlan?->student?->feeder_registration_id ?? ''),
        ];
    }

    /**
     * Transform a graded StudyPlanItem into Neo Feeder UpdateNilaiPerkuliahanKelas record attributes.
     *
     * @return array<string, mixed>
     */
    public function toGradePayload(StudyPlanItem $item): array
    {
        return [
            'nilai_angka' => round((float) ($item->numeric_score ?? 0), 2),
            'nilai_indeks' => round((float) ($item->grade_point ?? 0), 2),
            'nilai_huruf' => trim((string) ($item->grade_letter ?? '')),
        ];
    }

    /**
     * Extract an optional identifier returned by Neo Feeder when syncing class participation.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_peserta_kelas_kuliah'] ?? $data['id_kelas_kuliah'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
