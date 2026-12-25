<?php

namespace Database\Seeders;

use App\Models\Academic\CurriculumLevelGradeScale;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassCompositionHistory;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\LectureClassStudentScoreLog;
use App\Models\Academic\Student;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\User;
use App\Services\Academic\LectureClassGradingService;
use App\Services\Academic\StudentTranscriptAndKhsService;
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
            ->orderBy('id')
            ->get();

        if ($classes->isEmpty()) {
            return;
        }

        // Sanitized generic Indonesian dummy students (never copied from real screenshots)
        $dummyStudents = [
            ['nim' => '202601001', 'name' => 'Ahmad Fauzi', 'attendance_pct' => 93.75, 'mode' => 'full_high'],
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

        $operatorUserId = Schema::hasTable('users')
            ? User::query()->orderBy('id')->value('id')
            : null;
        $hasScoreLogsTable = Schema::hasTable('lecture_class_student_score_logs');
        $hasCompHistoryTable = Schema::hasTable('lecture_class_composition_histories');

        foreach ($classes as $classIndex => $class) {
            $components = $gradingService->ensureClassEvaluationComponents($class);
            $scales = $gradingService->resolveClassGradeScales($class);
            $meetingCount = max(1, (int) ($class->meeting_count ?: 16));

            // Ensure realistic composition history rows exist idempotently
            if ($hasCompHistoryTable && $components->isNotEmpty()) {
                $snapshot = $gradingService->snapshotCompositionData($components);
                $existingHistoryCount = LectureClassCompositionHistory::query()
                    ->where('lecture_class_id', $class->getKey())
                    ->count();

                if ($existingHistoryCount === 0) {
                    LectureClassCompositionHistory::query()->create([
                        'lecture_class_id' => $class->getKey(),
                        'action_label' => 'menambahkan data proporsi nilai kelas',
                        'user_id' => $operatorUserId,
                        'old_data' => null,
                        'new_data' => $snapshot,
                        'recorded_at' => now()->subDays(14),
                    ]);
                } elseif ($operatorUserId !== null) {
                    LectureClassCompositionHistory::query()
                        ->where('lecture_class_id', $class->getKey())
                        ->whereNull('user_id')
                        ->update([
                            'user_id' => $operatorUserId,
                            'recorded_at' => now()->subDays(14),
                        ]);
                }

                // Add a realistic second diff row on the first class to showcase old_data vs new_data
                if ($classIndex === 0 && LectureClassCompositionHistory::query()->where('lecture_class_id', $class->getKey())->count() < 2) {
                    $previousSnapshot = [
                        ['name' => 'TUGAS INDIVIDU', 'weight' => '25.00'],
                        ['name' => 'UTS', 'weight' => '25.00'],
                        ['name' => 'UAS', 'weight' => '40.00'],
                        ['name' => 'KEHADIRAN', 'weight' => '10.00'],
                    ];

                    LectureClassCompositionHistory::query()->create([
                        'lecture_class_id' => $class->getKey(),
                        'action_label' => 'mengubah data proporsi nilai kelas',
                        'user_id' => $operatorUserId,
                        'old_data' => $previousSnapshot,
                        'new_data' => $snapshot,
                        'recorded_at' => now()->subDays(5),
                    ]);
                }
            }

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
                        $scoreVal = $compIndex === 0 ? 78.00 : 74.00;
                        LectureClassStudentScore::query()->firstOrCreate(
                            [
                                'lecture_class_enrollment_id' => $enrollment->getKey(),
                                'lecture_class_evaluation_component_id' => $component->getKey(),
                            ],
                            [
                                'score' => $scoreVal,
                                'is_whitened' => false,
                            ],
                        );

                        if (
                            $hasScoreLogsTable
                            && ! LectureClassStudentScoreLog::query()
                                ->where('lecture_class_enrollment_id', $enrollment->getKey())
                                ->where('lecture_class_evaluation_component_id', $component->getKey())
                                ->exists()
                        ) {
                            LectureClassStudentScoreLog::query()->create([
                                'lecture_class_id' => $class->getKey(),
                                'lecture_class_enrollment_id' => $enrollment->getKey(),
                                'lecture_class_evaluation_component_id' => $component->getKey(),
                                'previous_score' => null,
                                'new_score' => $scoreVal,
                                'source' => LectureClassStudentScoreLog::SOURCE_SIAKAD,
                                'changed_by' => $operatorUserId,
                                'changed_at' => now()->subDays(2)->subHours($compIndex),
                            ]);
                        }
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

                        if (
                            $hasScoreLogsTable
                            && ! LectureClassStudentScoreLog::query()
                                ->where('lecture_class_enrollment_id', $enrollment->getKey())
                                ->where('lecture_class_evaluation_component_id', $component->getKey())
                                ->exists()
                        ) {
                            // Seed 2 revisions on the first component of full_high so 'Terbaru' + previous entry both appear
                            if ($effectiveMode === 'full_high' && $compIndex === 0) {
                                $initialScore = max(0.0, $scoreValue - 6.00);
                                LectureClassStudentScoreLog::query()->create([
                                    'lecture_class_id' => $class->getKey(),
                                    'lecture_class_enrollment_id' => $enrollment->getKey(),
                                    'lecture_class_evaluation_component_id' => $component->getKey(),
                                    'previous_score' => null,
                                    'new_score' => $initialScore,
                                    'source' => LectureClassStudentScoreLog::SOURCE_SIAKAD,
                                    'changed_by' => $operatorUserId,
                                    'changed_at' => now()->subDays(4),
                                ]);

                                LectureClassStudentScoreLog::query()->create([
                                    'lecture_class_id' => $class->getKey(),
                                    'lecture_class_enrollment_id' => $enrollment->getKey(),
                                    'lecture_class_evaluation_component_id' => $component->getKey(),
                                    'previous_score' => $initialScore,
                                    'new_score' => $scoreValue,
                                    'source' => LectureClassStudentScoreLog::SOURCE_SIAKAD,
                                    'changed_by' => $operatorUserId,
                                    'changed_at' => now()->subDay(),
                                ]);
                            } else {
                                LectureClassStudentScoreLog::query()->create([
                                    'lecture_class_id' => $class->getKey(),
                                    'lecture_class_enrollment_id' => $enrollment->getKey(),
                                    'lecture_class_evaluation_component_id' => $component->getKey(),
                                    'previous_score' => null,
                                    'new_score' => $scoreValue,
                                    'source' => LectureClassStudentScoreLog::SOURCE_SIAKAD,
                                    'changed_by' => $operatorUserId,
                                    'changed_at' => now()->subDays(1)->subHours($compIndex),
                                ]);
                            }
                        }
                    }
                }

                $gradingService->recalculateEnrollmentGrade($enrollment, $components, $scales);
            }

            // Sync LectureClass.enrolled_count cleanly to actual seeded enrollment count
            $actualCount = $class->enrollments()->count();
            $classUpdates = ['enrolled_count' => $actualCount];

            // Lock and publish the 3rd seeded class (or 1st if fewer than 3 exist) so dummy
            // student 202601001 has both locked graded rows and unlocked/ungraded rows in 2026 Ganjil
            $lockTargetIndex = $classes->count() >= 3 ? 2 : 0;
            if ($classIndex === $lockTargetIndex && ! $class->is_grade_locked) {
                $classUpdates['is_grade_locked'] = true;
                $classUpdates['grade_locked_at'] = now()->subDay();
                $classUpdates['is_grade_published'] = true;
                $classUpdates['grade_published_at'] = now()->subDay();
            }

            $class->update($classUpdates);
        }

        // Recalculate transcript for the primary dummy student (202601001) so Transkrip & KHS
        // reflect real locked-course transcript data out of the box when transcript columns exist
        if (
            Schema::hasColumn('lecture_class_enrollments', 'is_used_in_transcript')
            && Schema::hasColumn('lecture_class_enrollments', 'is_in_transcript')
        ) {
            $primaryStudent = $studentsByNim->get('202601001');
            if ($primaryStudent instanceof Student) {
                app(StudentTranscriptAndKhsService::class)->recalculateStudentTranscript($primaryStudent);
            }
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
