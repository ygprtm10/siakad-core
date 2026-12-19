<?php

namespace Database\Seeders;

use App\Enums\CourseType;
use App\Models\Academic\Course;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently seeds Study Program Curriculum (Kurikulum Prodi) headers for 2026
 * across matching existing study programs without creating duplicate study programs,
 * and populates the 9 canonical Semester 1 courses for S1 - Teknik Lingkungan (2026)
 * yielding Distribusi SKS: Wajib = 20, Pilihan = 0, Total = 20, Aktif = 9, Nonaktif = 0.
 */
class StudyProgramCurriculumSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (
            ! Schema::hasTable('ref_study_programs')
            || ! Schema::hasTable('academic_courses')
            || ! Schema::hasTable('study_program_curricula')
            || ! Schema::hasTable('study_program_curriculum_courses')
        ) {
            return;
        }

        $kuliahTypeId = $this->resolveKuliahCourseTypeId();

        $targetLookups = [
            ['codes' => ['352045'], 'names' => ['Teknik Lingkungan'], 'degree' => 'S1'],
            ['codes' => ['54201'], 'names' => ['Agribisnis'], 'degree' => 'S1'],
            ['codes' => ['54211'], 'names' => ['Agroteknologi'], 'degree' => 'S1'],
            ['codes' => ['54242'], 'names' => ['Manajemen Sumber Daya Perairan'], 'degree' => 'S1'],
            ['codes' => ['57201', 'SI'], 'names' => ['Sistem Informasi', 'Information Systems'], 'degree' => 'S1'],
            ['codes' => ['61201', 'MN'], 'names' => ['Manajemen', 'Management'], 'degree' => 'S1'],
        ];

        $teknikLingkungan = null;
        $agribisnis = null;

        foreach ($targetLookups as $lookup) {
            $program = $this->findStudyProgram($lookup['codes'], $lookup['names'], $lookup['degree']);

            if (! $program instanceof StudyProgram) {
                continue;
            }

            $curriculum = StudyProgramCurriculum::query()->withoutUnitScope()->firstOrCreate([
                'study_program_id' => $program->getKey(),
                'curriculum_year' => '2026',
            ]);

            if (in_array('Teknik Lingkungan', $lookup['names'], true)) {
                $teknikLingkungan = [
                    'program' => $program,
                    'curriculum' => $curriculum,
                ];
            }

            if (in_array('Agribisnis', $lookup['names'], true)) {
                $agribisnis = $program;
            }
        }

        if ($teknikLingkungan !== null) {
            $this->seedTeknikLingkunganCourses(
                program: $teknikLingkungan['program'],
                curriculum: $teknikLingkungan['curriculum'],
                kuliahTypeId: $kuliahTypeId,
            );

            $this->seedPriorYearSampleCourses(
                program: $teknikLingkungan['program'],
                curriculumYear: '2022',
                courses: [
                    ['code' => 'NU6W001', 'name' => 'Bahasa Inggris 1', 'credits' => 2.00, 'is_mku' => true],
                    ['code' => 'NU2W003', 'name' => 'Bahasa Indonesia', 'credits' => 2.00, 'is_mku' => true],
                    ['code' => 'TL2202', 'name' => 'Fisika Dasar I', 'credits' => 3.00, 'is_mku' => false],
                    ['code' => 'TL2203', 'name' => 'Kimia Dasar', 'credits' => 3.00, 'is_mku' => false],
                ],
                kuliahTypeId: $kuliahTypeId,
            );
        }

        if ($agribisnis instanceof StudyProgram) {
            $this->seedPriorYearSampleCourses(
                program: $agribisnis,
                curriculumYear: '2022',
                courses: [
                    ['code' => 'AB2201', 'name' => 'Ekonomi Makro', 'credits' => 2.00, 'is_mku' => false],
                    ['code' => 'AB2202', 'name' => 'Ekonomi Mikro', 'credits' => 2.00, 'is_mku' => false],
                    ['code' => 'AB2203', 'name' => 'Dasar Budidaya Tanaman', 'credits' => 2.00, 'is_mku' => false],
                    ['code' => 'AB2204', 'name' => 'Dasar Ilmu Tanah', 'credits' => 2.00, 'is_mku' => false],
                ],
                kuliahTypeId: $kuliahTypeId,
            );
        }
    }

    /**
     * Seed the 9 visible Semester 1 courses (2026) for S1 - Teknik Lingkungan and attach them
     * to its 2026 StudyProgramCurriculum (Wajib = 20 SKS, Pilihan = 0, Total = 20, Aktif = 9).
     */
    private function seedTeknikLingkunganCourses(
        StudyProgram $program,
        StudyProgramCurriculum $curriculum,
        ?int $kuliahTypeId,
    ): void {
        $courses = [
            ['code' => 'NU6W001', 'name' => 'Bahasa Inggris 1', 'credits' => 2.00, 'is_mku' => true],
            ['code' => 'NU6W003', 'name' => 'Bahasa Indonesia', 'credits' => 2.00, 'is_mku' => true],
            ['code' => 'NU6W004', 'name' => 'Pendidikan Pancasila', 'credits' => 2.00, 'is_mku' => true],
            ['code' => 'NU6W006', 'name' => 'Pendidikan Agama', 'credits' => 2.00, 'is_mku' => true],
            ['code' => 'NU6W007', 'name' => 'Aswaja 1', 'credits' => 2.00, 'is_mku' => true],
            ['code' => 'TL 1101', 'name' => 'Matematika 1', 'credits' => 2.00, 'is_mku' => false],
            ['code' => 'TL 1102', 'name' => 'Fisika Dasar', 'credits' => 3.00, 'is_mku' => false],
            ['code' => 'TL 1103', 'name' => 'Kimia Dasar', 'credits' => 3.00, 'is_mku' => false],
            ['code' => 'TL 1104', 'name' => 'Pengantar Teknik Lingkungan', 'credits' => 2.00, 'is_mku' => false],
        ];

        foreach ($courses as $definition) {
            $creditsFloat = (float) $definition['credits'];
            $creditsInt = (int) round($creditsFloat);

            $course = Course::query()->withoutUnitScope()->updateOrCreate(
                [
                    'curriculum_year' => '2026',
                    'code' => $definition['code'],
                    'study_program_id' => $program->getKey(),
                ],
                [
                    'name' => $definition['name'],
                    'theory_credits' => $creditsInt,
                    'practice_credits' => 0,
                    'total_credits' => $creditsInt,
                    'credits' => $creditsFloat,
                    'sks_face_to_face' => $creditsFloat,
                    'sks_practicum' => 0.00,
                    'sks_field_practice' => 0.00,
                    'sks_simulation' => 0.00,
                    'course_type' => CourseType::Mandatory,
                    'course_type_id' => $kuliahTypeId,
                    'is_active' => true,
                    'is_mku' => (bool) $definition['is_mku'],
                    'default_semester' => 1,
                ],
            );

            StudyProgramCurriculumCourse::query()->updateOrCreate(
                [
                    'study_program_curriculum_id' => $curriculum->getKey(),
                    'course_id' => $course->getKey(),
                ],
                [
                    'semester' => 1,
                    'min_grade' => 'C',
                    'is_mandatory' => true,
                    'is_package' => false,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed realistic prior-year curriculum courses (e.g. 2022) when the study program has no
     * courses yet in that prior year, enabling immediate Ekivalensi Mata Kuliah Rekomendasi
     * demonstrations without altering any 2026 curriculum counts.
     *
     * @param  list<array{code: string, name: string, credits: float, is_mku: bool}>  $courses
     */
    private function seedPriorYearSampleCourses(
        StudyProgram $program,
        string $curriculumYear,
        array $courses,
        ?int $kuliahTypeId,
    ): void {
        $hasExistingPriorCourses = Course::query()
            ->withoutUnitScope()
            ->where('study_program_id', $program->getKey())
            ->where('curriculum_year', $curriculumYear)
            ->exists();

        $priorCurriculum = StudyProgramCurriculum::query()->withoutUnitScope()->firstOrCreate([
            'study_program_id' => $program->getKey(),
            'curriculum_year' => $curriculumYear,
        ]);

        if ($hasExistingPriorCourses) {
            return;
        }

        foreach ($courses as $definition) {
            $creditsFloat = (float) $definition['credits'];
            $creditsInt = (int) round($creditsFloat);

            $course = Course::query()->withoutUnitScope()->updateOrCreate(
                [
                    'curriculum_year' => $curriculumYear,
                    'code' => $definition['code'],
                    'study_program_id' => $program->getKey(),
                ],
                [
                    'name' => $definition['name'],
                    'theory_credits' => $creditsInt,
                    'practice_credits' => 0,
                    'total_credits' => $creditsInt,
                    'credits' => $creditsFloat,
                    'sks_face_to_face' => $creditsFloat,
                    'sks_practicum' => 0.00,
                    'sks_field_practice' => 0.00,
                    'sks_simulation' => 0.00,
                    'course_type' => CourseType::Mandatory,
                    'course_type_id' => $kuliahTypeId,
                    'is_active' => true,
                    'is_mku' => (bool) $definition['is_mku'],
                    'default_semester' => 1,
                ],
            );

            StudyProgramCurriculumCourse::query()->updateOrCreate(
                [
                    'study_program_curriculum_id' => $priorCurriculum->getKey(),
                    'course_id' => $course->getKey(),
                ],
                [
                    'semester' => 1,
                    'min_grade' => 'C',
                    'is_mandatory' => true,
                    'is_package' => false,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Resolve the "Kuliah" RefCourseType ID if ref_course_types is populated.
     */
    private function resolveKuliahCourseTypeId(): ?int
    {
        if (! Schema::hasTable('ref_course_types')) {
            return null;
        }

        $id = RefCourseType::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', ['kuliah'])
            ->value('id')
            ?? RefCourseType::query()->orderBy('id')->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Look up an existing StudyProgram dynamically by known codes or names without creating duplicates.
     *
     * @param  list<string>  $codes
     * @param  list<string>  $names
     */
    private function findStudyProgram(array $codes, array $names, string $preferredDegree): ?StudyProgram
    {
        if ($codes !== []) {
            $byCode = StudyProgram::query()
                ->withoutUnitScope()
                ->whereIn('code', $codes)
                ->orderByRaw('CASE WHEN degree_level = ? THEN 0 ELSE 1 END', [$preferredDegree])
                ->first();

            if ($byCode instanceof StudyProgram) {
                return $byCode;
            }
        }

        foreach ($names as $name) {
            $needle = mb_strtolower(trim($name));

            $exact = StudyProgram::query()
                ->withoutUnitScope()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$needle])
                ->orderByRaw('CASE WHEN degree_level = ? THEN 0 ELSE 1 END', [$preferredDegree])
                ->first();

            if ($exact instanceof StudyProgram) {
                return $exact;
            }
        }

        return null;
    }
}
