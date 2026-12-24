<?php

namespace Database\Seeders;

use App\Enums\CourseType;
use App\Models\Academic\Course;
use App\Models\Academic\CourseCplMapping;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseLecturer;
use App\Models\Academic\CourseRps;
use App\Models\Academic\CourseRpsDeveloper;
use App\Models\Academic\Employee;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently ensures the 8 confirmed Jenis Mata Kuliah reference rows exist,
 * backfills course_type_id/credits/SKS breakdowns on existing courses, seeds the 6 sample
 * 2026 courses for S1 - Agribisnis and S1 - Agroteknologi when present in DB, and enriches
 * AB1102 with sanitized curriculum lock, SKS breakdown, and lecturer assignments.
 */
class CourseCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! Schema::hasTable('ref_course_types') || ! Schema::hasTable('academic_courses')) {
            return;
        }

        $kuliahType = $this->ensureCourseTypes();
        $this->ensureMeetingTypes();
        $this->backfillExistingCourses($kuliahType);
        $this->seedSampleCatalogCourses($kuliahType);
        $this->seedSampleCourseRpsData();
    }

    /**
     * Ensure the 4 canonical Daftar Jenis Pertemuan codes (A=UAS, K=Kuliah, P=Praktikum, T=UTS)
     * exist in ref_meeting_types without removing any older seeded meeting types.
     */
    private function ensureMeetingTypes(): void
    {
        if (! Schema::hasTable('ref_meeting_types')) {
            return;
        }

        $rows = [
            ['code' => 'A', 'name' => 'UAS', 'short_name' => 'UAS', 'is_exam' => true, 'counts_as_meeting' => true, 'is_system' => true],
            ['code' => 'K', 'name' => 'Kuliah', 'short_name' => 'K', 'is_exam' => false, 'counts_as_meeting' => true, 'is_system' => true],
            ['code' => 'P', 'name' => 'Praktikum', 'short_name' => 'P', 'is_exam' => false, 'counts_as_meeting' => true, 'is_system' => false],
            ['code' => 'T', 'name' => 'UTS', 'short_name' => 'UTS', 'is_exam' => true, 'counts_as_meeting' => true, 'is_system' => true],
        ];

        foreach ($rows as $row) {
            RefMeetingType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'short_name' => $row['short_name'],
                    'is_exam' => $row['is_exam'],
                    'counts_as_meeting' => $row['counts_as_meeting'],
                    'is_system' => $row['is_system'],
                ],
            );
        }
    }

    /**
     * Ensure the 8 confirmed Jenis Mata Kuliah rows exist without deleting existing rows.
     */
    private function ensureCourseTypes(): RefCourseType
    {
        $rows = [
            ['code' => 'A', 'name' => 'Kuliah', 'is_system' => false],
            ['code' => 'KL', 'name' => 'Kuliah Kerja Lapangan', 'is_system' => false],
            ['code' => 'KP', 'name' => 'Kuliah dan Praktikum', 'is_system' => false],
            ['code' => 'MG', 'name' => 'Magang Kerja', 'is_system' => false],
            ['code' => 'P', 'name' => 'Praktikum', 'is_system' => false],
            ['code' => 'PK', 'name' => 'Praktik Kerja', 'is_system' => false],
            ['code' => 'PS', 'name' => 'Proposal Skripsi', 'is_system' => false],
            ['code' => 'S', 'name' => 'Skripsi', 'is_system' => true],
        ];

        $kuliah = null;

        foreach ($rows as $row) {
            $existingByName = RefCourseType::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($row['name'])])
                ->first();

            $record = $existingByName instanceof RefCourseType
                ? $existingByName
                : RefCourseType::query()->updateOrCreate(
                    ['code' => $row['code']],
                    [
                        'name' => $row['name'],
                        'is_system' => $row['is_system'],
                    ],
                );

            if ($row['name'] === 'Kuliah') {
                $kuliah = $record;
            }
        }

        return $kuliah ?? RefCourseType::query()->firstOrFail();
    }

    /**
     * Backfill missing curriculum_year, credits, SKS components, and course_type_id on existing courses.
     */
    private function backfillExistingCourses(RefCourseType $kuliahType): void
    {
        Course::query()
            ->withoutUnitScope()
            ->get()
            ->each(static function (Course $course) use ($kuliahType): void {
                $updates = [];

                if ($course->course_type_id === null) {
                    $updates['course_type_id'] = $kuliahType->getKey();
                }

                if (trim((string) ($course->curriculum_year ?? '')) === '') {
                    $updates['curriculum_year'] = '2026';
                }

                if ((float) ($course->credits ?? 0) <= 0 && (int) ($course->total_credits ?? 0) > 0) {
                    $updates['credits'] = (float) $course->total_credits;
                }

                $sksSum = (float) ($course->sks_face_to_face ?? 0)
                    + (float) ($course->sks_practicum ?? 0)
                    + (float) ($course->sks_field_practice ?? 0)
                    + (float) ($course->sks_simulation ?? 0);

                if ($sksSum <= 0 && (float) ($updates['credits'] ?? $course->credits ?? 0) > 0) {
                    $theory = (int) ($course->theory_credits ?? 0);
                    $practice = (int) ($course->practice_credits ?? 0);

                    if ($theory + $practice > 0) {
                        $updates['sks_face_to_face'] = (float) $theory;
                        $updates['sks_practicum'] = (float) $practice;
                    } else {
                        $updates['sks_face_to_face'] = (float) ($updates['credits'] ?? $course->credits);
                    }
                }

                if ($updates !== []) {
                    $course->update($updates);
                }
            });
    }

    /**
     * Seed the 6 sample 2026 courses dynamically matched to S1 - Agribisnis and S1 - Agroteknologi,
     * enriching AB1102 with sanitized SKS breakdown, lock status, and dummy Employee assignments.
     */
    private function seedSampleCatalogCourses(RefCourseType $kuliahType): void
    {
        $agribisnis = $this->findStudyProgramByName('Agribisnis', 'S1');
        $agroteknologi = $this->findStudyProgramByName('Agroteknologi', 'S1');
        $dummyEmployee = Employee::query()->withoutUnitScope()->where('is_active', true)->orderBy('id')->first()
            ?? Employee::query()->withoutUnitScope()->orderBy('id')->first();

        $samples = [
            ['program' => $agribisnis, 'code' => 'AB1101', 'name' => 'Ekonomi Makro', 'credits' => 2.00],
            ['program' => $agribisnis, 'code' => 'AB1102', 'name' => 'Ekonomi Mikro', 'credits' => 2.00],
            ['program' => $agribisnis, 'code' => 'AB1103', 'name' => 'Dasar Budidaya Tanaman', 'credits' => 2.00],
            ['program' => $agribisnis, 'code' => 'AB1104', 'name' => 'Dasar Ilmu Tanah', 'credits' => 2.00],
            ['program' => $agribisnis, 'code' => 'AB1105', 'name' => 'Dasar-dasar Perlindungan Tanaman', 'credits' => 2.00],
            ['program' => $agroteknologi, 'code' => 'AT 1101', 'name' => 'Kimia Dasar', 'credits' => 3.00],
        ];

        foreach ($samples as $sample) {
            $program = $sample['program'];

            if (! $program instanceof StudyProgram) {
                continue;
            }

            $isAb1102 = $sample['code'] === 'AB1102';
            $creditsInt = (int) round((float) $sample['credits']);

            $attributes = [
                'name' => $sample['name'],
                'theory_credits' => $isAb1102 ? 1 : $creditsInt,
                'practice_credits' => $isAb1102 ? 1 : 0,
                'total_credits' => $creditsInt,
                'credits' => $sample['credits'],
                'sks_face_to_face' => $isAb1102 ? 1.00 : (float) $sample['credits'],
                'sks_practicum' => $isAb1102 ? 1.00 : 0.00,
                'sks_field_practice' => 0.00,
                'sks_simulation' => 0.00,
                'course_type' => CourseType::Mandatory,
                'course_type_id' => $kuliahType->getKey(),
                'is_active' => true,
                'is_mku' => $isAb1102,
                'default_semester' => $isAb1102 ? 1 : null,
                'is_locked_in_curriculum' => $isAb1102,
                'has_cpl' => false,
                'has_cpmk' => false,
            ];

            if ($isAb1102 && $dummyEmployee instanceof Employee) {
                $attributes['coordinator_id'] = $dummyEmployee->getKey();
            }

            $course = Course::query()->withoutUnitScope()->updateOrCreate(
                [
                    'curriculum_year' => '2026',
                    'code' => $sample['code'],
                    'study_program_id' => $program->getKey(),
                ],
                $attributes,
            );

            if ($isAb1102 && $dummyEmployee instanceof Employee) {
                if (Schema::hasTable('course_rps_developers')) {
                    CourseRpsDeveloper::query()->updateOrCreate(
                        [
                            'course_id' => $course->getKey(),
                            'employee_id' => $dummyEmployee->getKey(),
                        ],
                        ['sort_order' => 1],
                    );
                }

                if (Schema::hasTable('course_lecturers')) {
                    CourseLecturer::query()->updateOrCreate(
                        [
                            'course_id' => $course->getKey(),
                            'employee_id' => $dummyEmployee->getKey(),
                        ],
                        ['sort_order' => 1],
                    );
                }
            }
        }
    }

    /**
     * Seed rich sample CourseRps, CPL-PRODI mappings, CPMK, and Rencana Pembelajaran rows
     * on the primary seeded course (AB1101, falling back to the first active 2026 course)
     * so Kelas Kuliah > RPS and printable rep-rps immediately render complete data.
     */
    private function seedSampleCourseRpsData(): void
    {
        if (! Schema::hasTable('course_rps')) {
            return;
        }

        $course = Course::query()
            ->withoutUnitScope()
            ->where('curriculum_year', '2026')
            ->where('code', 'AB1101')
            ->first()
            ?? Course::query()
                ->withoutUnitScope()
                ->where('curriculum_year', '2026')
                ->where('is_active', true)
                ->orderBy('code')
                ->first();

        if (! $course instanceof Course) {
            return;
        }

        $dummyEmployee = Employee::query()->withoutUnitScope()->where('is_active', true)->orderBy('id')->first()
            ?? Employee::query()->withoutUnitScope()->orderBy('id')->first();

        if ($course->coordinator_id === null && $dummyEmployee instanceof Employee) {
            $course->update(['coordinator_id' => $dummyEmployee->getKey()]);
        }

        CourseRps::query()->updateOrCreate(
            ['course_id' => $course->getKey()],
            [
                'compiled_date' => '2026-08-24',
                'rps_version' => 'RPS-2026.1',
                'description_id' => '<p>Mata kuliah ini membahas konsep fundamental ekonomi makro mencakup pendapatan nasional, pertumbuhan ekonomi, inflasi, pengangguran, kebijakan fiskal, kebijakan moneter, serta keterkaitannya dengan sektor agribisnis nasional dan global.</p>',
                'objectives' => '<p>Mahasiswa mampu menganalisis indikator makroekonomi serta mengevaluasi dampak kebijakan fiskal dan moneter terhadap kinerja ekonomi nasional dan sektor agribisnis secara sistematis.</p>',
                'learning_materials' => '<ul><li>Konsep Dasar Ekonomi Makro dan Pengukuran Pendapatan Nasional (PDB/PNB)</li><li>Keseimbangan Pasar Barang, Pasar Uang, dan Model IS-LM</li><li>Inflasi, Pengangguran, dan Kurva Phillips</li><li>Kebijakan Fiskal, Kebijakan Moneter, dan Stabilisasi Ekonomi</li><li>Perdagangan Internasional, Nilai Tukar, dan Neraca Pembayaran</li></ul>',
                'primary_references' => '<ol><li>Mankiw, N. G. (2022). <em>Macroeconomics</em> (11th ed.). Worth Publishers.</li><li>Sukirno, S. (2019). <em>Makroekonomi: Teori Pengantar</em>. RajaGrafindo Persada.</li></ol>',
                'secondary_references' => '<ol><li>Blanchard, O. (2021). <em>Macroeconomics</em> (8th ed.). Pearson.</li><li>Laporan Perekonomian Indonesia — Bank Indonesia &amp; BPS.</li></ol>',
                'software_media' => '<p>Microsoft Excel, EViews / RStudio, LMS Kampus, dan Slide Presentasi Interaktif.</p>',
                'hardware_media' => '<p>Laptop/PC, Proyektor LCD, dan Papan Tulis Interaktif.</p>',
            ],
        );

        $hasCpl = false;

        if (Schema::hasTable('study_program_cpls') && Schema::hasTable('course_cpl_mappings')) {
            $cplSeeds = [
                [
                    'code' => 'CPL-01',
                    'description_id' => 'Mampu menerapkan pemikiran logis, kritis, sistematis, dan inovatif dalam menganalisis fenomena ekonomi dan kebijakan pembangunan.',
                    'description_en' => 'Able to apply logical, critical, systematic, and innovative thinking in analyzing economic phenomena and development policies.',
                    'category' => 'general_skill',
                    'sort_order' => 1,
                ],
                [
                    'code' => 'CPL-02',
                    'description_id' => 'Menguasai konsep teoritis ekonomi makro dan aplikasinya dalam pengambilan keputusan strategis sektor agribisnis.',
                    'description_en' => 'Master theoretical concepts of macroeconomics and their application in strategic decision-making in the agribusiness sector.',
                    'category' => 'knowledge',
                    'sort_order' => 2,
                ],
            ];

            foreach ($cplSeeds as $cplSeed) {
                $cpl = StudyProgramCpl::query()->updateOrCreate(
                    [
                        'study_program_id' => $course->study_program_id,
                        'curriculum_year' => $course->curriculum_year_label,
                        'code' => $cplSeed['code'],
                    ],
                    [
                        'description_id' => $cplSeed['description_id'],
                        'description_en' => $cplSeed['description_en'],
                        'category' => $cplSeed['category'],
                        'sort_order' => $cplSeed['sort_order'],
                    ],
                );

                CourseCplMapping::query()->firstOrCreate([
                    'course_id' => $course->getKey(),
                    'study_program_cpl_id' => $cpl->getKey(),
                ]);

                $hasCpl = true;
            }
        }

        $cpmkModels = [];

        if (Schema::hasTable('course_cpmks')) {
            $cpmkSeeds = [
                [
                    'code' => 'CPMK-1',
                    'description_id' => 'Mahasiswa mampu menjelaskan ruang lingkup ekonomi makro dan menghitung indikator pendapatan nasional.',
                    'description_en' => 'Students can explain the scope of macroeconomics and compute national income indicators.',
                    'sort_order' => 1,
                ],
                [
                    'code' => 'CPMK-2',
                    'description_id' => 'Mahasiswa mampu menganalisis dampak kebijakan fiskal dan moneter terhadap inflasi, pengangguran, dan pertumbuhan ekonomi.',
                    'description_en' => 'Students can analyze the impact of fiscal and monetary policy on inflation, unemployment, and economic growth.',
                    'sort_order' => 2,
                ],
            ];

            foreach ($cpmkSeeds as $cpmkSeed) {
                $cpmkModels[] = CourseCpmk::query()->updateOrCreate(
                    [
                        'course_id' => $course->getKey(),
                        'code' => $cpmkSeed['code'],
                    ],
                    [
                        'description_id' => $cpmkSeed['description_id'],
                        'description_en' => $cpmkSeed['description_en'],
                        'sort_order' => $cpmkSeed['sort_order'],
                    ],
                );
            }
        }

        if ($hasCpl || $cpmkModels !== []) {
            $course->update([
                'has_cpl' => $hasCpl || (bool) $course->has_cpl,
                'has_cpmk' => $cpmkModels !== [] || (bool) $course->has_cpmk,
            ]);
        }

        if (Schema::hasTable('course_learning_plans') && Schema::hasTable('ref_meeting_types')) {
            $kuliahType = RefMeetingType::query()->where('code', 'K')->first()
                ?? RefMeetingType::query()->orderBy('id')->first();

            if ($kuliahType instanceof RefMeetingType) {
                $planSeeds = [
                    [
                        'session_number' => 1,
                        'material_id' => '<p>Kontrak Perkuliahan, Ruang Lingkup Ekonomi Makro, dan Aliran Melingkar Pendapatan.</p>',
                        'assessment_indicator' => '<p>Ketepatan menjelaskan perbedaan ekonomi mikro dan makro serta komponen aliran pendapatan nasional.</p>',
                        'assessment_criteria' => '<p>Partisipasi diskusi kelas &amp; kuis pemahaman konsep.</p>',
                        'offline_method' => '<p>Ceramah interaktif dan diskusi studi kasus (2x50 menit).</p>',
                        'online_method' => '<p>Forum diskusi &amp; bahan bacaan terstruktur di LMS.</p>',
                        'assessment_weight' => 5.00,
                        'cpmk_index' => 0,
                    ],
                    [
                        'session_number' => 2,
                        'material_id' => '<p>Pengukuran Pendapatan Nasional: PDB Nominal, PDB Riil, Deflator PDB, dan Indeks Harga Konsumen.</p>',
                        'assessment_indicator' => '<p>Ketepatan menghitung PDB dengan pendekatan produksi, pendapatan, dan pengeluaran.</p>',
                        'assessment_criteria' => '<p>Rubrik penilaian latihan soal analisis data BPS.</p>',
                        'offline_method' => '<p>Problem-Based Learning menggunakan data makroekonomi aktual (2x50 menit).</p>',
                        'online_method' => '<p>Pengumpulan lembar kerja perhitungan di LMS.</p>',
                        'assessment_weight' => 10.00,
                        'cpmk_index' => 1,
                    ],
                ];

                foreach ($planSeeds as $planSeed) {
                    $plan = CourseLearningPlan::query()->updateOrCreate(
                        [
                            'course_id' => $course->getKey(),
                            'session_number' => $planSeed['session_number'],
                        ],
                        [
                            'meeting_type_id' => $kuliahType->getKey(),
                            'material_id' => $planSeed['material_id'],
                            'assessment_indicator' => $planSeed['assessment_indicator'],
                            'assessment_criteria' => $planSeed['assessment_criteria'],
                            'offline_method' => $planSeed['offline_method'],
                            'online_method' => $planSeed['online_method'],
                            'assessment_weight' => $planSeed['assessment_weight'],
                        ],
                    );

                    $cpmk = $cpmkModels[$planSeed['cpmk_index']] ?? null;

                    if ($cpmk instanceof CourseCpmk && Schema::hasTable('course_learning_plan_cpmks')) {
                        $plan->cpmks()->syncWithoutDetaching([$cpmk->getKey()]);
                    }
                }
            }
        }
    }

    /**
     * Resolve a study program dynamically by name and preferred degree level.
     */
    private function findStudyProgramByName(string $name, string $preferredDegreeLevel): ?StudyProgram
    {
        $needle = mb_strtolower(trim($name));

        return StudyProgram::query()
            ->withoutUnitScope()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$needle])
            ->where('degree_level', $preferredDegreeLevel)
            ->first()
            ?? StudyProgram::query()
                ->withoutUnitScope()
                ->whereRaw('LOWER(name) LIKE ?', ['%'.$needle.'%'])
                ->orderByRaw('CASE WHEN degree_level = ? THEN 0 ELSE 1 END', [$preferredDegreeLevel])
                ->first();
    }
}
