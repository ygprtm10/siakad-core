<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalThesisGradeElements\Pages\ListFinalThesisGradeElements;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ViewFinalThesisStageRuleCompositions;
use App\Filament\Academic\Resources\ThesisRequirementReferences\Pages\ListThesisRequirementReferences;
use App\Models\Academic\FinalThesisGradeElement;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\ThesisRequirementReference;
use App\Models\User;
use App\Services\Academic\FinalThesisExamAndGradeService;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisClosureSeeder;
use Database\Seeders\FinalThesisExamAndGradeSeeder;
use Database\Seeders\FinalThesisFinalGradeAndRulesSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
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
 * Targeted single-file smoke test closing out SIM Akademik Perkuliahan > Data Tugas Akhir:
 * 1. Komposisi Nilai Tugas Akhir edit mode (ViewFinalThesisStageRuleCompositions)
 * 2. Unsur Nilai CRUD (FinalThesisGradeElementResource / ms-refnilaiskripsi)
 * 3. Referensi Syarat TA/Proposal CRUD + ToggleColumn + requirementPresetOptions() integration
 *    (ThesisRequirementReferenceResource / ms-refsyaratskripsi).
 */
class FinalThesisClosureSmokeTest extends TestCase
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
            ThesisProposalClosureSeeder::class,
            FinalThesisSeeder::class,
            FinalThesisExamAndGradeSeeder::class,
            FinalThesisFinalGradeAndRulesSeeder::class,
            FinalThesisClosureSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_ft_closure_admin',
                'email' => 'test_ft_closure_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_komposisi_nilai_tugas_akhir_edit_mode_saves_valid_composition_and_rejects_over_100_percent(): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = FinalThesisStageRule::query()
            ->with(['items.stage'])
            ->orderBy('id')
            ->firstOrFail();

        $items = $rule->items()->with('stage')->get()->values();
        $this->assertGreaterThanOrEqual(2, $items->count());

        /** @var FinalThesisStageRuleItem $firstItem */
        $firstItem = $items[0];
        /** @var FinalThesisStageRuleItem $secondItem */
        $secondItem = $items[1];

        $elements = FinalThesisGradeElement::query()->orderBy('sort_order')->get()->values();
        $this->assertGreaterThanOrEqual(4, $elements->count());

        // 1. HTTP 200 on Komposisi Nilai Tugas Akhir with Ubah Data visible
        $this->get("/academic/ms-syaratskripsi/{$rule->getKey()}/komposisi-nilai")
            ->assertOk()
            ->assertSee('Komposisi Nilai Tugas Akhir')
            ->assertSee('Komposisi & Bobot Penilai')
            ->assertSee('Ubah Data')
            ->assertSee('Pembimbing')
            ->assertSee('Penguji');

        // 2. Enter Ubah Data mode and reject total role weight > 100%
        $component = Livewire::test(ViewFinalThesisStageRuleCompositions::class, ['record' => $rule->getKey()])
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('editData')
            ->assertActionHidden('saveData')
            ->assertActionHidden('cancelEdit')
            ->callAction('editData')
            ->assertSet('isEditing', true)
            ->assertActionVisible('saveData')
            ->assertActionVisible('cancelEdit')
            ->set('useSupervisorRole', true)
            ->set('supervisorRoleWeight', '70')
            ->set('useExaminerRole', true)
            ->set('examinerRoleWeight', '40')
            ->callAction('saveData')
            ->assertHasErrors(['totalRoleWeight'])
            ->assertSet('isEditing', true);

        // 3. Save valid Pembimbing (60%) + Penguji (40%) with components from FinalThesisGradeElement
        $component
            ->set('supervisorRoleWeight', '60')
            ->set('examinerRoleWeight', '40')
            ->set('data.supervisor_components', [
                'sup-1' => [
                    'element_id' => (int) $elements[0]->getKey(),
                    'weight' => '60',
                ],
                'sup-2' => [
                    'element_id' => (int) $elements[1]->getKey(),
                    'weight' => '40',
                ],
            ])
            ->set('data.examiner_components', [
                'exm-1' => [
                    'element_id' => (int) $elements[2]->getKey(),
                    'weight' => '50',
                ],
                'exm-2' => [
                    'element_id' => (int) $elements[3]->getKey(),
                    'weight' => '50',
                ],
            ])
            ->callAction('saveData')
            ->assertHasNoErrors()
            ->assertSet('isEditing', false)
            ->assertActionVisible('editData')
            ->assertSee('60,00%')
            ->assertSee('40,00%')
            ->assertSee('100,00%')
            ->assertSee((string) $elements[0]->name)
            ->assertSee((string) $elements[2]->name);

        $firstItem->refresh();
        $this->assertTrue((bool) $firstItem->composition_configured);
        $this->assertTrue((bool) $firstItem->use_supervisor_role);
        $this->assertSame('60.00', number_format((float) $firstItem->supervisor_role_weight, 2, '.', ''));
        $this->assertTrue((bool) $firstItem->use_examiner_role);
        $this->assertSame('40.00', number_format((float) $firstItem->examiner_role_weight, 2, '.', ''));
        $this->assertCount(2, (array) $firstItem->supervisor_components);
        $this->assertCount(2, (array) $firstItem->examiner_components);

        // 4. Switching stage tabs exits edit mode cleanly
        $component
            ->callAction('editData')
            ->assertSet('isEditing', true)
            ->call('switchStageTab', (int) $secondItem->getKey())
            ->assertSet('isEditing', false)
            ->assertSet('activeStageItemId', (int) $secondItem->getKey());
    }

    public function test_unsur_nilai_crud_and_student_grading_integration(): void
    {
        $this->get('/academic/ms-refnilaiskripsi')
            ->assertOk()
            ->assertSee('Unsur Nilai Tugas Akhir')
            ->assertSee('1a')
            ->assertSee('Relevansi antar isi bab');

        // Verify TA student Komposisi Nilai service pulls from FinalThesisGradeElement
        $elementOptions = app(FinalThesisExamAndGradeService::class)->getGradeElementOptions();
        $this->assertContains('Relevansi antar isi bab', $elementOptions);

        $component = Livewire::test(ListFinalThesisGradeElements::class)
            ->assertOk()
            ->callAction('create', [
                'code' => '3a',
                'name' => 'Sistematika Penulisan',
            ])
            ->assertHasNoActionErrors();

        /** @var FinalThesisGradeElement $created */
        $created = FinalThesisGradeElement::query()->where('code', '3a')->firstOrFail();
        $this->assertSame('Sistematika Penulisan', (string) $created->name);

        $component
            ->callTableAction('edit', $created, [
                'code' => '3a',
                'name' => 'Sistematika dan Tata Bahasa',
            ])
            ->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Sistematika dan Tata Bahasa', (string) $created->name);

        $component
            ->callTableAction('delete', $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('final_thesis_grade_elements', [
            'id' => $created->getKey(),
        ]);
    }

    public function test_referensi_syarat_crud_toggle_column_and_preset_integration(): void
    {
        $this->get('/academic/ms-refsyaratskripsi')
            ->assertOk()
            ->assertSee('Syarat Skripsi')
            ->assertSee('Scan Kartu Keluarga')
            ->assertSee('Aktif?')
            ->assertDontSee('Set Nonaktif')
            ->assertDontSee('Set Aktif');

        /** @var ThesisRequirementReference $seededRef */
        $seededRef = ThesisRequirementReference::query()
            ->where('name', 'Scan Kartu Keluarga')
            ->firstOrFail();
        $this->assertTrue((bool) $seededRef->is_active);

        $component = Livewire::test(ListThesisRequirementReferences::class)
            ->assertOk();

        // Toggle is_active off cleanly via native ToggleColumn
        $component->call('updateTableColumnState', 'is_active', (string) $seededRef->getKey(), false);

        $seededRef->refresh();
        $this->assertFalse((bool) $seededRef->is_active);

        // Toggle back on cleanly
        $component->call('updateTableColumnState', 'is_active', (string) $seededRef->getKey(), true);

        $seededRef->refresh();
        $this->assertTrue((bool) $seededRef->is_active);

        // Create a new active reference & verify preset options in BOTH TA & Proposal services
        $component
            ->callAction('create', [
                'name' => 'Surat Bebas Laboratorium Program Studi',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        /** @var ThesisRequirementReference $created */
        $created = ThesisRequirementReference::query()
            ->where('name', 'Surat Bebas Laboratorium Program Studi')
            ->firstOrFail();
        $this->assertTrue((bool) $created->is_active);

        $taPresets = app(FinalThesisFinalGradeAndRulesService::class)->requirementPresetOptions();
        $proposalPresets = app(ThesisProposalGradingAndRulesService::class)->requirementPresetOptions();

        $this->assertContains('Surat Bebas Laboratorium Program Studi', $taPresets);
        $this->assertContains('Surat Bebas Laboratorium Program Studi', $proposalPresets);

        // Update via modal Edit action
        $component
            ->callTableAction('edit', $created, [
                'name' => 'Surat Bebas Laboratorium Fakultas',
                'is_active' => true,
            ])
            ->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Surat Bebas Laboratorium Fakultas', (string) $created->name);

        // Delete via confirmation Delete action
        $component
            ->callTableAction('delete', $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('thesis_requirement_references', [
            'id' => $created->getKey(),
        ]);
    }
}
