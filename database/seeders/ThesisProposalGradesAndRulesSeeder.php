<?php

namespace Database\Seeders;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalScore;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleItem;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Models\Academic\UniversityProfile;
use App\Services\Academic\StudyProgramSettingService;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use App\Services\Academic\ThesisProposalService;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder for:
 * 1. 6 standard ThesisProposalGradeComponent rows for 'skripsi' totaling 100.00%
 * 2. 4 ordered ThesisProposalStageRuleItem rows & child requirements on the seeded University rule
 *    (Sidang Proposal [4 reqs], Perbaikan Seminar Proposal [1 req], Sidang Skripsi [0 reqs], Pengajuan Judul [1 req])
 * 3. Sample synthetic scores on the 2nd seeded ThesisProposal (leaving 1st proposal without exams for empty-alert verification)
 */
class ThesisProposalGradesAndRulesSeeder extends Seeder
{
    public function run(): void
    {
        $components = $this->seedGradeComponents();
        $this->seedUniversityStageRuleItems();
        $this->seedSampleProposalScores($components);
    }

    /**
     * @return list<ThesisProposalGradeComponent>
     */
    private function seedGradeComponents(): array
    {
        $definitions = [
            1 => ['code' => 'RELEVANSI', 'name' => 'Relevansi antar isi bab', 'weight' => 20.00],
            2 => ['code' => 'KERAPIAN', 'name' => 'Kerapian dan Kecermatan Pengetikan', 'weight' => 10.00],
            3 => ['code' => 'ORISINALITAS', 'name' => 'Orisinalitas', 'weight' => 10.00],
            4 => ['code' => 'MATERI', 'name' => 'Penguasaan Materi', 'weight' => 20.00],
            5 => ['code' => 'METODE', 'name' => 'Penguasaan Metode Penelitian', 'weight' => 20.00],
            6 => ['code' => 'ARGUMENTASI', 'name' => 'Kemampuan Argumentasi', 'weight' => 20.00],
        ];

        $seeded = [];

        foreach ($definitions as $order => $item) {
            /** @var ThesisProposalGradeComponent $component */
            $component = ThesisProposalGradeComponent::query()->updateOrCreate(
                [
                    'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
                    'name' => $item['name'],
                ],
                [
                    'code' => $item['code'],
                    'weight' => $item['weight'],
                    'sort_order' => $order,
                    'is_active' => true,
                ],
            );

            $seeded[] = $component;
        }

        return $seeded;
    }

    private function seedUniversityStageRuleItems(): void
    {
        $university = UniversityProfile::query()->first();
        if (! $university instanceof UniversityProfile) {
            return;
        }

        $unitKey = StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            (int) $university->getKey(),
        );

