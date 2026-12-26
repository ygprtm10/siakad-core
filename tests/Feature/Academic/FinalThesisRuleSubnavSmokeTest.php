<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ManageFinalThesisStageRuleRequirements;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ViewFinalThesisStageRuleCompositions;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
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
 * Targeted single-file smoke test covering strictly the 2 new record sub-navigation clusters
 * inside FinalThesisStageRuleResource (/academic/ms-syaratskripsi):
 * 1. Syarat Tahapan (ManageFinalThesisStageRuleRequirements — view, tab switching,
 *    + Tambah & Edit with Filament 5 Table Repeater, conditional Jumlah, row delete)
 * 2. Komposisi Nilai Tugas Akhir (ViewFinalThesisStageRuleCompositions — read-only view,
 *    tab switching, zero Ubah Data / Edit button present).
 */
class FinalThesisRuleSubnavSmokeTest extends TestCase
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
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_ft_rule_subnav_admin',
                'email' => 'test_ft_rule_subnav_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_syarat_tahapan_supports_dynamic_tabs_table_repeater_conditional_quantity_and_row_delete(): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = FinalThesisStageRule::query()
            ->with(['items.stage', 'items.requirements'])
            ->orderBy('id')
            ->firstOrFail();

        $items = $rule->items()->with('stage')->get()->values();
        $this->assertGreaterThanOrEqual(2, $items->count());

        /** @var FinalThesisStageRuleItem $pengerjaanItem */
        $pengerjaanItem = $items->first(
            static fn (FinalThesisStageRuleItem $i): bool => (string) ($i->stage?->name ?? '') === 'Pengerjaan Skripsi',
        ) ?? $items[0];

        /** @var FinalThesisStageRuleItem $sidangItem */
        $sidangItem = $items->first(
            static fn (FinalThesisStageRuleItem $i): bool => (string) ($i->stage?->name ?? '') === 'Sidang Skripsi',
        ) ?? $items[1];

        // 1. HTTP 200 on Syarat Tahapan page + renders dynamic stage tabs & info callout
        $this->get("/academic/ms-syaratskripsi/{$rule->getKey()}/syarat-tahapan")
            ->assertOk()
            ->assertSee('Data Syarat Skripsi')
            ->assertSee('Detail Syarat Skripsi')
            ->assertSee('1. Pengerjaan Skripsi')
            ->assertSee('2. Sidang Skripsi')
            ->assertSee('Data kosong')
            ->assertSee("/academic/ms-syaratskripsi/{$rule->getKey()}");

        // 2. Smart header action toggling: + Tambah on empty tab, Edit on populated tab
        $component = Livewire::test(ManageFinalThesisStageRuleRequirements::class, ['record' => $rule->getKey()])
            ->assertOk()
            ->assertSet('activeStageItemId', (int) $pengerjaanItem->getKey())
            ->assertSet('activeTabHasRequirements', false)
            ->assertActionVisible('add')
            ->assertActionHidden('edit')
            ->assertActionHidden('save')
            ->assertActionHidden('cancel')
            ->call('switchStageTab', (int) $sidangItem->getKey())
            ->assertSet('activeStageItemId', (int) $sidangItem->getKey())
            ->assertSet('activeTabHasRequirements', true)
            ->assertActionVisible('edit')
            ->assertActionHidden('add');

        // 3. Enter Edit mode on populated tab & cancel cleanly
        $component
            ->callAction('edit')
            ->assertSet('isEditing', true)
            ->assertActionVisible('save')
            ->assertActionVisible('cancel')
            ->callAction('cancel')
            ->assertSet('isEditing', false)
            ->assertActionVisible('edit');

        // 4. Switch back to empty Pengerjaan Skripsi tab, click + Tambah, save 4 requirement types via Table Repeater
        $component
            ->call('switchStageTab', (int) $pengerjaanItem->getKey())
            ->assertSet('activeTabHasRequirements', false)
            ->callAction('add')
            ->assertSet('isEditing', true)
            ->set('requirementsFormData.requirements', [
                'row-1' => [
                    'name' => 'Salinan Proposal Disetujui',
                    'description' => 'Diserahkan ke bagian akademik prodi',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
                    'required_quantity' => 2,
                    'is_active' => 1,
                ],
                'row-2' => [
                    'name' => 'Log Bimbingan Awal',
                    'description' => 'Minimal sesi bimbingan awal',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_SUPERVISION,
                    'required_quantity' => 5,
                    'is_active' => 1,
                ],
                'row-3' => [
                    'name' => 'Unggah Dokumen Persetujuan',
                    'description' => 'Format PDF maksimal 2 MB',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE,
                    'required_quantity' => 9,
                    'is_active' => 1,
                ],
                'row-4' => [
                    'name' => 'Tautan Folder Riset',
                    'description' => 'Tautan penyimpanan daring',
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_LINK,
                    'required_quantity' => 4,
                    'is_active' => 0,
                ],
            ])
            ->callAction('save')
            ->assertHasNoErrors()
            ->assertSet('isEditing', false)
            ->assertSet('activeTabHasRequirements', true)
            ->assertActionVisible('edit')
            ->assertActionHidden('add');

        $savedByType = $pengerjaanItem->requirements()->get()->keyBy('requirement_type');
        $this->assertCount(4, $savedByType);
        $this->assertSame(2, $savedByType->get(FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD)?->required_quantity);
        $this->assertSame(5, $savedByType->get(FinalThesisStageRuleRequirement::TYPE_SUPERVISION)?->required_quantity);
        $this->assertNull($savedByType->get(FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE)?->required_quantity);
        $this->assertNull($savedByType->get(FinalThesisStageRuleRequirement::TYPE_LINK)?->required_quantity);
        $this->assertFalse((bool) $savedByType->get(FinalThesisStageRuleRequirement::TYPE_LINK)?->is_active);

        // 5. Delete a single requirement row via native Table DeleteAction & verify re-sequencing
        /** @var FinalThesisStageRuleRequirement $rowToDelete */
        $rowToDelete = $savedByType->get(FinalThesisStageRuleRequirement::TYPE_SUPERVISION);
        $this->assertNotNull($rowToDelete);

        $component
            ->callTableAction('delete', $rowToDelete)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('final_thesis_stage_rule_requirements', [
            'id' => $rowToDelete->getKey(),
        ]);

        $remainingOrders = $pengerjaanItem->requirements()->pluck('sort_order')->all();
        $this->assertSame([1, 2, 3], $remainingOrders);
    }

    public function test_komposisi_nilai_tugas_akhir_is_strictly_read_only_and_switches_stage_tabs(): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = FinalThesisStageRule::query()
            ->with(['items.stage'])
            ->orderBy('id')
            ->firstOrFail();

        $items = $rule->items()->with('stage')->get()->values();
        $this->assertGreaterThanOrEqual(2, $items->count());

        /** @var FinalThesisStageRuleItem $pengerjaanItem */
        $pengerjaanItem = $items[0];
        /** @var FinalThesisStageRuleItem $sidangItem */
        $sidangItem = $items[1];

        // 1. HTTP 200 on Komposisi Nilai Tugas Akhir + strictly NO Ubah Data / Edit button
        $this->get("/academic/ms-syaratskripsi/{$rule->getKey()}/komposisi-nilai")
            ->assertOk()
            ->assertSee('Komposisi Nilai Tugas Akhir')
            ->assertSee('Komposisi & Bobot Penilai')
            ->assertSee('1. Pengerjaan Skripsi')
            ->assertSee('2. Sidang Skripsi')
            ->assertSee('Pembimbing')
            ->assertSee('Penguji')
            ->assertSee('maksimal 3 dosen')
            ->assertSee('Total Bobot Penilai')
            ->assertSee('Belum diisi')
            ->assertSee('0,00%')
            ->assertSee('Centang Pembimbing atau Penguji di Komposisi Penilai untuk mengatur komponen penilaiannya.')
            ->assertDontSee('Ubah Data');

        // 2. Livewire tab switching & strict absence of edit actions
        $component = Livewire::test(ViewFinalThesisStageRuleCompositions::class, ['record' => $rule->getKey()])
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionDoesNotExist('edit')
            ->assertActionDoesNotExist('editData')
            ->assertActionDoesNotExist('save')
            ->assertSet('activeStageItemId', (int) $pengerjaanItem->getKey())
            ->assertSet('compositionViewData.use_supervisor_role', false)
            ->assertSet('compositionViewData.use_examiner_role', false)
            ->assertSet('compositionViewData.total_contribution_formatted', '0,00%')
            ->call('switchStageTab', (int) $sidangItem->getKey())
            ->assertSet('activeStageItemId', (int) $sidangItem->getKey())
            ->assertSet('compositionViewData.total_weight_label', 'Belum diisi')
            ->assertSet('compositionViewData.total_contribution_formatted', '0,00%');

        // 3. Verify configured composition columns render accurately when populated
        $sidangItem->update([
            'composition_configured' => true,
            'use_supervisor_role' => true,
            'supervisor_role_weight' => 40.00,
            'supervisor_portions' => [60, 40],
            'use_examiner_role' => true,
            'examiner_role_weight' => 60.00,
            'examiner_portions' => [50, 50],
        ]);

        $component
            ->call('switchStageTab', (int) $sidangItem->getKey())
            ->assertSet('compositionViewData.use_supervisor_role', true)
            ->assertSet('compositionViewData.supervisor_weight_label', '40,00%')
            ->assertSet('compositionViewData.examiner_weight_label', '60,00%')
            ->assertSet('compositionViewData.total_weight_label', '100,00%')
            ->assertSet('compositionViewData.total_contribution_formatted', '100,00%')
            ->assertSee('40,00%')
            ->assertSee('60,00%')
            ->assertSee('24,00%')
            ->assertSee('16,00%')
            ->assertSee('100,00%');
    }
}
