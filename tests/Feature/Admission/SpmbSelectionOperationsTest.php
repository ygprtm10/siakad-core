<?php

namespace Tests\Feature\Admission;

use App\Enums\KipkPassingStatus;
use App\Enums\RequirementVerificationStatus;
use App\Enums\SelectionPassingStatus;
use App\Enums\UserRole;
use App\Filament\Spmb\Pages\ApplicantKipkPage;
use App\Filament\Spmb\Pages\ApplicantRequirementChecklistPage;
use App\Filament\Spmb\Pages\ApplicantScoreEntryPage;
use App\Filament\Spmb\Pages\ApplicantUktPage;
use App\Filament\Spmb\Resources\SelectionRequirementVerifications\Pages\ManageSelectionRequirementVerifications;
use App\Filament\Spmb\Resources\SelectionRequirementVerifications\SelectionRequirementVerificationResource;
use App\Filament\Spmb\Resources\SelectionScores\Pages\ManageSelectionScores;
use App\Filament\Spmb\Resources\SelectionScores\SelectionScoreResource;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionType;
use App\Models\User;
use App\Services\Admission\ApplicantUktService;
use App\Services\Admission\SelectionScoreService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests covering all 6 SPMB Seleksi operational submenus:
 * 1. Nilai Seleksi (SelectionScoreResource + CSV/XLSX Import & Template Download)
 * 2. Syarat Seleksi (SelectionRequirementVerificationResource + Generate/Batal Nilai)
 * 3. Pengisian Nilai (ApplicantScoreEntryPage + weighted composition score entry)
 * 4. Kelengkapan Syarat (ApplicantRequirementChecklistPage + one-click verification)
 * 5. UKT Pendaftar (ApplicantUktPage + Generate/Batal/Validasi/Batal Validasi UKT)
 * 6. KIP Kuliah (ApplicantKipkPage + Proses/Batalkan Kelulusan)
 */
class SpmbSelectionOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Selection Operator',
            'email' => 'spmb.sel.op@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_all_six_seleksi_submenus_render_in_spmb_with_null_topbar_icons(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // All 6 Seleksi submenus belong to Seleksi group and omit topbar icons for single-row navigation.
        $this->assertSame('Seleksi', SelectionScoreResource::getNavigationGroup());
        $this->assertSame('Seleksi', SelectionRequirementVerificationResource::getNavigationGroup());
        $this->assertSame('Seleksi', ApplicantScoreEntryPage::getNavigationGroup());
        $this->assertSame('Seleksi', ApplicantRequirementChecklistPage::getNavigationGroup());
        $this->assertSame('Seleksi', ApplicantUktPage::getNavigationGroup());
        $this->assertSame('Seleksi', ApplicantKipkPage::getNavigationGroup());

        $this->assertNull(SelectionScoreResource::getNavigationIcon());
        $this->assertNull(SelectionRequirementVerificationResource::getNavigationIcon());
        $this->assertNull(ApplicantScoreEntryPage::getNavigationIcon());
        $this->assertNull(ApplicantRequirementChecklistPage::getNavigationIcon());
        $this->assertNull(ApplicantUktPage::getNavigationIcon());
        $this->assertNull(ApplicantKipkPage::getNavigationIcon());

        // Verify Seleksi dropdown lists all 6 expected submenus in order.
        $navigationGroups = collect(Filament::getNavigation());
        $selectionGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Seleksi',
        );
        $this->assertNotNull($selectionGroup);

        $itemLabels = collect($selectionGroup->getItems())
            ->map(static fn ($item): string => (string) $item->getLabel())
            ->values()
            ->all();

        $this->assertSame([
            'Nilai Seleksi',
            'Syarat Seleksi',
            'Pengisian Nilai',
            'Kelengkapan Syarat',
            'UKT Pendaftar',
            'KIP Kuliah',
        ], $itemLabels);

        // Verify all 6 HTTP endpoints return 200 with seeded data visible.
        $this->get(SelectionScoreResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Nilai Seleksi')
            ->assertSee('PMB-2026-SEL-0001')
            ->assertSee('Aulia Rahma');

        $this->get(SelectionRequirementVerificationResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Syarat Seleksi')
            ->assertSee('Akta Kelahiran')
            ->assertSee('Aulia Rahma');

        $this->get(ApplicantScoreEntryPage::getUrl())
            ->assertOk()
            ->assertSee('Pengisian Nilai Seleksi')
            ->assertSee('Hasil Seleksi')
            ->assertSee('Aulia Rahma');

        $this->get(ApplicantRequirementChecklistPage::getUrl())
            ->assertOk()
            ->assertSee('Kelengkapan Syarat Pendaftar')
            ->assertSee('Akta Kelahiran');

        $this->get(ApplicantUktPage::getUrl())
            ->assertOk()
            ->assertSee('UKT Pendaftar')
            ->assertSee('Bagas Pratama')
            ->assertSee('Kelompok UKT 4');

        $this->get(ApplicantKipkPage::getUrl())
            ->assertOk()
            ->assertSee('Seleksi KIP Kuliah')
            ->assertSee('Citra Dewi');
    }

    public function test_selection_score_resource_template_download_and_csv_import(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $kbSelection = RefSelectionType::query()->where('code', 'KB')->firstOrFail();
        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $bagas = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0002')->firstOrFail();

        // Template download streams valid CSV headers.
        Livewire::test(ManageSelectionScores::class)
            ->assertOk()
            ->callAction('downloadTemplate')
            ->assertFileDownloaded();

        // CSV import upserts AdmissionApplicantSelection rows and updates aggregate scores.
        Storage::fake('local');
        $csvContent = implode("\n", [
            'registration_number,exam_number,score,passing_status,notes',
            'PMB-2026-SEL-0001,KB260001,91.25,passed,Skor kemampuan bahasa sangat baik',
            'PMB-2026-SEL-0002,KB260002,54.00,failed,Belum mencapai batas minimal',
        ]);
        Storage::disk('local')->put('imports/selection-scores/test-scores.csv', $csvContent);

        $result = app(SelectionScoreService::class)->importFromFile(
            storedPath: 'imports/selection-scores/test-scores.csv',
            selectionTypeId: $kbSelection->getKey(),
            disk: 'local',
        );

        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame([], $result['errors']);

        $this->assertDatabaseHas('admission_applicant_selections', [
            'admission_applicant_id' => $aulia->getKey(),
            'ref_selection_type_id' => $kbSelection->getKey(),
            'exam_number' => 'KB260001',
            'score' => 91.25,
            'passing_status' => SelectionPassingStatus::Passed->value,
        ]);

        $this->assertDatabaseHas('admission_applicant_selections', [
            'admission_applicant_id' => $bagas->getKey(),
            'ref_selection_type_id' => $kbSelection->getKey(),
            'exam_number' => 'KB260002',
            'score' => 54.00,
            'passing_status' => SelectionPassingStatus::Failed->value,
        ]);

        // Re-importing updates existing records idempotently without creating duplicates.
        $secondResult = app(SelectionScoreService::class)->importFromFile(
            storedPath: 'imports/selection-scores/test-scores.csv',
            selectionTypeId: $kbSelection->getKey(),
            disk: 'local',
        );
        $this->assertSame(0, $secondResult['imported']);
        $this->assertSame(2, $secondResult['updated']);

        // Inline Edit modal updates record score cleanly.
        $kbRecord = AdmissionApplicantSelection::query()
            ->where('admission_applicant_id', $bagas->getKey())
            ->where('ref_selection_type_id', $kbSelection->getKey())
            ->firstOrFail();

        Livewire::test(ManageSelectionScores::class)
            ->callTableAction(EditAction::class, $kbRecord, data: [
                'exam_number' => 'KB260002',
                'score' => 78.00,
                'passing_status' => SelectionPassingStatus::Passed->value,
                'notes' => 'Perbaikan nilai setelah koreksi ulang',
            ])
            ->assertHasNoTableActionErrors();

        $kbRecord->refresh();
        $this->assertSame('78.00', (string) $kbRecord->score);
        $this->assertSame(SelectionPassingStatus::Passed, $kbRecord->passing_status);
    }

    public function test_selection_requirement_verification_generate_nilai_and_batal_nilai(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $admSelectionType = RefSelectionType::query()->where('code', 'ADM')->firstOrFail();
        $admReqType = RefRequirementType::query()->where('code', 'ADM')->firstOrFail();

        // Aulia starts with 3 accepted ADM requirements (25 pts each = 75.00) and 1 pending.
        $admSelection = AdmissionApplicantSelection::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->where('ref_selection_type_id', $admSelectionType->getKey())
            ->firstOrFail();

        // First clear ADM score via Batal Nilai.
        $livewire = Livewire::test(ManageSelectionRequirementVerifications::class)
            ->assertOk()
            ->filterTable('ref_requirement_type_id', (string) $admReqType->getKey())
            ->callAction('cancelScore')
            ->assertNotified();

        $admSelection->refresh();
        $this->assertNull($admSelection->score);
        $this->assertSame(SelectionPassingStatus::Pending, $admSelection->passing_status);

        // Now run Generate Nilai -> Aulia gets 75.00 (3 * 25.00) and Passed.
        $livewire->callAction('generateScore')
            ->assertNotified();

        $admSelection->refresh();
        $this->assertSame('75.00', (string) $admSelection->score);
        $this->assertSame(SelectionPassingStatus::Passed, $admSelection->passing_status);

        // Edit modal updates requirement status and stamps verifier metadata.
        $pendingReq = AdmissionApplicantRequirement::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->where('ref_requirement_type_id', $admReqType->getKey())
            ->where('verification_status', RequirementVerificationStatus::Pending->value)
            ->firstOrFail();

        $livewire->callTableAction(EditAction::class, $pendingReq, data: [
            'verification_status' => RequirementVerificationStatus::Accepted->value,
            'requirement_points' => 25.00,
            'choice_points' => 0.00,
            'notes' => 'Pasfoto diverifikasi jelas',
        ])->assertHasNoTableActionErrors();

        $pendingReq->refresh();
        $this->assertSame(RequirementVerificationStatus::Accepted, $pendingReq->verification_status);
        $this->assertSame($this->admissionAdmin->getKey(), $pendingReq->verified_by);
        $this->assertNotNull($pendingReq->verified_at);

        // Re-running Generate Nilai now computes 100.00 (4 * 25.00).
        $livewire->callAction('generateScore')->assertNotified();
        $this->assertSame('100.00', (string) $admSelection->fresh()->score);
    }

    public function test_applicant_score_entry_page_updates_weighted_compositions_and_adds_stage(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $tpaType = RefSelectionType::query()->where('code', 'TPA')->firstOrFail();
        $wkType = RefSelectionType::query()->where('code', 'WK')->firstOrFail();
        $comp02 = RefSelectionComposition::query()->where('code', '02')->firstOrFail();
        $comp03 = RefSelectionComposition::query()->where('code', '03')->firstOrFail();

        $tpaRecord = AdmissionApplicantSelection::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->where('ref_selection_type_id', $tpaType->getKey())
            ->firstOrFail();

        $livewire = Livewire::test(ApplicantScoreEntryPage::class)
            ->set('selectedApplicantId', $aulia->getKey())
            ->assertOk()
            ->assertSee('Aulia Rahma')
            ->assertCanSeeTableRecords([$tpaRecord]);

        // Edit TPA composition scores: 40% * 80 + 60% * 90 = 32 + 54 = 86.00.
        $livewire->callTableAction('editScore', $tpaRecord, data: [
            'exam_number' => 'EXM260001',
            'composition_scores' => [
                [
                    'composition_id' => $comp02->getKey(),
                    'composition_name' => $comp02->name,
                    'weight' => 40,
                    'score' => 80,
                ],
                [
                    'composition_id' => $comp03->getKey(),
                    'composition_name' => $comp03->name,
                    'weight' => 60,
                    'score' => 90,
                ],
            ],
            'passing_status' => SelectionPassingStatus::Passed->value,
            'notes' => 'Komposisi TPA diperbarui',
        ])->assertHasNoTableActionErrors();

        $tpaRecord->refresh();
        $this->assertSame('86.00', (string) $tpaRecord->score);

        // Add a new selection stage (Wawancara Keagamaan).
        $livewire->callAction('addStage', data: [
            'ref_selection_type_id' => $wkType->getKey(),
            'exam_number' => 'WK260001',
            'composition_scores' => [],
            'score' => 92.00,
            'passing_status' => SelectionPassingStatus::Passed->value,
            'notes' => 'Lulus wawancara',
        ])->assertHasNoActionErrors();

        $this->assertDatabaseHas('admission_applicant_selections', [
            'admission_applicant_id' => $aulia->getKey(),
            'ref_selection_type_id' => $wkType->getKey(),
            'score' => 92.00,
            'passing_status' => SelectionPassingStatus::Passed->value,
        ]);
    }

    public function test_applicant_requirement_checklist_page_one_click_verification_and_sync(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $admType = RefRequirementType::query()->where('code', 'ADM')->firstOrFail();
        $dfuType = RefRequirementType::query()->where('code', 'DFU')->firstOrFail();

        $pendingReq = AdmissionApplicantRequirement::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->where('ref_requirement_type_id', $admType->getKey())
            ->where('verification_status', RequirementVerificationStatus::Pending->value)
            ->firstOrFail();

        $livewire = Livewire::test(ApplicantRequirementChecklistPage::class)
            ->set('selectedApplicantId', $aulia->getKey())
            ->set('selectedRequirementTypeId', $admType->getKey())
            ->assertOk()
            ->assertCanSeeTableRecords([$pendingReq]);

        // One-click revision, then one-click accept.
        $livewire->callTableAction('revision', $pendingReq)->assertNotified();
        $this->assertSame(RequirementVerificationStatus::Revision, $pendingReq->fresh()->verification_status);

        $livewire->callTableAction('accept', $pendingReq)->assertNotified();
        $this->assertSame(RequirementVerificationStatus::Accepted, $pendingReq->fresh()->verification_status);

        // Switch to DFU and sync missing checklist items.
        $livewire->set('selectedRequirementTypeId', $dfuType->getKey())
            ->callAction('syncChecklist')
            ->assertNotified();

        $this->assertGreaterThan(
            0,
            AdmissionApplicantRequirement::query()
                ->where('admission_applicant_id', $aulia->getKey())
                ->where('ref_requirement_type_id', $dfuType->getKey())
                ->count(),
        );
    }

    public function test_ukt_pendaftar_generate_validate_and_cancel_workflows(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $bagas = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0002')->firstOrFail();
        $citra = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0003')->firstOrFail();

        // Mark Citra as KIP-K Passed so Generate UKT assigns UKT KIP Kuliah to her.
        $citra->forceFill(['kipk_status' => KipkPassingStatus::Passed])->save();

        // Reset all 3 applicants' UKT columns first.
        Applicant::query()->whereIn('id', [$aulia->getKey(), $bagas->getKey(), $citra->getKey()])->update([
            'ukt_accepted_docs' => 0,
            'ukt_score' => null,
            'ukt_group_name' => null,
            'ukt_amount' => null,
            'is_ukt_validated' => false,
        ]);

        $livewire = Livewire::test(ApplicantUktPage::class)
            ->assertOk()
            ->callAction('generateUkt')
            ->assertNotified();

        $aulia->refresh();
        $bagas->refresh();
        $citra->refresh();

        // Aulia: 1 doc, 20 + 15 = 35.00 => Kelompok UKT 2.
        $this->assertSame(1, $aulia->ukt_accepted_docs);
        $this->assertSame('35.00', (string) $aulia->ukt_score);
        $this->assertSame('Kelompok UKT 2', $aulia->ukt_group_name);
        $this->assertFalse($aulia->is_ukt_validated);

        // Bagas: 1 doc, 20 + 45 = 65.00 => Kelompok UKT 4.
        $this->assertSame(1, $bagas->ukt_accepted_docs);
        $this->assertSame('65.00', (string) $bagas->ukt_score);
        $this->assertSame('Kelompok UKT 4', $bagas->ukt_group_name);

        // Citra: KIP-K passed => UKT KIP Kuliah (Rp 0).
        $this->assertSame(ApplicantUktService::GROUP_KIPK, $citra->ukt_group_name);
        $this->assertSame('0.00', (string) $citra->ukt_amount);

        // Validate UKT for all filtered applicants.
        $livewire->callAction('validateUkt')->assertNotified();
        $this->assertTrue($aulia->fresh()->is_ukt_validated);
        $this->assertTrue($bagas->fresh()->is_ukt_validated);
        $this->assertTrue($citra->fresh()->is_ukt_validated);

        // Batal UKT must NOT clear validated applicants.
        $livewire->callAction('cancelUkt')->assertNotified();
        $this->assertSame('Kelompok UKT 2', $aulia->fresh()->ukt_group_name);

        // Batal Validasi UKT unlocks them, then Batal UKT resets them.
        $livewire->callAction('cancelValidationUkt')->assertNotified();
        $this->assertFalse($aulia->fresh()->is_ukt_validated);

        $livewire->callAction('cancelUkt')->assertNotified();
        $aulia->refresh();
        $this->assertSame(0, $aulia->ukt_accepted_docs);
        $this->assertNull($aulia->ukt_score);
        $this->assertNull($aulia->ukt_group_name);
    }

    public function test_kip_kuliah_process_and_cancel_passing_workflows(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $citra = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0003')->firstOrFail();
        $this->assertSame(KipkPassingStatus::Pending, $citra->kipk_status);

        $livewire = Livewire::test(ApplicantKipkPage::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$citra])
            ->callAction('processPassing')
            ->assertNotified();

        $citra->refresh();
        $this->assertSame(1, $citra->kipk_accepted_docs);
        $this->assertSame('25.00', (string) $citra->kipk_score);
        $this->assertSame(KipkPassingStatus::Passed, $citra->kipk_status);

        $livewire->callAction('cancelPassing')->assertNotified();
        $this->assertSame(KipkPassingStatus::Pending, $citra->fresh()->kipk_status);
    }

    public function test_uat_demo_seeder_seeds_selection_operations_idempotently(): void
    {
        $this->seed(UatDemoSeeder::class);
        $selectionCount = AdmissionApplicantSelection::query()->count();
        $requirementCount = AdmissionApplicantRequirement::query()->count();

        $this->assertGreaterThan(0, $selectionCount);
        $this->assertGreaterThan(0, $requirementCount);

        $this->seed(UatDemoSeeder::class);

        $this->assertSame($selectionCount, AdmissionApplicantSelection::query()->count());
        $this->assertSame($requirementCount, AdmissionApplicantRequirement::query()->count());
    }
}