        /** @var ThesisProposalStageRule $universityRule */
        $universityRule = ThesisProposalStageRule::query()->firstOrCreate(
            [
                'unit_key' => $unitKey,
                'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            ],
            [
                'unit_label' => (string) $university->name,
                'stage_count' => 4,
                'description' => 'Terdapat 4 tahap',
            ],
        );

        $stageSpecs = [
            1 => [
                'name' => 'Sidang Proposal',
                'master_sort_order' => 4,
                'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITH_EXAM,
                'requirements' => [
                    [
                        'name' => 'Kartu Bimbingan Seminar',
                        'description' => 'Minimal 5 kali bimbingan yang disetujui pembimbing',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'physical_quantity' => null,
                        'is_active' => true,
                    ],
                    [
                        'name' => 'Kartu Hadir Seminar',
                        'description' => 'Bukti kehadiran seminar proposal mahasiswa lain',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'physical_quantity' => null,
                        'is_active' => true,
                    ],
                    [
                        'name' => 'Surat Keterangan Bebas Tanggungan',
                        'description' => 'Diserahkan langsung ke bagian administrasi prodi',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD,
                        'physical_quantity' => 1,
                        'is_active' => true,
                    ],
                    [
                        'name' => 'Transkrip Nilai Sementara',
                        'description' => 'Disahkan oleh bagian akademik fakultas',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'physical_quantity' => null,
                        'is_active' => true,
                    ],
                ],
            ],
            2 => [
                'name' => 'Perbaikan Seminar Proposal',
                'master_sort_order' => 2,
                'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                'requirements' => [
                    [
                        'name' => 'Surat Perbaikan Proposal',
                        'description' => 'Telah ditandatangani dosen penguji dan pembimbing',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'physical_quantity' => null,
                        'is_active' => true,
                    ],
                ],
            ],
            3 => [
                'name' => 'Sidang Skripsi',
                'master_sort_order' => 5,
                'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITH_EXAM,
                'requirements' => [],
            ],
            4 => [
                'name' => 'Pengajuan Judul',
                'master_sort_order' => 1,
                'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                'requirements' => [
                    [
                        'name' => 'Draf Proposal (yang sudah di setujui dosen Pembimbing)',
                        'description' => 'Format PDF maksimal 2 MB',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'physical_quantity' => null,
                        'is_active' => true,
                    ],
                ],
            ],
        ];

        $gradingRulesService = app(ThesisProposalGradingAndRulesService::class);

        foreach ($stageSpecs as $sortOrder => $spec) {
            /** @var ThesisProposalStage $stage */
            $stage = ThesisProposalStage::query()->firstOrCreate(
                ['name' => $spec['name']],
                ['sort_order' => $spec['master_sort_order']],
            );

            /** @var ThesisProposalStageRuleItem $item */
            $item = ThesisProposalStageRuleItem::query()->updateOrCreate(
                [
                    'thesis_proposal_stage_rule_id' => (int) $universityRule->getKey(),
                    'thesis_proposal_stage_id' => (int) $stage->getKey(),
                ],
                [
                    'sort_order' => $sortOrder,
                    'stage_type' => $spec['stage_type'],
                ],
            );

            $gradingRulesService->saveStageRequirements($item, $spec['requirements']);
        }

        $gradingRulesService->syncRuleStageCount($universityRule);
    }

    /**
     * Ensure the 2nd seeded dummy ThesisProposal (which already has 1 exam & examiners)
     * also has 2 supervisors and sample synthetic scores so both Nilai Ujian and Nilai Akhir
     * render live matrices immediately, while the 1st proposal stays empty of exams.
     *
     * @param  list<ThesisProposalGradeComponent>  $components
     */
    private function seedSampleProposalScores(array $components): void
    {
        if ($components === []) {
            return;
        }

        $proposals = ThesisProposal::query()
            ->with(['supervisors.lecturer', 'exams.examExaminers'])
            ->orderBy('id')
            ->take(2)
            ->get()
            ->values();

        if ($proposals->count() < 2) {
            return;
        }

        /** @var ThesisProposal $secondProposal */
        $secondProposal = $proposals->get(1);

        // Assign 2 synthetic supervisors on the 2nd proposal if not yet assigned
        if ($secondProposal->supervisors->isEmpty()) {
            $lecturers = Lecturer::query()
                ->withoutUnitScope()
                ->orderBy('id')
                ->take(2)
                ->get();

            if ($lecturers->isNotEmpty()) {
                app(ThesisProposalService::class)->syncSupervisors(
                    $secondProposal,
                    $lecturers->map(static fn (Lecturer $l): array => ['employee_id' => (int) $l->getKey()])->all(),
                );
                $secondProposal->load('supervisors.lecturer');
            }
        }

        // Seed synthetic examiner scores on the 2nd proposal's first exam
        /** @var ThesisProposalExam|null $firstExam */
        $firstExam = $secondProposal->exams->first();
        if ($firstExam instanceof ThesisProposalExam) {
            $examinerPresets = [
                [85.00, 88.00, 82.00, 84.00, 86.00, 85.00],
                [80.00, 84.00, 85.00, 82.00, 80.00, 84.00],
            ];

            foreach ($firstExam->examExaminers->values() as $idx => $examiner) {
                $preset = $examinerPresets[$idx] ?? $examinerPresets[0];
                foreach ($components as $compIdx => $component) {
                    ThesisProposalScore::query()->updateOrCreate(
                        [
                            'thesis_proposal_id' => (int) $secondProposal->getKey(),
                            'thesis_proposal_exam_id' => (int) $firstExam->getKey(),
                            'scorer_role' => ThesisProposalScore::ROLE_EXAMINER,
                            'employee_id' => (int) $examiner->employee_id,
                            'thesis_proposal_grade_component_id' => (int) $component->getKey(),
                        ],
                        [
                            'score' => $preset[$compIdx] ?? 85.00,
                        ],
                    );
                }
            }
        }

        // Seed synthetic supervisor final scores on the 2nd proposal
        $supervisorPresets = [
            [86.00, 90.00, 88.00, 85.00, 87.00, 86.00],
            [84.00, 86.00, 84.00, 88.00, 85.00, 85.00],
        ];

        foreach ($secondProposal->supervisors->values() as $idx => $supervisor) {
            $preset = $supervisorPresets[$idx] ?? $supervisorPresets[0];
            foreach ($components as $compIdx => $component) {
                ThesisProposalScore::query()->updateOrCreate(
                    [
                        'thesis_proposal_id' => (int) $secondProposal->getKey(),
                        'thesis_proposal_exam_id' => null,
                        'scorer_role' => ThesisProposalScore::ROLE_SUPERVISOR,
                        'employee_id' => (int) $supervisor->employee_id,
                        'thesis_proposal_grade_component_id' => (int) $component->getKey(),
                    ],
                    [
                        'score' => $preset[$compIdx] ?? 85.00,
                    ],
                );
            }
        }
    }
}
