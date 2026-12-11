<?php

namespace App\Services\Feeder\Mappers;

use App\Models\Academic\CurriculumCourse;

/**
 * Maps local CurriculumCourse pivot records to Neo Feeder InsertMatkulKurikulum payloads.
 */
class CurriculumCourseMapper
{
    /**
     * Transform a local CurriculumCourse record into Neo Feeder curriculum-course attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(CurriculumCourse $curriculumCourse): array
    {
        $curriculumCourse->loadMissing(['curriculum', 'course']);

        $course = $curriculumCourse->course;

        return [
            'id_kurikulum' => (string) ($curriculumCourse->curriculum?->feeder_id ?? ''),
            'id_matkul' => (string) ($course?->feeder_id ?? ''),
            'semester' => (int) $curriculumCourse->semester_number,
            'sks_mata_kuliah' => (float) ($course?->total_credits ?? 0),
            'sks_tatap_muka' => (float) ($course?->theory_credits ?? 0),
            'sks_praktek' => (float) ($course?->practice_credits ?? 0),
            'sks_praktek_lapangan' => 0.0,
            'sks_simulasi' => 0.0,
            'apakah_wajib' => $curriculumCourse->is_mandatory ? '1' : '0',
        ];
    }

    /**
     * Extract the identifier returned by Neo Feeder for curriculum-course insertion.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_matkul_kurikulum'] ?? $data['id_kurikulum'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
