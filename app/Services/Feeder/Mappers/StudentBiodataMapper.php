<?php

namespace App\Services\Feeder\Mappers;

use App\Enums\Gender;
use App\Models\Academic\Student;

/**
 * Maps local Student biodata records to/from Neo Feeder InsertBiodataMahasiswa / UpdateBiodataMahasiswa payloads.
 */
class StudentBiodataMapper
{
    /**
     * Transform a local Student model into Neo Feeder biodata record attributes.
     *
     * @return array<string, mixed>
     */
    public function toFeederPayload(Student $student): array
    {
        $student->loadMissing(['religion', 'districtRegion']);

        $genderCode = match ($student->gender) {
            Gender::Male => 'L',
            Gender::Female => 'P',
            default => 'L',
        };

        $regionId = trim((string) ($student->feeder_region_id ?: $student->districtRegion?->feeder_region_id ?: ''));
        $religionCode = (int) ($student->religion?->feeder_code ?? 1);

        return [
            'nama_mahasiswa' => trim((string) $student->full_name),
            'jenis_kelamin' => $genderCode,
            'tempat_lahir' => trim((string) ($student->birth_place ?? '')),
            'tanggal_lahir' => $student->birth_date?->format('Y-m-d') ?? '',
            'id_agama' => $religionCode,
            'nik' => trim((string) ($student->national_id_number ?? '')),
            'nisn' => trim((string) ($student->national_student_id ?? '')),
            'kewarganegaraan' => 'ID',
            'jalan' => trim((string) ($student->street_address ?? '')),
            'rt' => trim((string) ($student->rt ?? '')),
            'rw' => trim((string) ($student->rw ?? '')),
            'kelurahan' => trim((string) ($student->village ?? '-')),
            'kode_pos' => trim((string) ($student->postal_code ?? '')),
            'id_wilayah' => $regionId,
            'handphone' => trim((string) ($student->phone ?? '')),
            'email' => trim((string) ($student->email ?? '')),
            'penerima_kps' => '0',
            'nama_ibu_kandung' => trim((string) ($student->mother_name ?? '')),
            'id_kebutuhan_khusus_mahasiswa' => 0,
            'id_kebutuhan_khusus_ayah' => 0,
            'id_kebutuhan_khusus_ibu' => 0,
        ];
    }

    /**
     * Build the Neo Feeder primary key selector for UpdateBiodataMahasiswa.
     *
     * @return array<string, string>
     */
    public function toUpdateKey(Student $student): array
    {
        return [
            'id_mahasiswa' => (string) $student->feeder_id,
        ];
    }

    /**
     * Extract the student biodata UUID returned by Neo Feeder.
     *
     * @param  array<string, mixed>  $data
     */
    public function extractFeederId(array $data): ?string
    {
        $id = trim((string) ($data['id_mahasiswa'] ?? ''));

        return $id !== '' ? $id : null;
    }
}
