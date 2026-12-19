<?php

namespace Database\Seeders;

use App\Enums\CourseType;
use App\Models\Academic\Course;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently ensures the 8 confirmed Jenis Mata Kuliah reference rows exist,
 * backfills course_type_id/credits on existing courses, and seeds the 6 sample
 * 2026 courses for S1 - Agribisnis and S1 - Agroteknologi when present in DB.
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
        $this->backfillExistingCourses($kuliahType);
        $this->seedSampleCatalogCourses($kuliahType);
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
     * Backfill missing curriculum_year, credits, and course_type_id on previously seeded courses.
     */
    private function backfillExistingCourses(RefCourseType $kuliahType): void
    {
        Course::query()
            ->withoutUnitScope()
            ->where(static function ($query): void {
                $query->whereNull('course_type_id')
                    ->orWhereNull('curriculum_year')
                    ->orWhere('curriculum_year', '')
                    ->orWhere('credits', 0);
            })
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

                if ($updates !== []) {
                    $course->update($updates);
                }
            });
    }

    /**
     * Seed the 6 sample 2026 courses dynamically matched to S1 - Agribisnis and S1 - Agroteknologi,
     * skipping gracefully when either study program is absent in ref_study_programs.
     */
    private function seedSampleCatalogCourses(RefCourseType $kuliahType): void
    {
        $agribisnis = $this->findStudyProgramByName('Agribisnis', 'S1');
        $agroteknologi = $this->findStudyProgramByName('Agroteknologi', 'S1');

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

            $creditsInt = (int) round((float) $sample['credits']);

            Course::query()->withoutUnitScope()->updateOrCreate(
                [
                    'curriculum_year' => '2026',
                    'code' => $sample['code'],
                    'study_program_id' => $program->getKey(),
                ],
                [
                    'name' => $sample['name'],
                    'theory_credits' => $creditsInt,
                    'practice_credits' => 0,
                    'total_credits' => $creditsInt,
                    'credits' => $sample['credits'],
                    'course_type' => CourseType::Mandatory,
                    'course_type_id' => $kuliahType->getKey(),
                    'is_active' => true,
                    'has_cpl' => false,
                    'has_cpmk' => false,
                ],
            );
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
