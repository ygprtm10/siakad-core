<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\ThesisProposalGradeCompositions\Pages\ListThesisProposalGradeCompositions;
use App\Filament\Academic\Resources\ThesisProposalGradeElements\Pages\ListThesisProposalGradeElements;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ManageThesisProposalStageRuleRequirements;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalFinalScores;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleItem;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\RefEducationLevel;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SpmbEducationReferenceSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalClosureSeeder;
use Database\Seeders\ThesisProposalGradesAndRulesSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\ThesisProposalSubnavSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY the 3 closure deliverables of
 * SIM Akademik Perkuliahan > Proposal Tugas Akhir:
 * 1. Syarat Proposal (ManageThesisProposalStageRuleRequirements — dynamic tabs, Repeater add/edit & delete)
 * 2. Unsur Nilai (ListThesisProposalGradeElements — CRUD, rename sync & in-use delete protection)
 * 3. Komposisi Nilai (ListThesisProposalGradeCompositions — Jenjang filter, <=100% validation & live sync to Nilai Akhir)
 */
class ThesisProposalClosureSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            SpmbEducationReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            StudentSeeder::class,
            ThesisProposalSeeder::class,
            ThesisProposalSubnavSeeder::class,
            ThesisProposalGradesAndRulesSeeder::class,
            ThesisProposalClosureSeeder::class,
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

    public function test_syarat_proposal_dynamic_tabs_repeater_and_delete(): void
    {
        $university = UniversityProfile::query()->firstOrFail();
        $unitKey = StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            (int) $university->getKey(),
        );

        /** @var ThesisProposalStageRule $rule */
        $rule = ThesisProposalStageRule::query()
            ->where('unit_key', $unitKey)
            ->where('thesis_type', ThesisProposal::TYPE_SKRIPSI)
            ->firstOrFail();

        // 1. Page returns 200 and renders all 4 dynamic stage tabs + bottom link to Detail Tahap
        $this->get('/academic/ms-syaratajuta/'.$rule->getKey().'/syarat-proposal')
            ->assertOk()
            ->assertSee('Data Syarat Proposal')
            ->assertSee('Detail Syarat Proposal')
            ->assertSee('1. Sidang Proposal')
            ->assertSee('2. Perbaikan Seminar Proposal')
            ->assertSee('3. Sidang Skripsi')
            ->assertSee('4. Pengajuan Judul')
            ->assertSee('Daftar Tahapan');

        $items = $rule->items()->with('stage')->get()->values();
        $this->assertCount(4, $items);

        /** @var ThesisProposalStageRuleItem $emptyStageItem */
        $emptyStageItem = $items->get(2); // 3. Sidang Skripsi (0 requirements)
        $this->assertSame('Sidang Skripsi', (string) $emptyStageItem->stage?->name);
        $this->assertSame(0, $emptyStageItem->requirements()->count());

        // 2. Populated tab 1 shows Edit (not Add); switching to empty tab 3 shows Add (not Edit) + Data kosong
        $page = Livewire::test(ManageThesisProposalStageRuleRequirements::class, ['record' => $rule->getKey()])
            ->assertSet('activeTabHasRequirements', true)
            ->assertActionVisible('edit')
            ->assertActionHidden('add')
            ->call('switchStageTab', (int) $emptyStageItem->getKey())
            ->assertSet('activeStageItemId', (int) $emptyStageItem->getKey())
            ->assertSet('activeTabHasRequirements', false)
            ->assertActionHidden('edit')
            ->assertActionVisible('add')
            ->assertSee('Data kosong');

        // 3. Add a requirement via Repeater (Tanpa Upload with Jumlah = 2) and save cleanly
        $page
            ->call('startAdding')
            ->assertSet('isEditing', true)
            ->assertActionVisible('save')
            ->assertActionVisible('cancel')
            ->fillForm([
                'requirements' => [
                    [
                        'name' => 'Bukti Cetak Naskah Skripsi',
                        'description' => 'Diserahkan ke sekretariat prodi',
                        'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD,
                        'physical_quantity' => 2,
                        'is_active' => 1,
                    ],
                ],
            ], 'requirementsForm')
            ->call('saveRequirements')
            ->assertHasNoFormErrors([], 'requirementsForm')
            ->assertSet('isEditing', false)
            ->assertSet('activeTabHasRequirements', true)
            ->assertActionVisible('edit')
            ->assertNotified();

        /** @var ThesisProposalStageRuleRequirement $savedReq */
        $savedReq = ThesisProposalStageRuleRequirement::query()
            ->where('thesis_proposal_stage_rule_item_id', (int) $emptyStageItem->getKey())
            ->where('name', 'Bukti Cetak Naskah Skripsi')
            ->firstOrFail();

        $this->assertSame(ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD, (string) $savedReq->requirement_type);
        $this->assertSame(2, (int) $savedReq->physical_quantity);
        $this->assertTrue((bool) $savedReq->is_active);

        // 4. Delete the requirement row cleanly via Filament 5 confirmation modal action
        $page
            ->callAction('deleteRequirement', arguments: ['requirementId' => (int) $savedReq->getKey()])
            ->assertNotified()
            ->assertSet('activeTabHasRequirements', false)
            ->assertActionVisible('add');

        $this->assertDatabaseMissing('thesis_proposal_stage_rule_requirements', [
            'id' => (int) $savedReq->getKey(),
        ]);
    }

    public function test_unsur_nilai_crud_rename_sync_and_delete_protection(): void
    {
        $this->get('/academic/ms-refnilaiajuta')
            ->assertOk()
            ->assertSee('Unsur Nilai Proposal')
            ->assertSee('NS01')
            ->assertSee('Relevansi antar isi bab')
            ->assertSee('PS03');

        // 1. Create a new unused Unsur Nilai
        Livewire::test(ListThesisProposalGradeElements::class)
            ->callAction('create', data: [
                'code' => 'ns99',
                'name' => 'Kejelasan Sistematika',
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        /** @var ThesisProposalGradeElement $created */
        $created = ThesisProposalGradeElement::query()->where('code', 'NS99')->firstOrFail();
        $this->assertSame('Kejelasan Sistematika', (string) $created->name);

        // 2. Rename an in-use Unsur Nilai (NS01) and verify sync to linked ThesisProposalGradeComponent
        /** @var ThesisProposalGradeElement $ns01 */
        $ns01 = ThesisProposalGradeElement::query()->where('code', 'NS01')->firstOrFail();

        Livewire::test(ListThesisProposalGradeElements::class)
            ->callTableAction('edit', $ns01, data: [
                'code' => 'NS01',
                'name' => 'Relevansi Antar Isi Bab (Diperbarui)',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $this->assertDatabaseHas('thesis_proposal_grade_components', [
            'thesis_proposal_grade_element_id' => (int) $ns01->getKey(),
            'code' => 'NS01',
            'name' => 'Relevansi Antar Isi Bab (Diperbarui)',
        ]);

        // 3. Deleting in-use element is blocked cleanly; deleting unused element succeeds
        Livewire::test(ListThesisProposalGradeElements::class)
            ->callTableAction('delete', $ns01)
            ->assertNotified();

        $this->assertDatabaseHas('thesis_proposal_grade_elements', ['id' => (int) $ns01->getKey()]);

        Livewire::test(ListThesisProposalGradeElements::class)
            ->callTableAction('delete', $created)
            ->assertNotified();

        $this->assertDatabaseMissing('thesis_proposal_grade_elements', ['id' => (int) $created->getKey()]);
    }

    public function test_komposisi_nilai_validation_weight_edit_and_live_sync_to_nilai_akhir(): void
    {
        /** @var RefEducationLevel $s1 */
        $s1 = RefEducationLevel::query()->whereRaw('LOWER(code) = ?', ['s1'])->firstOrFail();

        // 1. Page returns 200, shows notice banner and 100,00 % total for S1
        $this->get('/academic/ms-proporsinilaiajuta')
            ->assertOk()
            ->assertSee('Komposisi Nilai Proposal')
            ->assertSee('Setiap pengubahan komposisi nilai akan menghitung ulang nilai proposal')
            ->assertSee('Relevansi antar isi bab')
            ->assertSee('100,00 %');

        // 2. Reject adding a component that pushes S1 total > 100%
        /** @var ThesisProposalGradeElement $extraElement */
        $extraElement = ThesisProposalGradeElement::query()->create([
            'code' => 'EX01',
            'name' => 'Etika Penulisan',
            'sort_order' => 99,
        ]);

        Livewire::test(ListThesisProposalGradeCompositions::class)
            ->callAction('create', data: [
                'thesis_proposal_grade_element_id' => (int) $extraElement->getKey(),
                'weight' => 10,
            ])
            ->assertHasActionErrors(['weight']);

        $this->assertDatabaseMissing('thesis_proposal_grade_components', [
            'education_level_id' => (int) $s1->getKey(),
            'thesis_proposal_grade_element_id' => (int) $extraElement->getKey(),
        ]);

        // 3. Edit an S1 weight (NS01: 20% -> 15%) and add EX01 (5%) so total stays 100%
        /** @var ThesisProposalGradeComponent $ns01Comp */
        $ns01Comp = ThesisProposalGradeComponent::query()
            ->where('education_level_id', (int) $s1->getKey())
            ->where('code', 'NS01')
            ->firstOrFail();

        Livewire::test(ListThesisProposalGradeCompositions::class)
            ->callTableAction('edit', $ns01Comp, data: [
                'thesis_proposal_grade_element_id' => (int) $ns01Comp->thesis_proposal_grade_element_id,
                'weight' => 15,
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $this->assertEquals(15.00, (float) $ns01Comp->fresh()->weight);

        Livewire::test(ListThesisProposalGradeCompositions::class)
            ->callAction('create', data: [
                'thesis_proposal_grade_element_id' => (int) $extraElement->getKey(),
                'weight' => 5,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertDatabaseHas('thesis_proposal_grade_components', [
            'education_level_id' => (int) $s1->getKey(),
            'thesis_proposal_grade_element_id' => (int) $extraElement->getKey(),
            'weight' => 5.00,
        ]);

        // 4. Confirm Nilai Akhir (ManageThesisProposalFinalScores) reflects the updated weights immediately
        $proposals = ThesisProposal::query()->orderBy('id')->take(2)->get()->values();
        /** @var ThesisProposal $proposal */
        $proposal = $proposals->get(1);

        $this->get('/academic/list-pengajuanta/'.$proposal->getKey().'/nilai-akhir')
            ->assertOk()
            ->assertSee('Relevansi antar isi bab 15%')
            ->assertSee('Etika Penulisan 5%');

        $finalScoresPage = Livewire::test(ManageThesisProposalFinalScores::class, [
            'record' => $proposal->getKey(),
        ]);

        $components = $finalScoresPage->get('components');
        $weightsByCode = [];
        foreach ($components as $comp) {
            $weightsByCode[(string) ($comp['code'] ?? '')] = (float) $comp['weight'];
        }

        $this->assertSame(15.0, $weightsByCode['NS01'] ?? null);
        $this->assertSame(5.0, $weightsByCode['EX01'] ?? null);
    }
}
