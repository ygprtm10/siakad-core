<?php

namespace Database\Seeders;

use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramGraduateProfile;
use App\Models\Academic\UniversityCpl;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\OutcomeManagementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently seeds sanitized OBE Outcome Management baseline data:
 * - 1 active University-level General CPL (CPLU01, curriculum_year 2026, faculty_id null)
 *   and 1 Faculty-level General CPL (CPLF01, curriculum_year 2026, first seeded Faculty)
 *   so Tahun Kurikulum > CPL Umum and Manajemen Capaian > Manajemen CPL sync immediately.
 * - 3 Graduate Profiles (PL1, PL2, PL-03) and 4 StudyProgramCpls (CPL-01..CPL-04) on S1 - Manajemen (2026)
 *   (falling back to the first seeded 2026 curriculum if absent), while keeping other curricula at 0
 *   so mixed completion badge states appear cleanly.
 */
class OutcomeManagementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (
            ! Schema::hasTable('university_cpls')
            || ! Schema::hasTable('study_program_graduate_profiles')
            || ! Schema::hasTable('study_program_cpls')
            || ! Schema::hasTable('study_program_curricula')
        ) {
            return;
        }

        // Backfill legacy null-year CPLU01 row cleanly before upserting year-scoped General CPLs.
        UniversityCpl::query()
            ->where('code', 'CPLU01')
            ->whereNull('curriculum_year')
            ->update([
                'curriculum_year' => '2026',
                'faculty_id' => null,
            ]);

        UniversityCpl::query()->updateOrCreate(
            [
                'curriculum_year' => '2026',
                'code' => 'CPLU01',
            ],
            [
                'faculty_id' => null,
                'description_id' => 'Mampu menerapkan nilai etika, profesionalisme, dan tanggung jawab sosial.',
                'description_en' => 'Able to apply ethical values, professionalism, and social responsibility.',
                'target_score' => 70.00,
                'category' => OutcomeManagementService::CATEGORY_ATTITUDE,
                'is_active' => true,
            ],
        );

        $firstFaculty = Schema::hasTable('ref_faculties')
            ? Faculty::query()->orderBy('id')->first()
            : null;

        if ($firstFaculty instanceof Faculty) {
            UniversityCpl::query()->updateOrCreate(
                [
                    'curriculum_year' => '2026',
                    'code' => 'CPLF01',
                ],
                [
                    'faculty_id' => $firstFaculty->getKey(),
                    'description_id' => 'Mampu menerapkan prinsip kolaborasi dan keilmuan lintas program studi di tingkat fakultas.',
                    'description_en' => 'Able to apply cross-study-program collaboration and interdisciplinary scientific principles at the faculty level.',
                    'target_score' => 70.00,
                    'category' => OutcomeManagementService::CATEGORY_GENERAL_SKILL,
                    'is_active' => true,
                ],
            );
        }

        $curriculum = $this->resolveTargetCurriculum();

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return;
        }

        $profiles = [
            [
                'code' => 'PL1',
                'name' => 'Manajer Keuangan & SDM Digital',
                'description_id' => 'Mampu mengelola operasional keuangan, penganggaran, serta pengembangan sumber daya manusia berbasis teknologi digital secara etis dan akuntabel.',
                'description_en' => 'Able to manage financial operations, budgeting, and digital-based human resource development ethically and accountably.',
                'profession' => 'Manajer Keuangan, Manajer SDM, Analis Operasional Bisnis',
                'sort_order' => 1,
            ],
            [
                'code' => 'PL2',
                'name' => 'Wirausahawan Ekonomi Kreatif',
                'description_id' => 'Mampu merancang, mengembangkan, dan mengelola model bisnis inovatif yang berdaya saing pada sektor ekonomi kreatif serta usaha berbasis digital.',
                'description_en' => 'Able to design, develop, and manage competitive innovative business models in the creative economy and digital enterprise sectors.',
                'profession' => 'Wirausahawan, Pendiri Startup, Pengembang Bisnis Kreatif',
                'sort_order' => 2,
            ],
            [
                'code' => 'PL-03',
                'name' => 'Konsultan Bisnis',
                'description_id' => 'Mampu menganalisis permasalahan strategis organisasi serta merumuskan rekomendasi solusi manajerial berbasis data dan riset bisnis.',
                'description_en' => 'Able to analyze organizational strategic challenges and formulate data-driven managerial recommendations.',
                'profession' => 'Konsultan Manajemen, Analis Bisnis, Perencana Strategis',
                'sort_order' => 3,
            ],
        ];

        foreach ($profiles as $profile) {
            StudyProgramGraduateProfile::query()->updateOrCreate(
                [
                    'study_program_curriculum_id' => $curriculum->getKey(),
                    'code' => $profile['code'],
                ],
                [
                    'name' => $profile['name'],
                    'description_id' => $profile['description_id'],
                    'description_en' => $profile['description_en'],
                    'profession' => $profile['profession'],
                    'sort_order' => $profile['sort_order'],
                ],
            );
        }

        $cpls = [
            [
                'code' => 'CPL-01',
                'description_id' => 'Bertakwa kepada Tuhan Yang Maha Esa, menjunjung tinggi nilai kemanusiaan, etika bisnis, dan tanggung jawab sosial dalam menjalankan tugas profesional.',
                'description_en' => 'Demonstrate devotion, humanitarian values, business ethics, and social responsibility in professional practice.',
                'category' => OutcomeManagementService::CATEGORY_ATTITUDE,
                'sort_order' => 1,
            ],
            [
                'code' => 'CPL-02',
                'description_id' => 'Mampu menerapkan pemikiran logis, kritis, sistematis, dan inovatif dalam pengembangan ilmu manajemen serta pengambilan keputusan bisnis.',
                'description_en' => 'Apply logical, critical, systematic, and innovative thinking in management science and business decision-making.',
                'category' => OutcomeManagementService::CATEGORY_GENERAL_SKILL,
                'sort_order' => 2,
            ],
            [
                'code' => 'CPL-03',
                'description_id' => 'Menguasai konsep teoritis bidang manajemen keuangan, pemasaran, operasional, dan sumber daya manusia secara mendalam.',
                'description_en' => 'Master comprehensive theoretical concepts across financial, marketing, operations, and human resource management.',
                'category' => OutcomeManagementService::CATEGORY_KNOWLEDGE,
                'sort_order' => 3,
            ],
            [
                'code' => 'CPL-04',
                'description_id' => 'Mampu menganalisis data bisnis dan menyusun perencanaan strategis perusahaan menggunakan perangkat analitik dan teknologi informasi terkini.',
                'description_en' => 'Analyze business data and formulate corporate strategic plans using modern analytics tools and information technology.',
                'category' => OutcomeManagementService::CATEGORY_SPECIFIC_SKILL,
                'sort_order' => 4,
            ],
        ];

        foreach ($cpls as $cpl) {
            StudyProgramCpl::query()->updateOrCreate(
                [
                    'study_program_id' => $curriculum->study_program_id,
                    'curriculum_year' => $curriculum->curriculum_year,
                    'code' => $cpl['code'],
                ],
                [
                    'description_id' => $cpl['description_id'],
                    'description_en' => $cpl['description_en'],
                    'category' => $cpl['category'],
                    'sort_order' => $cpl['sort_order'],
                ],
            );
        }
    }

    /**
     * Resolve the seeded S1 - Manajemen (2026) StudyProgramCurriculum, falling back to the
     * first seeded 2026 curriculum if S1 - Manajemen is not present.
     */
    private function resolveTargetCurriculum(): ?StudyProgramCurriculum
    {
        $manajemenProgram = StudyProgram::query()
            ->withoutUnitScope()
            ->where(static function ($query): void {
                $query->whereIn('code', ['61201', 'MN'])
                    ->orWhereRaw('LOWER(TRIM(name)) IN (?, ?)', ['manajemen', 'management']);
            })
            ->orderByRaw("CASE WHEN degree_level = 'S1' THEN 0 ELSE 1 END")
            ->first();

        if ($manajemenProgram instanceof StudyProgram) {
            $manajemenCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $manajemenProgram->getKey())
                ->where('curriculum_year', '2026')
                ->first();

            if ($manajemenCurriculum instanceof StudyProgramCurriculum) {
                return $manajemenCurriculum;
            }
        }

        return StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('curriculum_year', '2026')
            ->orderBy('id')
            ->first();
    }
}
