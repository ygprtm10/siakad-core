<?php

namespace App\Services\Feeder\Mappers;

/**
 * Isolates protocol-level Neo Feeder request keys and error pattern classification inside the Mapper layer.
 */
class FeederProtocolMapper
{
    /**
     * Build the Neo Feeder GetDictionary request parameter payload.
     *
     * @return array<string, string>
     */
    public function toDictionaryParams(string $functionName): array
    {
        return [
            'fungsi' => $functionName,
        ];
    }

    /**
     * Classify a raw Neo Feeder error message into a canonical English translation key suffix.
     */
    public function classifyErrorPattern(?string $rawErrorMessage): ?string
    {
        if ($rawErrorMessage === null || trim($rawErrorMessage) === '') {
            return null;
        }

        $normalized = strtolower(trim($rawErrorMessage));

        return match (true) {
            str_contains($normalized, 'token') && (str_contains($normalized, 'expired') || str_contains($normalized, 'kadaluarsa') || str_contains($normalized, 'habis')) => 'token_expired',
            str_contains($normalized, 'username') || str_contains($normalized, 'password') || str_contains($normalized, 'autentikasi') => 'invalid_credentials',
            str_contains($normalized, 'nim') && (str_contains($normalized, 'sudah ada') || str_contains($normalized, 'terdaftar') || str_contains($normalized, 'duplicate')) => 'duplicate_nim',
            str_contains($normalized, 'id_wilayah') || (str_contains($normalized, 'wilayah') && str_contains($normalized, 'tidak ditemukan')) => 'invalid_region',
            str_contains($normalized, 'nik') && (str_contains($normalized, 'tidak valid') || str_contains($normalized, '16') || str_contains($normalized, 'invalid')) => 'invalid_nik',
            str_contains($normalized, 'nik') && (str_contains($normalized, 'sudah ada') || str_contains($normalized, 'terdaftar') || str_contains($normalized, 'duplicate')) => 'duplicate_student_biodata',
            str_contains($normalized, 'penugasan dosen') || str_contains($normalized, 'id_registrasi_dosen') => 'lecturer_assignment_not_found',
            str_contains($normalized, 'id_prodi') && str_contains($normalized, 'tidak ditemukan') => 'invalid_study_program',
            str_contains($normalized, 'kurikulum') && (str_contains($normalized, 'sudah ada') || str_contains($normalized, 'duplicate')) => 'duplicate_curriculum',
            str_contains($normalized, 'mata kuliah') && (str_contains($normalized, 'sudah ada') || str_contains($normalized, 'duplicate')) => 'duplicate_course',
            str_contains($normalized, 'kelas kuliah') && (str_contains($normalized, 'sudah ada') || str_contains($normalized, 'duplicate')) => 'duplicate_course_class',
            str_contains($normalized, 'peserta kelas') && (str_contains($normalized, 'sudah ada') || str_contains($normalized, 'terdaftar')) => 'duplicate_class_participant',
            str_contains($normalized, 'nilai') && (str_contains($normalized, 'skala') || str_contains($normalized, 'tidak valid')) => 'invalid_grade',
            str_contains($normalized, 'perkuliahan') && (str_contains($normalized, 'sudah ada') || str_contains($normalized, 'duplicate')) => 'duplicate_student_activity',
            default => null,
        };
    }
}
