<?php

namespace Database\Seeders;

use App\Enums\CourseType;
use App\Models\Academic\Course;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisStage;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use App\Services\Academic\FinalThesisService;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Data Tugas Akhir:
 * 1. 5 standard FinalThesisStage rows (Lulus Skripsi, Pengerjaan Skripsi, Revisi Skripsi,
 *    Sidang Skripsi, Ujian Skripsi)
 * 2. 3-4 FinalThesisStageRule rows (University + Study Programs) with ordered stages
 *    (including 0-requirement "+ Tambahkan" stage and 4-requirement "Terdapat 4 Syarat" stage
 *    covering all 4 Tipe Syarat: Tanpa Upload, Bimbingan, Upload File, Link)
 * 3. Ensures the 1st seeded dummy FinalThesis student has 2 Skripsi course enrollments:
 *    - 1 past period row locked from class (grade_lock_source = 'class', synthetic staff name,
 *      final_score = 10.00, grade_letter = 'E')
 *    - 1 active period (2026 Ganjil) unlocked row ready for Nilai Akhir Ubah Data & rep-nilaita.
 */
class FinalThesisFinalGradeAndRulesSeeder extends Seeder
{
    public function run(): void
    {
        $stagesByName = $this->seedMasterStages();
        $this->seedStageRules($stagesByName);
        $this->seedFirstThesisSkripsiEnrollments();
    }

