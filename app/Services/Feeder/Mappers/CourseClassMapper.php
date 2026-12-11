<?php

namespace App\Services\Feeder\Mappers;

use App\Models\Academic\CourseClass;

/**
 * Maps local CourseClass records to/from Neo Feeder InsertKelasKuliah / UpdateKelasKuliah payloads.
 */
class CourseClassMapper
{
    /**
     * Transform a local CourseClass model into Neo Feeder class attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(CourseClass $courseClass): array
    {
        $courseClass->loadMissing(['studyProgram', 'academicPeriod', 'course']);

        $periodCode = trim((string) ($courseClass->academicPeriod?->feeder_id ?: $courseClass->academicPeriod?->code ?: ''));

        return [
            'id_prodi' => (string) ($courseClass->studyProgram?->feeder_id ?? ''),
            'id_semester' => $periodCode,
            'id_matkul' => (string) ($courseClass->course?->feeder_id ?? ''),
            'nama_kelas_kuliah' => trim((string) $courseClass->name),
            'bahasan' => '',
            'tanggal_mulai_efektif' => $courseClass->academicPeriod?->start_date?->format('Y-m-d') ?? '',
            'tanggal_akhir_efektif' => $courseClass->academicPeriod?->end_date?->format('Y-m-d') ?? '',
            'lingkup' => '1',
            'mode' => 'F',
        ];
    }

    /**
     * Build the Neo Feeder key selector for UpdateKelasKuliah.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(CourseClass $courseClass): array
    {
        return [
            'id_kelas_kuliah' => (string) $courseClass->feeder_id,
        ];
    }

    /**
     * Extract the course class UUID returned by Neo Feeder.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_kelas_kuliah'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
