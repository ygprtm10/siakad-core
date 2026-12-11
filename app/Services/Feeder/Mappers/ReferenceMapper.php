<?php

namespace App\Services\Feeder\Mappers;

use App\Enums\RegionLevel;
use App\Enums\SemesterType;

/**
 * Translates inbound Neo Feeder reference and initial-match rows into 100% English local attribute arrays.
 */
class ReferenceMapper
{
    /**
     * Map a Neo Feeder GetWilayah row to English region attributes, or null if unsupported level.
     *
     * @param  array<string, mixed>  $row
     * @return array{feeder_region_id: string, parent_feeder_region_id: ?string, name: string, level: RegionLevel}|null
     */
    public function fromRegionRow(array $row): ?array
    {
        $regionId = trim((string) ($row['id_wilayah'] ?? ''));
        $name = trim((string) ($row['nama_wilayah'] ?? ''));
        $rawLevel = (string) ($row['id_level_wilayah'] ?? '');

        if ($regionId === '' || $name === '') {
            return null;
        }

        $level = match ($rawLevel) {
            '1' => RegionLevel::Province,
            '2' => RegionLevel::Regency,
            '3' => RegionLevel::District,
            default => null,
        };

        if ($level === null) {
            return null;
        }

        $rawParent = trim((string) ($row['id_induk_wilayah'] ?? ''));
        $parentFeederId = ($rawParent === '' || $rawParent === '000000' || $level === RegionLevel::Province)
            ? null
            : $rawParent;

        return [
            'feeder_region_id' => $regionId,
            'parent_feeder_region_id' => $parentFeederId,
            'name' => $name,
            'level' => $level,
        ];
    }

    /**
     * Map a Neo Feeder GetAgama row to English religion attributes.
     *
     * @param  array<string, mixed>  $row
     * @return array{feeder_code: string, name: string}|null
     */
    public function fromReligionRow(array $row): ?array
    {
        $code = trim((string) ($row['id_agama'] ?? ''));
        $name = trim((string) ($row['nama_agama'] ?? ''));

        if ($code === '' || $name === '') {
            return null;
        }

        return [
            'feeder_code' => $code,
            'name' => $name,
        ];
    }

    /**
     * Map a Neo Feeder GetJenisPendaftaran row to English registration type attributes.
     *
     * @param  array<string, mixed>  $row
     * @return array{feeder_code: string, name: string}|null
     */
    public function fromRegistrationTypeRow(array $row): ?array
    {
        $code = trim((string) ($row['id_jenis_daftar'] ?? ''));
        $name = trim((string) ($row['nama_jenis_daftar'] ?? ''));

        if ($code === '' || $name === '') {
            return null;
        }

        return [
            'feeder_code' => $code,
            'name' => $name,
        ];
    }

    /**
     * Map a Neo Feeder GetProdi row to English study program attributes.
     *
     * @param  array<string, mixed>  $row
     * @return array{feeder_id: string, code: string, name: string, degree_level: string, is_active: bool}|null
     */
    public function fromStudyProgramRow(array $row): ?array
    {
        $feederId = trim((string) ($row['id_prodi'] ?? ''));
        $code = trim((string) ($row['kode_program_studi'] ?? ''));
        $name = trim((string) ($row['nama_program_studi'] ?? ''));

        if ($feederId === '' || ($code === '' && $name === '')) {
            return null;
        }

        $degreeLevel = trim((string) ($row['nama_jenjang_pendidikan'] ?? 'S1'));
        $rawStatus = strtoupper(trim((string) ($row['status'] ?? 'A')));

        return [
            'feeder_id' => $feederId,
            'code' => $code !== '' ? $code : substr($feederId, 0, 20),
            'name' => $name !== '' ? $name : $code,
            'degree_level' => $degreeLevel !== '' ? $degreeLevel : 'S1',
            'is_active' => $rawStatus === '' || $rawStatus === 'A' || $rawStatus === 'AKTIF',
        ];
    }