    /**
     * @return array<string, FinalThesisStage>
     */
    private function seedMasterStages(): array
    {
        $names = [
            1 => 'Lulus Skripsi',
            2 => 'Pengerjaan Skripsi',
            3 => 'Revisi Skripsi',
            4 => 'Sidang Skripsi',
            5 => 'Ujian Skripsi',
        ];

        $map = [];
        foreach ($names as $sortOrder => $name) {
            /** @var FinalThesisStage $stage */
            $stage = FinalThesisStage::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $sortOrder],
            );
            $map[$name] = $stage;
        }

        return $map;
    }

    /**
     * @param  array<string, FinalThesisStage>  $stagesByName
     */
    private function seedStageRules(array $stagesByName): void
    {
        $activePeriod = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $activePeriod instanceof AcademicPeriod) {
            return;
        }

        $service = app(FinalThesisFinalGradeAndRulesService::class);
        $pengerjaan = $stagesByName['Pengerjaan Skripsi'] ?? null;
        $sidang = $stagesByName['Sidang Skripsi'] ?? null;
        $revisi = $stagesByName['Revisi Skripsi'] ?? null;
        $lulus = $stagesByName['Lulus Skripsi'] ?? null;
        $ujian = $stagesByName['Ujian Skripsi'] ?? null;

        if (! $pengerjaan || ! $sidang || ! $revisi || ! $lulus) {
            return;
        }

        // Rule 1: University-level default rule (total_weight = 0% initially to showcase danger callout,
        // with Pengerjaan Skripsi having 0 reqs -> '+ Tambahkan' and Sidang Skripsi having 4 reqs)
        $universityUnitKey = app(FinalThesisService::class)->resolveDefaultUnitKey();
        /** @var FinalThesisStageRule $universityRule */
        $universityRule = FinalThesisStageRule::query()->updateOrCreate(
            [
                'unit_key' => $universityUnitKey,
                'thesis_type' => FinalThesis::TYPE_SKRIPSI,
                'effective_period_id' => (int) $activePeriod->getKey(),
            ],
            [
                'unit_label' => $service->resolveUnitLabel($universityUnitKey),
            ],
        );

        $universityRule = $service->syncRuleWithStages($universityRule, [
            [
                'final_thesis_stage_id' => (int) $pengerjaan->getKey(),
                'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                'weight' => null,
            ],
            [
                'final_thesis_stage_id' => (int) $sidang->getKey(),
                'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM,
                'weight' => 0.00,
            ],
            [
                'final_thesis_stage_id' => (int) $revisi->getKey(),
                'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                'weight' => null,
            ],
            [
                'final_thesis_stage_id' => (int) $lulus->getKey(),
                'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                'weight' => null,
            ],
        ]);

        /** @var FinalThesisStageRuleItem|null $sidangItem */
        $sidangItem = $universityRule->items()
            ->where('final_thesis_stage_id', (int) $sidang->getKey())
            ->first();

        if ($sidangItem instanceof FinalThesisStageRuleItem) {
            $service->saveStageRuleRequirements($sidangItem, [
                [
                    'name' => 'Salinan Naskah Jilid Sementara',
                    'description' => 'Diserahkan ke sekretariat program studi sebelum sidang',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
                    'required_quantity' => 3,
                    'is_active' => 1,
                ],
                [
                    'name' => 'Minimal Frekuensi Bimbingan Skripsi',
                    'description' => 'Jumlah bimbingan yang disetujui dosen pembimbing',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_SUPERVISION,
                    'required_quantity' => 8,
                    'is_active' => 1,
                ],
                [
                    'name' => 'Naskah Draf Skripsi Lengkap (PDF)',
                    'description' => 'Unggah naskah lengkap format PDF',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE,
                    'required_quantity' => null,
                    'is_active' => 1,
                ],
                [
                    'name' => 'Tautan Repositori Lampiran & Dataset',
                    'description' => 'Tautan daring dokumen pendukung pengujian',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_LINK,
                    'required_quantity' => null,
                    'is_active' => 1,
                ],
            ]);
        }

        // Seed 2-3 Study Program rules with 100% weight configuration
        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->take(3)
            ->get();

        foreach ($programs as $idx => $program) {
            $unitKey = 'study_program:'.(int) $program->getKey();
            /** @var FinalThesisStageRule $prodiRule */
            $prodiRule = FinalThesisStageRule::query()->updateOrCreate(
                [
                    'unit_key' => $unitKey,
                    'thesis_type' => FinalThesis::TYPE_SKRIPSI,
                    'effective_period_id' => (int) $activePeriod->getKey(),
                ],
                [
                    'unit_label' => $service->resolveUnitLabel($unitKey),
                ],
            );

            $stagePayload = $idx === 0 && $ujian instanceof FinalThesisStage
                ? [
                    [
                        'final_thesis_stage_id' => (int) $pengerjaan->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                        'weight' => null,
                    ],
                    [
                        'final_thesis_stage_id' => (int) $ujian->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM,
                        'weight' => 40.00,
                    ],
                    [
                        'final_thesis_stage_id' => (int) $sidang->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM,
                        'weight' => 60.00,
                    ],
                    [
                        'final_thesis_stage_id' => (int) $lulus->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                        'weight' => null,
                    ],
                ]
                : [
                    [
                        'final_thesis_stage_id' => (int) $pengerjaan->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                        'weight' => null,
                    ],
                    [
                        'final_thesis_stage_id' => (int) $sidang->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM,
                        'weight' => 100.00,
                    ],
                ];

            $service->syncRuleWithStages($prodiRule, $stagePayload);
        }
    }

    private function seedFirstThesisSkripsiEnrollments(): void
    {
        /** @var FinalThesis|null $firstThesis */
        $firstThesis = FinalThesis::query()
            ->with(['student.studyProgram', 'startAcademicPeriod'])
            ->orderBy('id')
            ->first();

        if (! $firstThesis instanceof FinalThesis || ! $firstThesis->student instanceof Student) {
            return;
        }

        $student = $firstThesis->student;
        $programId = (int) $student->study_program_id;
        if ($programId <= 0) {
            return;
        }

        $activePeriod = $firstThesis->startAcademicPeriod
            ?? AcademicPeriod::query()->where('code', '20261')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $activePeriod instanceof AcademicPeriod) {
            return;
        }

        $pastPeriod = AcademicPeriod::query()
            ->where('code', '<', (string) $activePeriod->code)
            ->orderByDesc('code')
            ->first();

        if (! $pastPeriod instanceof AcademicPeriod) {
            $pastPeriod = AcademicPeriod::query()->firstOrCreate(
                ['code' => '20252'],
                [
                    'name' => '2025 Genap',
                    'short_name' => '2025/2026 Genap',
                    'academic_year' => '2025/2026',
                    'semester_type' => 2,
                    'is_active' => false,
                ],
            );
        }

        /** @var Course $skripsiCourse */
        $skripsiCourse = Course::query()
            ->withoutUnitScope()
            ->where('study_program_id', $programId)
            ->where('course_type', CourseType::FinalProject->value)
            ->first()
            ?? Course::query()->withoutUnitScope()->updateOrCreate(
                [
                    'study_program_id' => $programId,
                    'code' => 'SKR-401',
                ],
                [
                    'curriculum_year' => '2026',
                    'name' => 'Skripsi',
                    'name_en' => 'Undergraduate Thesis',
                    'theory_credits' => 0,
                    'practice_credits' => 6,
                    'total_credits' => 6,
                    'credits' => 6.00,
                    'course_type' => CourseType::FinalProject,
                    'is_active' => true,
                    'default_semester' => 8,
                ],
            );

        $learningSystem = RefLearningSystem::query()->orderBy('id')->first()
            ?? RefLearningSystem::query()->create([
                'code' => 'REG',
                'name' => 'Reguler',
                'is_active' => true,
            ]);

        // 1. Past period Skripsi class — locked from Kelas Kuliah
        /** @var LectureClass $pastClass */
        $pastClass = LectureClass::query()->withoutUnitScope()->updateOrCreate(
            [
                'ref_academic_period_id' => (int) $pastPeriod->getKey(),
                'study_program_id' => $programId,
                'course_id' => (int) $skripsiCourse->getKey(),
                'name' => 'TA-01',
            ],
            [
                'curriculum_year' => '2026',
                'lecture_system_id' => (int) $learningSystem->getKey(),
                'capacity' => 50,
                'enrolled_count' => 1,
                'is_grade_locked' => true,
                'grade_locked_at' => now()->subMonths(4),
                'grade_locked_by' => null,
                'grade_locked_by_name' => 'Staf Akademik Contoh',
            ],
        );

        LectureClassEnrollment::query()->updateOrCreate(
            [
                'lecture_class_id' => (int) $pastClass->getKey(),
                'student_nim' => (string) $student->nim,
            ],
            [
                'student_id' => (int) $student->getKey(),
                'student_name' => (string) $student->full_name,
                'study_program_id' => $programId,
                'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                'final_score' => 10.00,
                'grade_letter' => 'E',
                'grade_point' => 0.00,
                'is_passed' => false,
                'is_grade_deferred' => false,
                'is_grade_locked_override' => null,
                'grade_lock_source' => LectureClassEnrollment::LOCK_SOURCE_CLASS,
                'grade_locked_by' => null,
                'grade_locked_by_name' => 'Staf Akademik Contoh',
            ],
        );

        // 2. Active period (2026 Ganjil) Skripsi class — unlocked & editable in Nilai Akhir
        /** @var LectureClass $activeClass */
        $activeClass = LectureClass::query()->withoutUnitScope()->updateOrCreate(
            [
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'study_program_id' => $programId,
                'course_id' => (int) $skripsiCourse->getKey(),
                'name' => 'TA-01',
            ],
            [
                'curriculum_year' => '2026',
                'lecture_system_id' => (int) $learningSystem->getKey(),
                'capacity' => 50,
                'enrolled_count' => 1,
                'is_grade_locked' => false,
                'grade_locked_at' => null,
                'grade_locked_by' => null,
                'grade_locked_by_name' => null,
            ],
        );

        LectureClassEnrollment::query()->updateOrCreate(
            [
                'lecture_class_id' => (int) $activeClass->getKey(),
                'student_nim' => (string) $student->nim,
            ],
            [
                'student_id' => (int) $student->getKey(),
                'student_name' => (string) $student->full_name,
                'study_program_id' => $programId,
                'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                'final_score' => null,
                'grade_letter' => null,
                'grade_point' => null,
                'is_passed' => null,
                'is_grade_deferred' => false,
                'is_grade_locked_override' => false,
                'grade_lock_source' => null,
                'grade_locked_by' => null,
                'grade_locked_by_name' => null,
            ],
        );
    }
}
