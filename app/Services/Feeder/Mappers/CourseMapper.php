<?php

namespace App\Services\Feeder\Mappers;

use App\Enums\CourseType;
use App\Models\Academic\Course;

/**
 * Maps local Course records to/from Neo Feeder InsertMataKuliah / UpdateMataKuliah payloads.
 */
class CourseMapper
{
    /**
     * Transform a local Course model into Neo Feeder course attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(Course $course): array
    {
        $course->loadMissing('studyProgram');

        $feederCourseType = match ($course->course_type) {
            CourseType::Mandatory => 'A',
            CourseType::Elective => 'B',
            CourseType::FinalProject => 'S',
            default => 'A',
        };

        return [
            'kode_mata_kuliah' => trim((string) $course->code),
            'nama_mata_kuliah' => trim((string) $course->name),
            'id_prodi' => (string) ($course->studyProgram?->feeder_id ?? ''),
            'id_jenis_mata_kuliah' => $feederCourseType,
            'sks_mata_kuliah' => (float) $course->total_credits,
            'sks_tatap_muka' => (float) $course->theory_credits,
            'sks_praktek' => (float) $course->practice_credits,
            'sks_praktek_lapangan' => 0.0,
            'sks_simulasi' => 0.0,
        ];
    }

    /**
     * Build the Neo Feeder key selector for UpdateMataKuliah.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(Course $course): array
    {
        return [
            'id_matkul' => (string) $course->feeder_id,
        ];
    }

    /**
     * Extract the course UUID returned by Neo Feeder.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_matkul'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
