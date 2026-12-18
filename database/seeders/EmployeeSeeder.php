<?php

namespace Database\Seeders;

use App\Models\Academic\Employee;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently ensures all 16 canonical SEVIMA employee active status codes exist in
 * ref_employee_active_statuses (without removing existing rows) and seeds 10 representative
 * SIM Akademik Portal > Pegawai records using sanitized dummy contacts.
 */
class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureEmployeeActiveStatuses();
        $this->backfillExistingLecturers();
        $this->seedSampleEmployees();
    }

    /**
     * Ensure all 16 SEVIMA employee status codes exist via updateOrCreate without deleting any existing rows.
     */
    private function ensureEmployeeActiveStatuses(): void
    {
        $statuses = [
            ['code' => 'AA', 'name' => 'Aktif', 'is_exit_status' => false, 'is_system' => true],
            ['code' => 'CL', 'name' => 'Cuti Luar Tanggungan', 'is_exit_status' => false, 'is_system' => false],
            ['code' => 'KH', 'name' => 'Kontrak Habis', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'M', 'name' => 'Meninggal Dunia', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'MD', 'name' => 'Mengundurkan Diri', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'MS', 'name' => 'Mangkir 5 Kali Berturut-turut', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PD', 'name' => 'Pensiun Dini', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PH', 'name' => 'PHK', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PL', 'name' => 'Pelanggaran', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PN', 'name' => 'Pensiun Normal', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PS', 'name' => 'Pernikahan Sesama Karyawan', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'SB', 'name' => 'Kesalahan Berat', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'SP', 'name' => 'Sakit Berkepanjangan', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'TA', 'name' => 'Tidak Aktif', 'is_exit_status' => true, 'is_system' => true],
            ['code' => 'TB', 'name' => 'Tugas Belajar', 'is_exit_status' => false, 'is_system' => false],
            ['code' => 'TW', 'name' => 'Ditahan Pihak Berwajib', 'is_exit_status' => true, 'is_system' => false],
        ];

        foreach ($statuses as $status) {
            RefEmployeeActiveStatus::query()->updateOrCreate(
                ['code' => $status['code']],
                [
                    'name' => $status['name'],
                    'is_exit_status' => $status['is_exit_status'],
                    'is_system' => $status['is_system'],
                ],
            );
        }

        // Reassign any legacy duplicate M5 reference to canonical MS before removing M5.
        $duplicateM5 = RefEmployeeActiveStatus::query()->where('code', 'M5')->first();

        if ($duplicateM5 instanceof RefEmployeeActiveStatus) {
            $canonicalMsId = RefEmployeeActiveStatus::query()->where('code', 'MS')->value('id');

            if ($canonicalMsId !== null && Schema::hasTable('academic_lecturers') && Schema::hasColumn('academic_lecturers', 'employee_status_id')) {
                DB::table('academic_lecturers')
                    ->where('employee_status_id', $duplicateM5->getKey())
                    ->update(['employee_status_id' => (int) $canonicalMsId]);
            }

            $duplicateM5->delete();
        }
    }

    /**
     * Backfill NIP, Home Base tuple, active status, and campus email on pre-existing lecturer rows.
     */
    private function backfillExistingLecturers(): void
    {
        $activeStatusId = RefEmployeeActiveStatus::query()->where('code', 'AA')->value('id');
        $defaultTypeId = RefEmployeeType::query()->where('code', 'UNUKB')->value('id')
            ?? RefEmployeeType::query()->value('id');

        Employee::query()
            ->withoutUnitScope()
            ->get()
            ->each(static function (Employee $employee) use ($activeStatusId, $defaultTypeId): void {
                $updates = [];

                if (blank($employee->nip)) {
                    $updates['nip'] = filled($employee->nidn)
                        ? (string) $employee->nidn
                        : sprintf('PEG-%04d', (int) $employee->getKey());
                }

                if ($employee->homebase_id === null && $employee->homebase_program_id !== null) {
                    $updates['homebase_type'] = Employee::HOMEBASE_TYPE_STUDY_PROGRAM;
                    $updates['homebase_id'] = (int) $employee->homebase_program_id;
                }

                if ($employee->employee_status_id === null && $activeStatusId !== null) {
                    $updates['employee_status_id'] = (int) $activeStatusId;
                }

                if ($employee->employee_type_id === null && $defaultTypeId !== null) {
                    $updates['employee_type_id'] = (int) $defaultTypeId;
                }

                if (blank($employee->campus_email) && filled($employee->email)) {
                    $updates['campus_email'] = $employee->email;
                }

                if ($updates !== []) {
                    $employee->fill($updates)->save();
                }
            });
    }

    /**
     * Seed 10 representative sample employees with sanitized dummy contacts.
     */
    private function seedSampleEmployees(): void
    {
        $activeStatusId = RefEmployeeActiveStatus::query()->where('code', 'AA')->value('id');
        $islamReligionId = Religion::query()
            ->where('name', 'Islam')
            ->orWhere('feeder_code', '1')
            ->value('id');

        $lecturerTypeId = RefEmployeeType::query()->where('code', 'P1')->value('id')
            ?? RefEmployeeType::query()->value('id');
        $nidnTypeId = RefEmployeeType::query()->where('code', 'UNUKB')->value('id')
            ?? $lecturerTypeId;
        $dlbTypeId = RefEmployeeType::query()->where('code', 'DLB')->value('id')
            ?? $lecturerTypeId;

        $s2EducationId = RefEducationLevel::query()->where('code', 'S2')->value('id');
        $s3EducationId = RefEducationLevel::query()->where('code', 'S3')->value('id');

        $studyPrograms = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->get();

        $managementProgram = $studyPrograms->first(static fn (StudyProgram $program): bool => stripos((string) $program->name, 'manajemen') !== false
            || stripos((string) $program->name, 'management') !== false);

        $fallbackProgram = $studyPrograms->first();
        $programIds = $studyPrograms->pluck('id')->values()->all();
        $universityId = UniversityProfile::query()->value('id');

        $resolveProgramHomebase = static function (int $index, bool $preferManagement = false) use ($managementProgram, $fallbackProgram, $programIds, $universityId): array {
            if ($preferManagement && $managementProgram instanceof StudyProgram) {
                return [Employee::HOMEBASE_TYPE_STUDY_PROGRAM, (int) $managementProgram->getKey()];
            }

            if ($programIds !== []) {
                $programId = (int) $programIds[$index % count($programIds)];

                return [Employee::HOMEBASE_TYPE_STUDY_PROGRAM, $programId];
            }

            if ($fallbackProgram instanceof StudyProgram) {
                return [Employee::HOMEBASE_TYPE_STUDY_PROGRAM, (int) $fallbackProgram->getKey()];
            }

            if ($universityId !== null) {
                return [Employee::HOMEBASE_TYPE_UNIVERSITY, (int) $universityId];
            }

            return [Employee::HOMEBASE_TYPE_STUDY_PROGRAM, null];
        };

        $employees = [
            [
                'nip' => '198801012020011001',
                'nidn' => null,
                'full_name' => 'Fuad Ramdhan',
                'front_title' => null,
                'back_title' => 'SE. M.Ak.',
                'gender' => Employee::GENDER_MALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai01@example.test',
                'employee_type_id' => $lecturerTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Akuntansi & Manajemen',
                'academic_advisor_quota' => 25,
                'thesis_advisor_quota' => 10,
                'prefer_management' => true,
            ],
            [
                'nip' => '198902142020012002',
                'nidn' => null,
                'full_name' => 'Luthfiah',
                'front_title' => null,
                'back_title' => 'M.Pd.I.',
                'gender' => Employee::GENDER_FEMALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai02@example.test',
                'employee_type_id' => $lecturerTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Pendidikan Islam',
                'academic_advisor_quota' => 20,
                'thesis_advisor_quota' => 8,
            ],
            [
                'nip' => '199105202021011003',
                'nidn' => null,
                'full_name' => 'Ritqi Anugrah',
                'front_title' => null,
                'back_title' => 'M.Kom.',
                'gender' => Employee::GENDER_MALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai03@example.test',
                'employee_type_id' => $lecturerTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Ilmu Komputer',
                'academic_advisor_quota' => 25,
                'thesis_advisor_quota' => 10,
            ],
            [
                'nip' => '197808172018011004',
                'nidn' => null,
                'full_name' => "H. Asy'ari",
                'front_title' => null,
                'back_title' => null,
                'gender' => Employee::GENDER_MALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai04@example.test',
                'employee_type_id' => $dlbTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Studi Keislaman',
                'academic_advisor_quota' => 15,
                'thesis_advisor_quota' => 6,
            ],
            [
                'nip' => '199003112020012005',
                'nidn' => null,
                'full_name' => 'Lia Nurina',
                'front_title' => null,
                'back_title' => 'S.E., M.Ak.',
                'gender' => Employee::GENDER_FEMALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai05@example.test',
                'employee_type_id' => $lecturerTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Akuntansi',
                'academic_advisor_quota' => 20,
                'thesis_advisor_quota' => 8,
            ],
            [
                'nip' => '198611052019012006',
                'nidn' => null,
                'full_name' => 'Zuraida',
                'front_title' => null,
                'back_title' => null,
                'gender' => Employee::GENDER_FEMALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai06@example.test',
                'employee_type_id' => $dlbTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Pendidikan Dasar',
                'academic_advisor_quota' => 15,
                'thesis_advisor_quota' => 6,
            ],
            [
                'nip' => '198709122020011007',
                'nidn' => null,
                'full_name' => 'Badruttamam Rosdi',
                'front_title' => null,
                'back_title' => 'M.Pd.',
                'gender' => Employee::GENDER_MALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai07@example.test',
                'employee_type_id' => $lecturerTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Pendidikan',
                'academic_advisor_quota' => 20,
                'thesis_advisor_quota' => 8,
            ],
            [
                'nip' => '197905072005012008',
                'nidn' => '0007057903',
                'full_name' => 'VIVIN PRIMADINI',
                'front_title' => null,
                'back_title' => null,
                'gender' => Employee::GENDER_FEMALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai08@example.test',
                'employee_type_id' => $nidnTypeId,
                'last_education_id' => $s2EducationId,
                'field_of_study' => 'Manajemen Pendidikan',
                'academic_advisor_quota' => 30,
                'thesis_advisor_quota' => 12,
            ],
            [
                'nip' => '196102131987031009',
                'nidn' => '0013026102',
                'full_name' => 'AGUNG HARTOYO',
                'front_title' => 'Dr.',
                'back_title' => 'M.Pd.',
                'gender' => Employee::GENDER_MALE,
                'religion_id' => $islamReligionId,
                'campus_email' => 'pegawai09@example.test',
                'employee_type_id' => $nidnTypeId,
                'last_education_id' => $s3EducationId ?? $s2EducationId,
                'field_of_study' => 'Pendidikan Matematika',
                'academic_advisor_quota' => 30,
                'thesis_advisor_quota' => 15,
            ],
            [
                'nip' => '196008151986031010',
                'nidn' => '0015086004',
                'full_name' => 'CLARRY SADA',
                'front_title' => null,
                'back_title' => null,
                'gender' => Employee::GENDER_MALE,
                'religion_id' => null,
                'campus_email' => 'pegawai10@example.test',
                'employee_type_id' => $nidnTypeId,
                'last_education_id' => $s3EducationId ?? $s2EducationId,
                'field_of_study' => 'Pendidikan Bahasa Inggris',
                'academic_advisor_quota' => 30,
                'thesis_advisor_quota' => 15,
            ],
        ];

        foreach ($employees as $index => $data) {
            [$homebaseType, $homebaseId] = $resolveProgramHomebase($index, (bool) ($data['prefer_management'] ?? false));

            Employee::query()
                ->withoutUnitScope()
                ->updateOrCreate(
                    ['nip' => $data['nip']],
                    [
                        'nidn' => $data['nidn'],
                        'full_name' => $data['full_name'],
                        'front_title' => $data['front_title'],
                        'back_title' => $data['back_title'],
                        'gender' => $data['gender'],
                        'religion_id' => $data['religion_id'],
                        'phone' => null,
                        'mobile_phone' => null,
                        'campus_email' => $data['campus_email'],
                        'personal_email' => null,
                        'email' => $data['campus_email'],
                        'homebase_type' => $homebaseType,
                        'homebase_id' => $homebaseId,
                        'homebase_program_id' => $homebaseType === Employee::HOMEBASE_TYPE_STUDY_PROGRAM ? $homebaseId : null,
                        'employee_status_id' => $activeStatusId,
                        'employee_type_id' => $data['employee_type_id'],
                        'last_education_id' => $data['last_education_id'],
                        'field_of_study' => $data['field_of_study'],
                        'academic_advisor_quota' => $data['academic_advisor_quota'],
                        'thesis_advisor_quota' => $data['thesis_advisor_quota'],
                        'is_active' => true,
                    ],
                );
        }
    }
}