    /**
     * Map a Neo Feeder GetSemester row to English academic period attributes.
     *
     * @param  array<string, mixed>  $row
     * @return array{code: string, feeder_id: string, name: string, academic_year: string, semester_type: SemesterType, start_date: ?string, end_date: ?string}|null
     */
    public function fromAcademicPeriodRow(array $row): ?array
    {
        $code = trim((string) ($row['id_semester'] ?? ''));
        $name = trim((string) ($row['nama_semester'] ?? ''));

        if ($code === '' || $name === '') {
            return null;
        }

        $yearNumber = (int) ($row['id_tahun_ajaran'] ?? substr($code, 0, 4));
        $academicYear = $yearNumber > 0
            ? sprintf('%d/%d', $yearNumber, $yearNumber + 1)
            : sprintf('%s/%s', substr($code, 0, 4), (string) ((int) substr($code, 0, 4) + 1));

        $rawSemester = (int) ($row['semester'] ?? substr($code, -1));
        $semesterType = SemesterType::tryFrom($rawSemester) ?? SemesterType::Odd;

        $startDate = trim((string) ($row['tanggal_mulai'] ?? ''));
        $endDate = trim((string) ($row['tanggal_selesai'] ?? ''));

        return [
            'code' => $code,
            'feeder_id' => $code,
            'name' => $name,
            'academic_year' => $academicYear,
            'semester_type' => $semesterType,
            'start_date' => $startDate !== '' ? $startDate : null,
            'end_date' => $endDate !== '' ? $endDate : null,
        ];
    }

    /**
     * Map a Neo Feeder GetListMahasiswa row for initial UUID matching without creating duplicate local records.
     *
     * @param  array<string, mixed>  $row
     * @return array{feeder_id: ?string, feeder_registration_id: ?string, nim: string, national_id_number: ?string, full_name: string}|null
     */
    public function fromStudentMatchRow(array $row): ?array
    {
        $nim = trim((string) ($row['nim'] ?? ''));
        $feederId = trim((string) ($row['id_mahasiswa'] ?? ''));
        $feederRegistrationId = trim((string) ($row['id_registrasi_mahasiswa'] ?? ''));

        if ($nim === '' && $feederId === '' && $feederRegistrationId === '') {
            return null;
        }

        $nik = trim((string) ($row['nik'] ?? ''));

        return [
            'feeder_id' => $feederId !== '' ? $feederId : null,
            'feeder_registration_id' => $feederRegistrationId !== '' ? $feederRegistrationId : null,
            'nim' => $nim,
            'national_id_number' => $nik !== '' ? $nik : null,
            'full_name' => trim((string) ($row['nama_mahasiswa'] ?? '')),
        ];
    }

    /**
     * Map a Neo Feeder GetListDosen or GetListPenugasanDosen row for initial UUID matching.
     *
     * @param  array<string, mixed>  $row
     * @return array{feeder_id: ?string, feeder_assignment_id: ?string, nidn: ?string, nuptk: ?string, full_name: string}|null
     */
    public function fromLecturerMatchRow(array $row): ?array
    {
        $feederId = trim((string) ($row['id_dosen'] ?? ''));
        $feederAssignmentId = trim((string) ($row['id_registrasi_dosen'] ?? ''));
        $nidn = trim((string) ($row['nidn'] ?? ''));
        $nuptk = trim((string) ($row['nuptk'] ?? ''));

        if ($nidn === '' && $nuptk === '' && $feederId === '') {
            return null;
        }

        return [
            'feeder_id' => $feederId !== '' ? $feederId : null,
            'feeder_assignment_id' => $feederAssignmentId !== '' ? $feederAssignmentId : null,
            'nidn' => $nidn !== '' ? $nidn : null,
            'nuptk' => $nuptk !== '' ? $nuptk : null,
            'full_name' => trim((string) ($row['nama_dosen'] ?? '')),
        ];
    }
}
