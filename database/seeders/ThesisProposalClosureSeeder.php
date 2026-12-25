<?php

namespace Database\Seeders;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleItem;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\RefEducationLevel;
use App\Services\Academic\StudyProgramSettingService;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder closing out SIM Akademik Perkuliahan > Proposal Tugas Akhir:
 * 1. Seeds 6 canonical ThesisProposalGradeElement rows (NS01..NS03, PS01..PS03)
 * 2. Backfills/links the 6 seeded ThesisProposalGradeComponent rows (20, 10, 10, 20, 20, 20 = 100.00%)
 *    to the S1 RefEducationLevel and their corresponding ThesisProposalGradeElement
 * 3. Ensures the seeded University ThesisProposalStageRule has all 4 canonical stages & requirements:
 *    1. Sidang Proposal (4 reqs), 2. Perbaikan Seminar Proposal (1 req),
 *    3. Sidang Skripsi (0 reqs -> tests '+ Tambah'), 4. Pengajuan Judul (1 req: Kartu Rencana Studi / KRS Semester berjalan)
 */
class ThesisProposalClosureSeeder extends Seeder
{
    public function run(): void
    {
        $elements = $this->seedGradeElements();
        $this->backfillGradeCompositions($elements);
        $this->ensureUniversityStageRuleRequirements();
    }

    /**
     * @return array<string, array{element: ThesisProposalGradeElement, weight: float, sort_order: int}>
     */
    private function seedGradeElements(): array
    {
        $definitions = [
            1 => ['code' => 'NS01', 'name' => 'Relevansi antar isi bab', 'weight' => 20.00],
            2 => ['code' => 'NS02', 'name' => 'Kerapian dan Kecermatan Pengetikan', 'weight' => 10.00],
            3 => ['code' => 'NS03', 'name' => 'Orisinalitas', 'weight' => 10.00],
            4 => ['code' => 'PS01', 'name' => 'Penguasaan Materi', 'weight' => 20.00],
            5 => ['code' => 'PS02', 'name' => 'Penguasaan Metode Penelitian', 'weight' => 20.00],
            6 => ['code' => 'PS03', 'name' => 'Kemampuan Argumentasi', 'weight' => 20.00],
        ];

        $result = [];

        foreach ($definitions as $order => $item) {
            /** @var ThesisProposalGradeElement $element */
            $element = ThesisProposalGradeElement::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'sort_order' => $order,
                ],
            );

            $result[$item['code']] = [
                'element' => $element,
                'weight' => $item['weight'],
                'sort_order' => $order,
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, array{element: ThesisProposalGradeElement, weight: float, sort_order: int}>  $elements
     */
    private function backfillGradeCompositions(array $elements): void
    {
        /** @var RefEducationLevel $s1Level */
        $s1Level = RefEducationLevel::query()
            ->whereRaw('LOWER(code) = ?', ['s1'])
            ->first()
            ?? RefEducationLevel::query()->create([
                'code' => 'S1',
                'name' => 'Strata 1',
                'name_en' => 'Bachelor Degree (S1)',
                'sort_order' => 8,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => true,
            ]);

        foreach ($elements as $spec) {
            $element = $spec['element'];

            // Match existing seeded component by element_id first, then by exact name, to preserve score FK references
            /** @var ThesisProposalGradeComponent|null $existing */
            $existing = ThesisProposalGradeComponent::query()
                ->where('education_level_id', (int) $s1Level->getKey())
                ->where('thesis_proposal_grade_element_id', (int) $element->getKey())
                ->first()
                ?? ThesisProposalGradeComponent::query()
                    ->where('thesis_type', ThesisProposal::TYPE_SKRIPSI)
                    ->where('name', (string) $element->name)
                    ->first();

            if ($existing instanceof ThesisProposalGradeComponent) {
                $existing->update([
                    'education_level_id' => (int) $s1Level->getKey(),
                    'thesis_proposal_grade_element_id' => (int) $element->getKey(),
                    'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
                    'code' => (string) $element->code,
                    'name' => (string) $element->name,
                    'weight' => $spec['weight'],
                    'sort_order' => $spec['sort_order'],
                    'is_active' => true,
                ]);
            } else {
                ThesisProposalGradeComponent::query()->create([
                    'education_level_id' => (int) $s1Level->getKey(),
                    'thesis_proposal_grade_element_id' => (int) $element->getKey(),
                    'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
                    'code' => (string) $element->code,
                    'name' => (string) $element->name,
                    'weight' => $spec['weight'],
                    'sort_order' => $spec['sort_order'],
                    'is_active' => true,
                ]);
            }
        }
    }

    private function ensureUniversityStageRuleRequirements(): void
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
                        'name' => 'Kartu Rencana Studi',
                        'description' => 'KRS Semester berjalan',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'physical_quantity' => null,
                        'is_active' => true,
                    ],
                ],
            ],
        ];

        $service = app(ThesisProposalGradingAndRulesService::class);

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

            $service->saveStageRequirements($item, $spec['requirements']);
        }

        $service->syncRuleStageCount($universityRule);
    }
}
