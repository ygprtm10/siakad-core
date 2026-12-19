<?php

namespace Database\Seeders;

use App\Enums\CourseType;
use App\Models\Academic\Course;
use App\Models\Academic\CourseLecturer;
use App\Models\Academic\CourseRpsDeveloper;
use App\Models\Academic\Employee;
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
