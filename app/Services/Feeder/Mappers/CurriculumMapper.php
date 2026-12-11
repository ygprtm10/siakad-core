<?php

namespace App\Services\Feeder\Mappers;

use App\Models\Academic\Curriculum;

/**
 * Maps local Curriculum records to/from Neo Feeder InsertKurikulum / UpdateKurikulum payloads.
 */
class CurriculumMapper
{
    /**
     * Transform a local Curriculum model into Neo Feeder curriculum attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(Curriculum $curriculum): array
    {
        $curriculum->loadMissing(['studyProgram', 'academicPeriod']);

        $periodCode = trim((string) ($curriculum->academicPeriod?->feeder_id ?: $curriculum->academicPeriod?->code ?: ''));

        return [
            'nama_kurikulum' => trim((string) $curriculum->name),
            'id_prodi' => (string) ($curriculum->studyProgram?->feeder_id ?? ''),
            'id_semester' => $periodCode,
            'jumlah_sks_lulus' => (int) $curriculum->total_credits_required,
            'jumlah_sks_wajib' => (int) $curriculum->mandatory_credits,
            'jumlah_sks_pilihan' => (int) $curriculum->elective_credits,
        ];
    }

    /**
     * Build the Neo Feeder key selector for UpdateKurikulum.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(Curriculum $curriculum): array
    {
        return [
            'id_kurikulum' => (string) $curriculum->feeder_id,
        ];
    }

    /**
     * Extract the curriculum UUID returned by Neo Feeder.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_kurikulum'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
