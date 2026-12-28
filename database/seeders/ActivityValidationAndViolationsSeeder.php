<?php

namespace Database\Seeders;

use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEducationLevel;
use App\Models\StudentAffairs\StudentAchievementType;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivityDocumentType;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Models\StudentAffairs\StudentActivityLevel;
use App\Models\StudentAffairs\StudentActivityRank;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\StudentAffairs\StudentViolationGroup;
use App\Models\StudentAffairs\StudentViolationSanction;
use App\Models\StudentAffairs\StudentViolationType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Kemahasiswaan:
 * - Marks system default ranks ('1', '2', '3') & adds 1 custom rank ('4' Harapan 1)
 * - Seeds 4 read-only PDDIKTI Neo Feeder StudentAchievementType rows (1, 2, 3, 9)
 * - Ensures first seeded student has 3+ activities (mix of Valid & Belum Divalidasi)
 *   while leaving later seeded students with 0 activities for Validasi Aktivitas testing
 * - Seeds 3 StudentViolationType, 6 StudentViolationGroup (S1), 5 StudentViolationSanction,
 *   and 2 synthetic StudentViolation records (2026 Ganjil: 1 Valid, 1 unvalidated)
 */
class ActivityValidationAndViolationsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRanks();
        $this->seedAchievementTypes();
        $this->seedMultiActivityStudentForValidation();
        $this->seedViolations();
    }

    private function seedRanks(): void
    {
        if (! Schema::hasTable('student_activity_ranks')) {
            return;
        }

        $hasDefaultCol = Schema::hasColumn('student_activity_ranks', 'is_system_default');

        $systemDefaults = [
            ['code' => '1', 'name' => 'Juara 1', 'sort_order' => 1],
            ['code' => '2', 'name' => 'Juara 2', 'sort_order' => 2],
            ['code' => '3', 'name' => 'Juara 3', 'sort_order' => 3],
        ];

        foreach ($systemDefaults as $rank) {
            $values = [
                'name' => $rank['name'],
                'sort_order' => $rank['sort_order'],
            ];

            if ($hasDefaultCol) {
                $values['is_system_default'] = true;
            }

            StudentActivityRank::query()->updateOrCreate(
                ['code' => $rank['code']],
                $values,
            );
        }

        $customValues = [
            'name' => 'Harapan 1',
            'sort_order' => 4,
        ];

        if ($hasDefaultCol) {
            $customValues['is_system_default'] = false;
        }

        StudentActivityRank::query()->updateOrCreate(
            ['code' => '4'],
            $customValues,
        );
    }

    private function seedAchievementTypes(): void
    {
        if (! Schema::hasTable('student_achievement_types')) {
            return;
        }

        $types = [
            ['code' => '1', 'name' => 'Sains', 'sort_order' => 1],
            ['code' => '2', 'name' => 'Seni', 'sort_order' => 2],
            ['code' => '3', 'name' => 'Olahraga', 'sort_order' => 3],
            ['code' => '9', 'name' => 'Lain-lain', 'sort_order' => 4],
        ];

        foreach ($types as $type) {
            StudentAchievementType::query()->updateOrCreate(
                ['code' => $type['code']],
                ['name' => $type['name'], 'sort_order' => $type['sort_order']],
            );
        }
    }

    private function seedMultiActivityStudentForValidation(): void
    {
        if (! Schema::hasTable('student_activities')) {
            return;
        }

        $primaryStudent = Student::query()->withoutUnitScope()->orderBy('id')->first();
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

        $competitionGroup = StudentActivityGroup::query()
            ->where('name', 'Olimpiade Sains Nasional')
            ->first()
            ?? StudentActivityGroup::query()->orderBy('id')->first();

        $pkmGroup = StudentActivityGroup::query()
            ->where('name', 'PKM Riset Eksakta')
            ->first()
            ?? StudentActivityGroup::query()->orderByDesc('id')->first();

        $level = StudentActivityLevel::query()->where('code', '5')->first()
            ?? StudentActivityLevel::query()->orderBy('id')->first();
        $rank = StudentActivityRank::query()->where('code', '2')->first();
        $docType = StudentActivityDocumentType::query()->where('code', 'SRT')->first()
            ?? StudentActivityDocumentType::query()->orderBy('id')->first();
        $validator = User::query()->where('username', 'superadmin')->first() ?? User::query()->orderBy('id')->first();

        if (
            ! $primaryStudent instanceof Student
            || ! $period instanceof AcademicPeriod
            || ! $competitionGroup instanceof StudentActivityGroup
            || ! $pkmGroup instanceof StudentActivityGroup
            || ! $level instanceof StudentActivityLevel
            || ! $docType instanceof StudentActivityDocumentType
        ) {
            return;
        }

        // Add 2 more synthetic activities to the primary student so they have 3+ activities
        // (mix of Valid & Belum Divalidasi) while leaving later students with 0 activities.
        StudentActivity::query()->updateOrCreate(
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period->getKey(),
                'name' => 'Kompetisi Algoritma dan Pemrograman Nasional',
            ],
            [
                'student_activity_group_id' => $competitionGroup->getKey(),
                'activity_type_code' => $competitionGroup->activity_type_code,
                'name_en' => 'National Algorithm and Programming Competition',
                'student_activity_level_id' => $level->getKey(),
                'student_activity_rank_id' => $rank?->getKey(),
                'is_academic' => true,
                'role_title' => 'Ketua Tim',
                'location' => 'Gedung Inovasi Kampus',
                'organizer' => 'Asosiasi Pendidikan Tinggi Informatika',
                'start_date' => '2026-10-10',
                'end_date' => '2026-10-12',
                'student_activity_document_type_id' => $docType->getKey(),
                'sk_number' => 'SK/501/KMHS/2026',
                'sk_date' => '2026-10-14',
                'submitted_at' => '2026-10-16',
                'points' => (int) ($competitionGroup->points ?? 35),
                'validation_status' => StudentActivity::VALIDATION_VALID,
                'show_in_skpi' => true,
                'validator_user_id' => $validator?->getKey(),
                'validator_name' => $validator?->name ?? 'Super Admin',
                'validated_at' => now()->subDays(3),
                'notes' => 'Berkas piagam dan sertifikat terverifikasi.',
                'document_link' => 'https://example.test/documents/algo-nasional-2026',
            ],
        );

        StudentActivity::query()->updateOrCreate(
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period->getKey(),
                'name' => 'Riset Kolaboratif Teknologi Hijau Mahasiswa',
            ],
            [
                'student_activity_group_id' => $pkmGroup->getKey(),
                'activity_type_code' => $pkmGroup->activity_type_code,
                'name_en' => 'Collaborative Student Green Technology Research',
                'student_activity_level_id' => $level->getKey(),
                'student_activity_rank_id' => null,
                'is_academic' => true,
                'role_title' => 'Anggota Peneliti',
                'location' => 'Laboratorium Energi Kampus',
                'organizer' => 'Lembaga Penelitian Mahasiswa',
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-18',
                'student_activity_document_type_id' => $docType->getKey(),
                'sk_number' => 'ST/512/LPPM/2026',
                'sk_date' => '2026-10-28',
                'submitted_at' => '2026-11-20',
                'points' => (int) ($pkmGroup->points ?? 25),
                'validation_status' => StudentActivity::VALIDATION_PENDING,
                'show_in_skpi' => false,
                'validator_user_id' => null,
                'validator_name' => null,
                'validated_at' => null,
                'notes' => 'Menunggu pengecekan dokumen laporan akhir.',
                'document_link' => 'https://example.test/documents/green-tech-2026',
            ],
        );
    }

    private function seedViolations(): void
    {
        if (! Schema::hasTable('student_violation_types')) {
            return;
        }

        // 1. Seed 3 proper StudentViolationType rows
        $light = StudentViolationType::query()->updateOrCreate(
            ['name' => 'Pelanggaran Ringan'],
            ['min_point' => 1, 'max_point' => 30],
        );

        $medium = StudentViolationType::query()->updateOrCreate(
            ['name' => 'Pelanggaran Sedang'],
            ['min_point' => 31, 'max_point' => 60],
        );

        $heavy = StudentViolationType::query()->updateOrCreate(
            ['name' => 'Pelanggaran Berat'],
            ['min_point' => 61, 'max_point' => 100],
        );

        // 2. Seed 6 realistic StudentViolationGroup rows for S1 across all 3 violation types
        $s1Level = RefEducationLevel::query()->where('code', 'S1')->first()
            ?? RefEducationLevel::query()->where('is_higher_education', true)->orderBy('sort_order')->first()
            ?? RefEducationLevel::query()->orderBy('sort_order')->first();

        if (! $s1Level instanceof RefEducationLevel) {
            return;
        }

        $groupDefinitions = [
            ['type' => $light, 'name' => 'Terlambat Mengikuti Ujian Tanpa Izin', 'points' => 10],
            ['type' => $light, 'name' => 'Tidak Memakai Pakaian Rapi di Lingkungan Kampus', 'points' => 15],
            ['type' => $medium, 'name' => 'Plagiasi Tugas Kuliah', 'points' => 40],
            ['type' => $medium, 'name' => 'Merusak Fasilitas Kampus', 'points' => 50],
            ['type' => $heavy, 'name' => 'Pemalsuan Dokumen Akademik', 'points' => 80],
            ['type' => $heavy, 'name' => 'Tindak Kekerasan di Lingkungan Kampus', 'points' => 100],
        ];

        $groups = [];
        foreach ($groupDefinitions as $def) {
            $groups[$def['name']] = StudentViolationGroup::query()->updateOrCreate(
                [
                    'student_violation_type_id' => $def['type']->getKey(),
                    'education_level_id' => $s1Level->getKey(),
                    'name' => $def['name'],
                ],
                [
                    'points' => $def['points'],
                ],
            );
        }

        // 3. Seed 5 realistic StudentViolationSanction rows
        $sanctionDefinitions = [
            ['type' => $light, 'name' => 'Teguran Lisan'],
            ['type' => $light, 'name' => 'Surat Peringatan 1 (SP-1)'],
            ['type' => $medium, 'name' => 'Surat Peringatan 2 (SP-2) & Kerja Sosial'],
            ['type' => $medium, 'name' => 'Skorsing 1 Semester'],
            ['type' => $heavy, 'name' => 'Diberhentikan / Drop Out (DO)'],
        ];

        $sanctions = [];
        foreach ($sanctionDefinitions as $def) {
            $sanctions[$def['name']] = StudentViolationSanction::query()->updateOrCreate(
                [
                    'student_violation_type_id' => $def['type']->getKey(),
                    'name' => $def['name'],
                ],
                [],
            );
        }

        // 4. Seed 2 synthetic StudentViolation records (2026 Ganjil: 1 Valid, 1 unvalidated)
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

        $students = Student::query()->withoutUnitScope()->orderBy('id')->limit(3)->get()->values();
        $validator = User::query()->where('username', 'superadmin')->first() ?? User::query()->orderBy('id')->first();

        if (! $period instanceof AcademicPeriod || $students->isEmpty()) {
            return;
        }

        $firstGroup = $groups['Terlambat Mengikuti Ujian Tanpa Izin'];
        $firstSanction = $sanctions['Teguran Lisan'];
        $secondGroup = $groups['Plagiasi Tugas Kuliah'];
        $secondSanction = $sanctions['Surat Peringatan 2 (SP-2) & Kerja Sosial'];

        StudentViolation::query()->updateOrCreate(
            [
                'student_id' => $students[0]->getKey(),
                'ref_academic_period_id' => $period->getKey(),
                'name' => 'Keterlambatan Ujian Tengah Semester Mata Kuliah Basis Data',
            ],
            [
                'student_violation_type_id' => $light->getKey(),
                'student_violation_group_id' => $firstGroup->getKey(),
                'student_violation_sanction_id' => $firstSanction->getKey(),
                'location' => 'Gedung Kuliah Umum Ruang 204',
                'violation_date' => '2026-10-21',
                'points' => (int) $firstGroup->points,
                'supporting_file_path' => null,
                'is_valid' => true,
                'validated_by' => $validator?->getKey(),
                'validated_at' => now()->subDays(4),
            ],
        );

        $secondStudent = $students[min(1, $students->count() - 1)];

        StudentViolation::query()->updateOrCreate(
            [
                'student_id' => $secondStudent->getKey(),
                'ref_academic_period_id' => $period->getKey(),
                'name' => 'Indikasi Kemiripan Laporan Praktikum Pemrograman Web',
            ],
            [
                'student_violation_type_id' => $medium->getKey(),
                'student_violation_group_id' => $secondGroup->getKey(),
                'student_violation_sanction_id' => $secondSanction->getKey(),
                'location' => 'Laboratorium Komputer Terpadu',
                'violation_date' => '2026-11-09',
                'points' => (int) $secondGroup->points,
                'supporting_file_path' => null,
                'is_valid' => false,
                'validated_by' => null,
                'validated_at' => null,
            ],
        );
    }
}
