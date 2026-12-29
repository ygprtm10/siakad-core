<?php

namespace Database\Seeders;

use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivityDocumentType;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Models\StudentAffairs\StudentActivityLevel;
use App\Models\StudentAffairs\StudentActivityRank;
use App\Models\StudentAffairs\StudentActivitySupervisor;
use App\Models\StudentAffairs\StudentActivityType;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent synthetic seeder for SIM Akademik Kemahasiswaan > Aktivitas:
 * - 3 StudentActivityType rows (AK, K, PKM)
 * - 8 StudentActivityLevel rows (1..7, 9)
 * - 3 StudentActivityRank rows (1..3)
 * - 5 StudentActivityDocumentType rows (SRT, PGM, SK, ST, MDL)
 * - 6 hierarchical StudentActivityGroup rows across AK, K, and PKM
 * - 4 synthetic StudentActivity rows with assigned supervisors across seeded students
 */
class StudentActivitySeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('student_activity_types')) {
            return;
        }

        // 1. Seed 3 read-only system reference Activity Types
        $types = [
            ['code' => StudentActivityType::CODE_STUDENT_ACTIVITY, 'name' => 'Aktivitas Kemahasiswaan', 'sort_order' => 1],
            ['code' => StudentActivityType::CODE_COMPETITION, 'name' => 'Kompetisi', 'sort_order' => 2],
            ['code' => StudentActivityType::CODE_PKM, 'name' => 'Program Kreativitas Mahasiswa', 'sort_order' => 3],
        ];

        foreach ($types as $type) {
            StudentActivityType::query()->updateOrCreate(
                ['code' => $type['code']],
                ['name' => $type['name'], 'sort_order' => $type['sort_order']],
            );
        }

        // 2. Seed 8 Achievement Levels (Tingkat Prestasi)
        $levels = [
            ['code' => '1', 'name' => 'Sekolah', 'sort_order' => 1],
            ['code' => '2', 'name' => 'Kecamatan', 'sort_order' => 2],
            ['code' => '3', 'name' => 'Kabupaten/Kota', 'sort_order' => 3],
            ['code' => '4', 'name' => 'Provinsi', 'sort_order' => 4],
            ['code' => '5', 'name' => 'Nasional', 'sort_order' => 5],
            ['code' => '6', 'name' => 'Internasional', 'sort_order' => 6],
            ['code' => '7', 'name' => 'Regional', 'sort_order' => 7],
            ['code' => '9', 'name' => 'Lainnya', 'sort_order' => 8],
        ];

        $levelMap = [];
        foreach ($levels as $level) {
            $levelMap[$level['code']] = StudentActivityLevel::query()->updateOrCreate(
                ['code' => $level['code']],
                ['name' => $level['name'], 'sort_order' => $level['sort_order']],
            );
        }

        // 3. Seed 3 Competition Ranks (Peringkat)
        $ranks = [
            ['code' => '1', 'name' => 'Juara 1', 'sort_order' => 1],
            ['code' => '2', 'name' => 'Juara 2', 'sort_order' => 2],
            ['code' => '3', 'name' => 'Juara 3', 'sort_order' => 3],
        ];

        $rankMap = [];
        foreach ($ranks as $rank) {
            $rankMap[$rank['code']] = StudentActivityRank::query()->updateOrCreate(
                ['code' => $rank['code']],
                ['name' => $rank['name'], 'sort_order' => $rank['sort_order']],
            );
        }

        // 4. Seed 5 Supporting Document Types (Jenis Dokumen Pendukung)
        $docTypes = [
            ['code' => 'SRT', 'name' => 'Sertifikat', 'sort_order' => 1],
            ['code' => 'PGM', 'name' => 'Piagam Penghargaan', 'sort_order' => 2],
            ['code' => 'SK', 'name' => 'Surat Keputusan', 'sort_order' => 3],
            ['code' => 'ST', 'name' => 'Surat Tugas', 'sort_order' => 4],
            ['code' => 'MDL', 'name' => 'Medali / Piala', 'sort_order' => 5],
        ];

        $docTypeMap = [];
        foreach ($docTypes as $docType) {
            $docTypeMap[$docType['code']] = StudentActivityDocumentType::query()->updateOrCreate(
                ['code' => $docType['code']],
                ['name' => $docType['name'], 'sort_order' => $docType['sort_order']],
            );
        }

        // 5. Seed 6 hierarchical StudentActivityGroup rows across AK, K, and PKM
        $akRoot = StudentActivityGroup::query()->updateOrCreate(
            [
                'activity_type_code' => StudentActivityType::CODE_STUDENT_ACTIVITY,
                'parent_id' => null,
                'name' => 'OLAHRAGA MAHASISWA INDONESIA',
            ],
            [
                'name_en' => 'Indonesian Student Sports',
                'points' => 10,
                'is_active' => true,
                'depth' => 0,
                'sort_order' => 1,
            ],
        );

        $akChild = StudentActivityGroup::query()->updateOrCreate(
            [
                'activity_type_code' => StudentActivityType::CODE_STUDENT_ACTIVITY,
                'parent_id' => $akRoot->getKey(),
                'name' => 'Kejuaraan Olahraga Tingkat Provinsi',
            ],
            [
                'name_en' => 'Provincial Sports Championship',
                'points' => 20,
                'is_active' => true,
                'depth' => 1,
                'sort_order' => 2,
            ],
        );

        $kRoot = StudentActivityGroup::query()->updateOrCreate(
            [
                'activity_type_code' => StudentActivityType::CODE_COMPETITION,
                'parent_id' => null,
                'name' => 'KOMPETISI AKADEMIK',
            ],
            [
                'name_en' => 'Academic Competition',
                'points' => 15,
                'is_active' => true,
                'depth' => 0,
                'sort_order' => 3,
            ],
        );

        $kChild = StudentActivityGroup::query()->updateOrCreate(
            [
                'activity_type_code' => StudentActivityType::CODE_COMPETITION,
                'parent_id' => $kRoot->getKey(),
                'name' => 'Olimpiade Sains Nasional',
            ],
            [
                'name_en' => 'National Science Olympiad',
                'points' => 35,
                'is_active' => true,
                'depth' => 1,
                'sort_order' => 4,
            ],
        );

        $pkmRoot = StudentActivityGroup::query()->updateOrCreate(
            [
                'activity_type_code' => StudentActivityType::CODE_PKM,
                'parent_id' => null,
                'name' => 'PKM PENDANAAN',
            ],
            [
                'name_en' => 'Funded Student Creativity Program',
                'points' => 30,
                'is_active' => true,
                'depth' => 0,
                'sort_order' => 5,
            ],
        );

        $pkmChild = StudentActivityGroup::query()->updateOrCreate(
            [
                'activity_type_code' => StudentActivityType::CODE_PKM,
                'parent_id' => $pkmRoot->getKey(),
                'name' => 'PKM Riset Eksakta',
            ],
            [
                'name_en' => 'Exact Sciences Research PKM',
                'points' => 25,
                'is_active' => true,
                'depth' => 1,
                'sort_order' => 6,
            ],
        );

        app(StudentActivityService::class)->recalculateTreeOrder();

        // 6. Seed 4 synthetic StudentActivity records across existing seeded students
        $period = AcademicPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->first()
            ?? AcademicPeriod::query()
                ->where('name', '2026 Ganjil')
                ->orWhere('code', '20261')
                ->orderByDesc('code')
                ->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        $students = Student::query()->withoutUnitScope()->orderBy('id')->limit(4)->get()->values();
        $lecturers = Employee::query()->withoutUnitScope()->where('is_active', true)->orderBy('id')->limit(3)->get()->values();
        $validator = User::query()->where('username', 'superadmin')->first() ?? User::query()->orderBy('id')->first();

        if (! $period instanceof AcademicPeriod || $students->isEmpty()) {
            return;
        }

        $sampleActivities = [
            [
                'student' => $students[0],
                'group' => $akChild,
                'name' => 'Pekan Olahraga Mahasiswa Daerah Cabang Bulutangkis',
                'name_en' => 'Regional Student Sports Week Badminton',
                'level' => $levelMap['4'],
                'rank' => null,
                'is_academic' => false,
                'role_title' => 'Atlet Kontingen',
                'location' => 'GOR Mahasiswa Nusantara',
                'organizer' => 'BAPOMI Provinsi',
                'start_date' => '2026-09-12',
                'end_date' => '2026-09-15',
                'doc_type' => $docTypeMap['SRT'],
                'sk_number' => 'ST/102/KMHS/2026',
                'sk_date' => '2026-09-05',
                'submitted_at' => '2026-09-20',
                'validation_status' => StudentActivity::VALIDATION_PENDING,
                'show_in_skpi' => false,
                'validator_user_id' => null,
                'validator_name' => null,
                'validated_at' => null,
                'notes' => 'Menunggu verifikasi berkas sertifikat asli.',
                'document_link' => 'https://example.test/documents/pomda-2026',
            ],
            [
                'student' => $students[min(1, $students->count() - 1)],
                'group' => $kChild,
                'name' => 'Olimpiade Nasional MIPA Bidang Informatika',
                'name_en' => 'National Mathematics and Science Olympiad Informatics Division',
                'level' => $levelMap['5'],
                'rank' => $rankMap['1'],
                'is_academic' => true,
                'role_title' => 'Ketua Tim',
                'location' => 'Auditorium Sains Nasional',
                'organizer' => 'Pusat Prestasi Nasional Kemendikbudristek',
                'start_date' => '2026-10-03',
                'end_date' => '2026-10-06',
                'doc_type' => $docTypeMap['PGM'],
                'sk_number' => 'SK/215/PUSPRESNAS/2026',
                'sk_date' => '2026-10-10',
                'submitted_at' => '2026-10-12',
                'validation_status' => StudentActivity::VALIDATION_VALID,
                'show_in_skpi' => true,
                'validator_user_id' => $validator?->getKey(),
                'validator_name' => $validator?->name ?? 'Super Admin',
                'validated_at' => now()->subDays(5),
                'notes' => 'Prestasi terverifikasi dan disetujui tampil di SKPI.',
                'document_link' => 'https://example.test/documents/onmipa-2026',
            ],
            [
                'student' => $students[min(2, $students->count() - 1)],
                'group' => $pkmRoot,
                'name' => 'Program Kreativitas Mahasiswa Skema Karsa Cipta IoT Kampus',
                'name_en' => 'Student Creativity Program Campus IoT Innovation',
                'level' => $levelMap['5'],
                'rank' => null,
                'is_academic' => true,
                'role_title' => 'Ketua Pengusul',
                'location' => 'Laboratorium Riset Terpadu',
                'organizer' => 'Direktorat Pembelajaran dan Kemahasiswaan',
                'start_date' => '2026-08-15',
                'end_date' => '2026-11-20',
                'doc_type' => $docTypeMap['SK'],
                'sk_number' => 'SK/304/BELMAWA/2026',
                'sk_date' => '2026-08-10',
                'submitted_at' => '2026-11-22',
                'validation_status' => StudentActivity::VALIDATION_VALID,
                'show_in_skpi' => false,
                'validator_user_id' => $validator?->getKey(),
                'validator_name' => $validator?->name ?? 'Super Admin',
                'validated_at' => now()->subDays(2),
                'notes' => 'Lolos pendanaan PKM tahun berjalan.',
                'document_link' => 'https://example.test/documents/pkm-kc-2026',
            ],
            [
                'student' => $students[min(3, $students->count() - 1)],
                'group' => $pkmChild,
                'name' => 'Usulan PKM Riset Eksakta Energi Terbarukan',
                'name_en' => 'Exact Sciences PKM Proposal Renewable Energy',
                'level' => $levelMap['4'],
                'rank' => null,
                'is_academic' => true,
                'role_title' => 'Anggota Peneliti',
                'location' => 'Gedung Fakultas Sains',
                'organizer' => 'Unit Kemahasiswaan Universitas',
                'start_date' => '2026-09-01',
                'end_date' => '2026-10-15',
                'doc_type' => $docTypeMap['ST'],
                'sk_number' => 'ST/410/WR3/2026',
                'sk_date' => '2026-08-29',
                'submitted_at' => '2026-10-18',
                'validation_status' => StudentActivity::VALIDATION_INVALID,
                'show_in_skpi' => false,
                'validator_user_id' => $validator?->getKey(),
                'validator_name' => $validator?->name ?? 'Super Admin',
                'validated_at' => now()->subDay(),
                'notes' => 'Lampiran surat tugas belum ditandatangani pejabat berwenang.',
                'document_link' => null,
            ],
        ];

        foreach ($sampleActivities as $idx => $item) {
            /** @var Student $student */
            $student = $item['student'];
            /** @var StudentActivityGroup $group */
            $group = $item['group'];

            $activity = StudentActivity::query()->updateOrCreate(
                [
                    'student_id' => $student->getKey(),
                    'ref_academic_period_id' => $period->getKey(),
                    'name' => $item['name'],
                ],
                [
                    'student_activity_group_id' => $group->getKey(),
                    'activity_type_code' => $group->activity_type_code,
                    'name_en' => $item['name_en'],
                    'student_activity_level_id' => $item['level']->getKey(),
                    'student_activity_rank_id' => $item['rank']?->getKey(),
                    'is_academic' => $item['is_academic'],
                    'role_title' => $item['role_title'],
                    'location' => $item['location'],
                    'organizer' => $item['organizer'],
                    'start_date' => $item['start_date'],
                    'end_date' => $item['end_date'],
                    'student_activity_document_type_id' => $item['doc_type']->getKey(),
                    'sk_number' => $item['sk_number'],
                    'sk_date' => $item['sk_date'],
                    'submitted_at' => $item['submitted_at'],
                    'points' => (int) ($group->points ?? 0),
                    'validation_status' => $item['validation_status'],
                    'show_in_skpi' => $item['show_in_skpi'],
                    'validator_user_id' => $item['validator_user_id'],
                    'validator_name' => $item['validator_name'],
                    'validated_at' => $item['validated_at'],
                    'notes' => $item['notes'],
                    'document_link' => $item['document_link'],
                ],
            );

            if ($lecturers->isNotEmpty()) {
                $supervisor = $lecturers[$idx % $lecturers->count()];
                StudentActivitySupervisor::query()->updateOrCreate(
                    [
                        'student_activity_id' => $activity->getKey(),
                        'employee_id' => $supervisor->getKey(),
                    ],
                    [
                        'sort_order' => 1,
                    ],
                );
            }
        }
    }
}
