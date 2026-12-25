<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\CreateThesisProposalStageRule;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ManageThesisProposalStageRuleStages;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalExamScores;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalFinalScores;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalScore;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleItem;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Models\Academic\UniversityProfile;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalGradesAndRulesSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\ThesisProposalSubnavSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY:
 * 1. Nilai Ujian (ManageThesisProposalExamScores — empty alert & populated examiner score matrix)
 * 2. Nilai Akhir (ManageThesisProposalFinalScores — supervisor score matrix & weighted totals)
 * 3. Aturan Tahap dan Syarat Ujian Proposal (Create, Detail Setting, Detail Tahap repeater & Tambah Syarat modal)
 */
class ThesisProposalGradesAndStageRulesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            StudentSeeder::class,
            ThesisProposalSeeder::class,
            ThesisProposalSubnavSeeder::class,
            ThesisProposalGradesAndRulesSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_academic_admin',
                'email' => 'test_academic_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_nilai_ujian_empty_alert_and_populated_examiner_scores_matrix(): void
    {
        $proposals = ThesisProposal::query()->orderBy('id')->take(2)->get()->values();
        /** @var ThesisProposal $proposalWithoutExam */
        $proposalWithoutExam = $proposals->get(0);
        /** @var ThesisProposal $proposalWithExam */
        $proposalWithExam = $proposals->get(1);

        // 1. Proposal without exam schedules renders exact empty red alert
        $this->get('/academic/list-pengajuanta/'.$proposalWithoutExam->getKey().'/nilai-ujian')
            ->assertOk()
            ->assertSee('Nilai Ujian Proposal')
            ->assertSee('Daftar Nilai Ujian Proposal')
            ->assertSee('Belum ada data Jadwal Ujian yang sudah dimasukkan');

        // 2. Proposal with scheduled exam renders examiner x component score matrix
        $this->get('/academic/list-pengajuanta/'.$proposalWithExam->getKey().'/nilai-ujian')
            ->assertOk()
            ->assertSee('Nilai Ujian Proposal')
            ->assertSee('Relevansi antar isi bab 20%')
            ->assertSee('Kemampuan Argumentasi 20%')
            ->assertSee('Nilai Total');

        /** @var ThesisProposalExam $exam */
        $exam = $proposalWithExam->exams()->with('examExaminers')->firstOrFail();
        $firstExaminerId = (int) $exam->examExaminers->firstOrFail()->employee_id;

        $components = ThesisProposalGradeComponent::query()
            ->where('thesis_type', ThesisProposal::TYPE_SKRIPSI)
            ->orderBy('sort_order')
            ->get()
            ->values();
        $this->assertCount(6, $components);

        // Weighted expected total: 90*0.20 + 80*0.10 + 80*0.10 + 90*0.20 + 90*0.20 + 80*0.20 = 86.00
        $inputValues = [90, 80, 80, 90, 90, 80];

        $componentTest = Livewire::test(ManageThesisProposalExamScores::class, [
            'record' => $proposalWithExam->getKey(),
        ])
            ->call('startEditing')
            ->assertSet('isEditing', true);

        foreach ($components as $idx => $component) {
            $componentTest->set(
                'scoreInputs.'.$exam->getKey().'.'.$firstExaminerId.'.'.$component->getKey(),
                (string) $inputValues[$idx],
            );
        }

        $componentTest
            ->call('saveScores')
            ->assertSet('isEditing', false)
            ->assertNotified();

        $this->assertDatabaseHas('thesis_proposal_scores', [
            'thesis_proposal_id' => $proposalWithExam->getKey(),
            'thesis_proposal_exam_id' => $exam->getKey(),
            'scorer_role' => ThesisProposalScore::ROLE_EXAMINER,
            'employee_id' => $firstExaminerId,
            'thesis_proposal_grade_component_id' => $components->get(0)->getKey(),
            'score' => 90.00,
        ]);

        $examsMatrix = $componentTest->get('examsMatrix');
        $this->assertSame('86,00', $examsMatrix[0]['examiners'][0]['weighted_total_formatted']);
    }

    public function test_nilai_akhir_renders_and_saves_supervisor_component_scores(): void
    {
        $proposals = ThesisProposal::query()->orderBy('id')->take(2)->get()->values();
        /** @var ThesisProposal $proposal */
        $proposal = $proposals->get(1);

        $this->get('/academic/list-pengajuanta/'.$proposal->getKey().'/nilai-akhir')
            ->assertOk()
            ->assertSee('Nilai Akhir Proposal')
            ->assertSee('Daftar Nilai Akhir Proposal')
            ->assertSee('Nilai Komponen')
            ->assertSee('Pembimbing Proposal')
            ->assertSee('Relevansi antar isi bab 20%');

        $firstSupervisorId = (int) $proposal->supervisors()->firstOrFail()->employee_id;

        $components = ThesisProposalGradeComponent::query()
            ->where('thesis_type', ThesisProposal::TYPE_SKRIPSI)
            ->orderBy('sort_order')
            ->get()
            ->values();
        $this->assertCount(6, $components);

        // Weighted expected total: 80*0.20 + 90*0.10 + 90*0.10 + 80*0.20 + 85*0.20 + 85*0.20 = 84.00
        $inputValues = [80, 90, 90, 80, 85, 85];

        $componentTest = Livewire::test(ManageThesisProposalFinalScores::class, [
            'record' => $proposal->getKey(),
        ])
            ->call('startEditing')
            ->assertSet('isEditing', true);

        foreach ($components as $idx => $component) {
            $componentTest->set(
                'scoreInputs.'.$firstSupervisorId.'.'.$component->getKey(),
                (string) $inputValues[$idx],
            );
        }

        $componentTest
            ->call('saveScores')
            ->assertSet('isEditing', false)
            ->assertNotified();

        $savedScore = ThesisProposalScore::query()
            ->where('thesis_proposal_id', $proposal->getKey())
            ->whereNull('thesis_proposal_exam_id')
            ->where('scorer_role', ThesisProposalScore::ROLE_SUPERVISOR)
            ->where('employee_id', $firstSupervisorId)
            ->where('thesis_proposal_grade_component_id', $components->get(0)->getKey())
            ->firstOrFail();

        $this->assertEquals(80.00, (float) $savedScore->score);

        $supervisorsMatrix = $componentTest->get('supervisorsMatrix');
        $this->assertSame('84,00', $supervisorsMatrix[0]['weighted_total_formatted']);
    }

    public function test_stage_rules_crud_detail_tahap_repeater_and_requirements_modal(): void
    {
        $university = UniversityProfile::query()->firstOrFail();
        $univKey = StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            (int) $university->getKey(),
        );

        /** @var ThesisProposalStageRule $universityRule */
        $universityRule = ThesisProposalStageRule::query()
            ->where('unit_key', $univKey)
            ->where('thesis_type', ThesisProposal::TYPE_SKRIPSI)
            ->firstOrFail();

        // 1. All 5 routes return HTTP 200
        $this->get('/academic/ms-syaratajuta')
            ->assertOk()
            ->assertSee('Pengaturan Tahap dan Syarat Ujian Proposal')
            ->assertSee('Tambah');

        $this->get('/academic/ms-syaratajuta/tambah')
            ->assertOk()
            ->assertSee('Data Syarat Proposal')
            ->assertSee('Detail Syarat Proposal');

        $this->get('/academic/ms-syaratajuta/'.$universityRule->getKey())
            ->assertOk()
            ->assertSee('Data Syarat Proposal')
            ->assertSee('Detail Setting')
            ->assertSee('Detail Tahap');

        $this->get('/academic/ms-syaratajuta/'.$universityRule->getKey().'/edit')
            ->assertOk()
            ->assertSee('Data Syarat Proposal');

        $this->get('/academic/ms-syaratajuta/'.$universityRule->getKey().'/detail-tahap')
            ->assertOk()
            ->assertSee('Tahap Proposal')
            ->assertSee('Detail Tahap Proposal')
            ->assertSee('Sidang Proposal')
            ->assertSee('Terdapat 4 Syarat')
            ->assertSee('Sidang Skripsi')
            ->assertSee('Tambahkan');

        // 2. Create a new rule for 'tesis' on University unit
        Livewire::test(CreateThesisProposalStageRule::class)
            ->fillForm([
                'unit_key' => $univKey,
                'thesis_type' => ThesisProposal::TYPE_TESIS,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        /** @var ThesisProposalStageRule $createdRule */
        $createdRule = ThesisProposalStageRule::query()
            ->where('unit_key', $univKey)
            ->where('thesis_type', ThesisProposal::TYPE_TESIS)
            ->firstOrFail();

        $this->assertSame((string) $university->name, (string) $createdRule->unit_label);
        $this->assertSame(0, (int) $createdRule->stage_count);

        // 3. Add 2 stages via Detail Tahap Repeater edit mode
        /** @var ThesisProposalStage $pengajuanStage */
        $pengajuanStage = ThesisProposalStage::query()->where('name', 'Pengajuan Judul')->firstOrFail();
        /** @var ThesisProposalStage $sidangStage */
        $sidangStage = ThesisProposalStage::query()->where('name', 'Sidang Proposal')->firstOrFail();

        Livewire::test(ManageThesisProposalStageRuleStages::class, ['record' => $createdRule->getKey()])
            ->call('startEditing')
            ->assertSet('isEditing', true)
            ->fillForm([
                'stages' => [
                    [
                        'id' => null,
                        'thesis_proposal_stage_id' => (int) $pengajuanStage->getKey(),
                        'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                        'requirements_count' => 0,
                    ],
                    [
                        'id' => null,
                        'thesis_proposal_stage_id' => (int) $sidangStage->getKey(),
                        'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITH_EXAM,
                        'requirements_count' => 0,
                    ],
                ],
            ], 'stagesForm')
            ->call('saveStages')
            ->assertHasNoFormErrors([], 'stagesForm')
            ->assertSet('isEditing', false)
            ->assertNotified();

        $createdRule->refresh();
        $this->assertSame(2, (int) $createdRule->stage_count);

        /** @var ThesisProposalStageRuleItem $pengajuanItem */
        $pengajuanItem = $createdRule->items()->where('thesis_proposal_stage_id', $pengajuanStage->getKey())->firstOrFail();
        /** @var ThesisProposalStageRuleItem $sidangItem */
        $sidangItem = $createdRule->items()->where('thesis_proposal_stage_id', $sidangStage->getKey())->firstOrFail();

        $this->assertSame(1, (int) $pengajuanItem->sort_order);
        $this->assertSame(2, (int) $sidangItem->sort_order);

        // 4. Open and save "Tambah Syarat - Sidang Proposal" modal verifying Jumlah behavior
        Livewire::test(ManageThesisProposalStageRuleStages::class, ['record' => $createdRule->getKey()])
            ->callTableAction('manageRequirements', $sidangItem, data: [
                'requirements' => [
                    [
                        'name' => 'Transkrip Nilai Sementara',
                        'description' => 'Upload PDF resmi',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'physical_quantity' => 5,
                        'is_active' => 1,
                    ],
                    [
                        'name' => 'Surat Keterangan Bebas Tanggungan',
                        'description' => 'Serahkan berkas fisik ke prodi',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD,
                        'physical_quantity' => 3,
                        'is_active' => 1,
                    ],
                ],
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $savedReqs = $sidangItem->requirements()->orderBy('sort_order')->get()->values();
        $this->assertCount(2, $savedReqs);
        $this->assertSame(ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE, (string) $savedReqs->get(0)->requirement_type);
        $this->assertNull($savedReqs->get(0)->physical_quantity);
        $this->assertSame(ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD, (string) $savedReqs->get(1)->requirement_type);
        $this->assertSame(3, (int) $savedReqs->get(1)->physical_quantity);

        // 5. Reorder stages via Detail Tahap Repeater and verify Sidang Proposal retains its ID & 2 requirements
        $originalSidangItemId = (int) $sidangItem->getKey();
        $originalPengajuanItemId = (int) $pengajuanItem->getKey();

        Livewire::test(ManageThesisProposalStageRuleStages::class, ['record' => $createdRule->getKey()])
            ->call('startEditing')
            ->fillForm([
                'stages' => [
                    [
                        'id' => $originalSidangItemId,
                        'thesis_proposal_stage_id' => (int) $sidangStage->getKey(),
                        'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITH_EXAM,
                        'requirements_count' => 2,
                    ],
                    [
                        'id' => $originalPengajuanItemId,
                        'thesis_proposal_stage_id' => (int) $pengajuanStage->getKey(),
                        'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                        'requirements_count' => 0,
                    ],
                ],
            ], 'stagesForm')
            ->call('saveStages')
            ->assertHasNoFormErrors([], 'stagesForm')
            ->assertNotified();

        $sidangItem->refresh();
        $pengajuanItem->refresh();
        $this->assertSame($originalSidangItemId, (int) $sidangItem->getKey());
        $this->assertSame(1, (int) $sidangItem->sort_order);
        $this->assertSame(2, (int) $pengajuanItem->sort_order);
        $this->assertSame(2, $sidangItem->requirements()->count());

        // 6. Delete Pengajuan Judul stage via table row DeleteAction and confirm re-sequencing & stage_count sync
        Livewire::test(ManageThesisProposalStageRuleStages::class, ['record' => $createdRule->getKey()])
            ->callTableAction('delete', $pengajuanItem)
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $this->assertDatabaseMissing('thesis_proposal_stage_rule_items', ['id' => $originalPengajuanItemId]);
        $createdRule->refresh();
        $this->assertSame(1, (int) $createdRule->stage_count);
        $this->assertSame(1, (int) $sidangItem->fresh()->sort_order);
    }
}
