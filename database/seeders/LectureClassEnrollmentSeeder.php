<?php

namespace Database\Seeders;

use App\Models\Academic\CurriculumLevelGradeScale;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\Student;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Services\Academic\LectureClassGradingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for Pemutihan Nilai (set-pemutihannilai) and
 * Kelas Kuliah > Nilai Perkuliahan (nilai-perkuliahan).
 *
 * - Ensures the 2026 S1 grade scale has 1 default grade (C / 2.00) marked is_default = true
 *   so Pemutihan Nilai immediately displays a non-blank Nilai Default badge and Set Nilai works.
 * - Picks 3 seeded LectureClass records dynamically, initializes their 4-component evaluation
 *   composition (TUGAS INDIVIDU 20%, UTS 30%, UAS 40%, KEHADIRAN 10%), and seeds 6 sanitized
 *   dummy student enrollments per class (leaving 2 rows unscored so "Belum mengikuti ..." appears).
 * - Syncs enrolled_count cleanly on each seeded class to match actual enrollment count.
 */
class LectureClassEnrollmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (
            ! Schema::hasTable('lecture_classes')
            || ! Schema::hasTable('lecture_class_enrollments')
            || ! Schema::hasTable('lecture_class_student_scores')
        ) {
            return;
        }

        $this->ensureDefaultGradeScaleFor2026();

        $gradingService = app(LectureClassGradingService::class);
        $gradingService->clearScaleCache();

        $classes = LectureClass::query()
            ->withoutUnitScope()
            ->with(['course.courseType', 'studyProgram'])
            ->where('curriculum_year', '2026')
            ->orderBy('is_grade_locked')
            ->orderBy('id')
            ->take(3)
            ->get();

        if ($classes->isEmpty()) {
            $classes = LectureClass::query()
                ->withoutUnitScope()
                ->with(['course.courseType', 'studyProgram'])
                ->orderBy('is_grade_locked')
                ->orderBy('id')
                ->take(3)
                ->get();
        }

        if ($classes->isEmpty()) {
            return;
        }

        // Sanitized generic Indonesian dummy students (never copied from real screenshots)
        $dummyStudents = [
            ['nim' => '202601001', 'name' => 'Ahmad Fauzi', 'attendance_pct' => 0.00, 'mode' => 'empty'],
            ['nim' => '202601002', 'name' => 'Siti Rahmawati', 'attendance_pct' => 0.00, 'mode' => 'empty'],
            ['nim' => '202601003', 'name' => 'Budi Santoso', 'attendance_pct' => 87.50, 'mode' => 'partial'],
            ['nim' => '202601004', 'name' => 'Dewi Kartika', 'attendance_pct' => 93.75, 'mode' => 'full_high'],
            ['nim' => '202601005', 'name' => 'Rizky Pratama', 'attendance_pct' => 81.25, 'mode' => 'full_mid'],
            ['nim' => '202601006', 'name' => 'Putri Wulandari', 'attendance_pct' => 0.00, 'mode' => 'empty'],
        ];

        $studentsByNim = Schema::hasTable('academic_students')
            ? Student::query()
                ->withoutUnitScope()
                ->whereIn('nim', array_column($dummyStudents, 'nim'))
                ->get()
                ->keyBy('nim')
            : collect();

        foreach ($classes as $classIndex => $class) {
            $components = $gradingService->ensureClassEvaluationComponents($class);
            $scales = $gradingService->resolveClassGradeScales($class);
            $meetingCount = max(1, (int) ($class->meeting_count ?: 16));

            foreach ($dummyStudents as $studentIndex => $student) {
                /** @var Student|null $studentRecord */
                $studentRecord = $studentsByNim->get($student['nim']);
                $attendedCount = $student['attendance_pct'] > 0
                    ? (int) round(($student['attendance_pct'] / 100) * $meetingCount)
                    : 0;

                $enrollment = LectureClassEnrollment::query()->updateOrCreate(
                    [
                        'lecture_class_id' => $class->getKey(),
                        'student_nim' => $student['nim'],
                    ],
                    [
                        'student_id' => $studentRecord?->getKey(),
                        'student_name' => $studentRecord instanceof Student ? (string) $studentRecord->full_name : $student['name'],
                        'study_program_id' => $studentRecord?->study_program_id ?? $class->study_program_id,
                        'entry_year' => $studentRecord instanceof Student ? (string) $studentRecord->getCohortYear() : '2026',
                        'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                        'attended_sessions_count' => $attendedCount,
                        'attendance_pct' => $student['attendance_pct'],
                    ],
                );

                // On the second seeded class keep all rows unscored so bulk Pemutihan Nilai has clean targets
                $effectiveMode = $classIndex === 1 ? 'empty' : $student['mode'];

                if ($effectiveMode === 'empty') {
                    continue;
                }

                $orderedComponents = $components->values();

                if ($effectiveMode === 'partial') {
                    // Seed only first 2 components (e.g. TUGAS INDIVIDU & UTS) so partial missing note shows
                    foreach ($orderedComponents->take(2) as $compIndex => $component) {
                        LectureClassStudentScore::query()->firstOrCreate(
                            [
                                'lecture_class_enrollment_id' => $enrollment->getKey(),
                                'lecture_class_evaluation_component_id' => $component->getKey(),
                            ],
                            [
                                'score' => $compIndex === 0 ? 78.00 : 74.00,
                                'is_whitened' => false,
                            ],
                        );
                    }
                } elseif ($effectiveMode === 'full_high' || $effectiveMode === 'full_mid') {
                    $baseScores = $effectiveMode === 'full_high'
                        ? [88.00, 84.00, 90.00, 95.00]
                        : [72.00, 70.00, 75.00, 82.00];

                    foreach ($orderedComponents as $compIndex => $component) {
                        $scoreValue = $baseScores[$compIndex] ?? (75.00 + (($studentIndex + $classIndex) % 5));

                        LectureClassStudentScore::query()->firstOrCreate(
                            [
                                'lecture_class_enrollment_id' => $enrollment->getKey(),
                                'lecture_class_evaluation_component_id' => $component->getKey(),
                            ],
                            [
                                'score' => $scoreValue,
                                'is_whitened' => false,
                            ],
                        );
                    }
                }

                $gradingService->recalculateEnrollmentGrade($enrollment, $components, $scales);
            }

            // Sync LectureClass.enrolled_count cleanly to actual seeded enrollment count
            $actualCount = $class->enrollments()->count();
            $class->update(['enrolled_count' => $actualCount]);
        }
    }

    /**
     * Mark grade 'C' (2.00) as is_default = true on the 2026 S1 university-level grade scale
     * when no grade is currently marked default, so Pemutihan Nilai immediately shows a non-blank
     * Nilai Default badge and Set Nilai can whiten empty grades out of the box.
     */
    private function ensureDefaultGradeScaleFor2026(): void
    {
        if (
            ! Schema::hasTable('curriculum_level_grade_scales')
            || ! Schema::hasTable('ref_university_education_levels')
        ) {
            return;
        }

        $s1Level = RefUniversityEducationLevel::query()
            ->whereRaw("UPPER(TRIM(degree_code)) = 'S1'")
            ->first()
            ?? RefUniversityEducationLevel::query()->orderBy('id')->first();

        if (! $s1Level instanceof RefUniversityEducationLevel) {
            return;
        }

        $hasAnyDefault = CurriculumLevelGradeScale::query()
            ->where('curriculum_year', '2026')
            ->where('education_level_id', $s1Level->getKey())
            ->whereNull('ref_academic_period_id')
            ->where('is_default', true)
            ->exists();

        if ($hasAnyDefault) {
            return;
        }

        // Default grade C (2.00, 40.00..59.99) seeded for immediate Pemutihan Nilai testing
        CurriculumLevelGradeScale::query()
            ->where('curriculum_year', '2026')
            ->where('education_level_id', $s1Level->getKey())
            ->whereNull('ref_academic_period_id')
            ->where('grade', 'C')
            ->update(['is_default' => true]);
    }
}
