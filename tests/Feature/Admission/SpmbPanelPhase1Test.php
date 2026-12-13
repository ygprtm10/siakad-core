<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Admission\AdmissionInterests\AdmissionInterestResource;
use App\Filament\Resources\Admission\Applicants\Pages\ListApplicants;
use App\Filament\Spmb\Pages\LoginAsApplicantPage;
use App\Filament\Spmb\Pages\OneDayServicePage;
use App\Filament\Spmb\Pages\SpmbDashboard;
use App\Filament\Spmb\Widgets\SpmbStatsOverviewWidget;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for SPMB Panel Refactor Phase 1:
 * - /spmb panel rename, legacy /admission redirects, and SEVIMA top navigation
 * - Filterable SPMB Dashboard & StatsOverviewWidget
 * - Upgraded Pendaftar table, AboveContent filters, and Calon Peminat header action
 * - One Day Service (ODS) 4-stage pipeline, Sudah Dihubungi toggle, CSV export,
 *   Verifikasi modal, quick selection pass/fail, and Verifikasi Berkas + Fast ODS NIM generation.
 */
class SpmbPanelPhase1Test extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Operator',
            'email' => 'spmb.operator@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_spmb_panel_top_navigation_brand_subtitle_and_legacy_admission_redirects(): void
    {
        // Legacy /admission routes redirect cleanly to /spmb (while preserving /admission/login and /admission/register).
        $this->get('/admission')->assertRedirect('/spmb');
        $this->get('/admission/one-day-service')->assertRedirect('/spmb/one-day-service');
        $this->get('/admission/login')->assertRedirect('/gate/login');
        $this->get('/spmb/login')->assertRedirect('/gate/login');
        $this->get('/admission/register')->assertRedirect('/pmb/register');

        $panel = Filament::getPanel('spmb');
        $this->assertTrue($panel->hasTopNavigation());

        app()->setLocale('id');

        $response = $this->actingAs($this->admissionAdmin)->get('/spmb');
        $response->assertOk();
        $response->assertSee('SIM Seleksi Penerimaan Mahasiswa Baru');
        $response->assertSee('Dashboard');
        $response->assertSee('Pendaftar');
        $response->assertSee('One Day Service');
        $response->assertSee('Login As');
        $response->assertSee('Pengaturan');
        $response->assertSee('Seleksi');
        $response->assertSee('Kelulusan');
        $response->assertSee('Referensi');
        $response->assertSee('Laporan');
        $response->assertSee(url('/gate'));

        // Verify Login As page renders active applicant accounts.
        $this->actingAs($this->admissionAdmin)
            ->get('/spmb/login-as')
            ->assertOk();

        Filament::setCurrentPanel($panel);
        Livewire::test(LoginAsApplicantPage::class)->assertOk();
    }

    public function test_spmb_dashboard_and_stats_overview_widget_filter_by_period_and_study_program(): void
    {
        $periodA = AcademicPeriod::query()->active()->firstOrFail();
        $periodB = AcademicPeriod::query()->create([
            'code' => '20271',
            'name' => '2027/2028 Ganjil',
            'academic_year' => '2027/2028',
            'semester_type' => 1,
            'start_date' => '2027-09-01',
            'end_date' => '2028-01-31',
            'is_active' => false,
        ]);

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $waveA = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $waveB = AdmissionWave::query()->create([
            'academic_period_id' => $periodB->getKey(),
            'code' => 'WAVE-2027-1',
            'name' => 'Gelombang 1 2027',
            'wave_number' => 1,
            'start_date' => '2027-01-01',
            'end_date' => '2027-06-30',
            'registration_fee' => 250000,
            'reregistration_fee' => 0,
            'nim_prefix' => '2027',
            'nim_sequence_length' => 4,
            'nim_last_sequence' => 0,
            'is_active' => true,
        ]);
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();

        // Seed 2 leads in Period A (1 IF, 1 SI) and 1 lead in Period B (IF)
        AdmissionInterest::query()->create([
            'admission_track_id' => $track->getKey(),
            'full_name' => 'Lead Period A IF',
            'whatsapp_number' => '081200010001',
            'school_origin' => 'SMAN 1',
            'degree_level' => 'S1',
            'planned_entry_year' => $periodA->academic_year,
            'first_study_program_id' => $ifProgram->getKey(),
            'consent_given' => true,
        ]);
        AdmissionInterest::query()->create([
            'admission_track_id' => $track->getKey(),
            'full_name' => 'Lead Period A SI',
            'whatsapp_number' => '081200010002',
            'school_origin' => 'SMAN 2',
            'degree_level' => 'S1',
            'planned_entry_year' => $periodA->academic_year,
            'first_study_program_id' => $siProgram->getKey(),
            'consent_given' => true,
        ]);
        AdmissionInterest::query()->create([
            'admission_track_id' => $track->getKey(),
            'full_name' => 'Lead Period B IF',
            'whatsapp_number' => '081200010003',
            'school_origin' => 'SMAN 3',
            'degree_level' => 'S1',
            'planned_entry_year' => $periodB->academic_year,
            'first_study_program_id' => $ifProgram->getKey(),
            'consent_given' => true,
        ]);

        // Seed applicants:
        // 1. Period A, IF, Passed + Re-registered
        Applicant::query()->create([
            'admission_wave_id' => $waveA->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'SPMB-DASH-001',
            'full_name' => 'Applicant A IF Rereg',
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'is_reregistered' => true,
            'reregistered_at' => now(),
        ]);

        // 2. Period A, IF, Passed (not re-registered yet)
        Applicant::query()->create([
            'admission_wave_id' => $waveA->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'SPMB-DASH-002',
            'full_name' => 'Applicant A IF Passed',
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'is_reregistered' => false,
        ]);

        // 3. Period A, SI, Submitted
        Applicant::query()->create([
            'admission_wave_id' => $waveA->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'SPMB-DASH-003',
            'full_name' => 'Applicant A SI Submitted',
            'first_choice_program_id' => $siProgram->getKey(),
            'status' => ApplicantStatus::Submitted,
            'is_reregistered' => false,
        ]);

        // 4. Period B, IF, Enrolled
        Applicant::query()->create([
            'admission_wave_id' => $waveB->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'SPMB-DASH-004',
            'full_name' => 'Applicant B IF Enrolled',
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Enrolled,
            'is_reregistered' => true,
            'reregistered_at' => now(),
        ]);

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // Dashboard page renders filter form and stats widget cleanly.
        Livewire::test(SpmbDashboard::class)
            ->assertOk()
            ->assertSee('Jumlah Peminat')
            ->assertSee('Jumlah Pendaftar')
            ->assertSee('Diterima Program Studi')
            ->assertSee('Jumlah Daftar Ulang');

        // Verify filtered stats for Period A + IF:
        // Interests = 1, Applicants = 2, Accepted = 2, Reregistered = 1.
        $filteredWidget = Livewire::test(SpmbStatsOverviewWidget::class, [
            'pageFilters' => [
                'academic_period_id' => $periodA->getKey(),
                'study_program_id' => $ifProgram->getKey(),
            ],
        ]);
        $filteredWidget->assertOk();

        /** @var array<int, \Filament\Widgets\StatsOverviewWidget\Stat> $stats */
        $stats = $this->callProtectedMethod($filteredWidget->instance(), 'getStats');
        $this->assertSame('1', (string) $stats[0]->getValue());
        $this->assertSame('2', (string) $stats[1]->getValue());
        $this->assertSame('2', (string) $stats[2]->getValue());
        $this->assertSame('1', (string) $stats[3]->getValue());

        // Verify filtered stats for Period B + IF:
        // Interests = 1, Applicants = 1, Accepted = 1, Reregistered = 1.
        $periodBWidget = Livewire::test(SpmbStatsOverviewWidget::class, [
            'pageFilters' => [
                'academic_period_id' => $periodB->getKey(),
                'study_program_id' => $ifProgram->getKey(),
            ],
        ]);
        $periodBStats = $this->callProtectedMethod($periodBWidget->instance(), 'getStats');
        $this->assertSame('1', (string) $periodBStats[0]->getValue());
        $this->assertSame('1', (string) $periodBStats[1]->getValue());
        $this->assertSame('1', (string) $periodBStats[2]->getValue());
        $this->assertSame('1', (string) $periodBStats[3]->getValue());
    }

    public function test_pendaftar_table_columns_above_content_filters_and_prospective_leads_header_action(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();

        $applicantIf = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $regularTrack->getKey(),
            'registration_number' => 'PMB-TBL-1001',
            'full_name' => 'Rina Kartika',
            'email' => 'rina.kartika@example.test',
            'phone' => '081211110001',
            'first_choice_program_id' => $ifProgram->getKey(),
            'second_choice_program_id' => $siProgram->getKey(),
            'status' => ApplicantStatus::Submitted,
            'is_reregistered' => false,
        ]);

        $applicantSi = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $kipkTrack->getKey(),
            'registration_number' => 'PMB-TBL-1002',
            'full_name' => 'Budi Santoso',
            'email' => 'budi.santoso@example.test',
            'phone' => '081211110002',
            'first_choice_program_id' => $siProgram->getKey(),
            'accepted_program_id' => $siProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'is_reregistered' => true,
            'nim' => '2026SI9001',
        ]);

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // Page renders Calon Peminat header button linking to AdmissionInterestResource.
        $this->get('/spmb/admission/applicants')
            ->assertOk()
            ->assertSee('Calon Peminat')
            ->assertSee(AdmissionInterestResource::getUrl('index'), false)
            ->assertSee('Rina Kartika')
            ->assertSee('PMB-TBL-1001')
            ->assertSee('RK')
            ->assertSee('2026SI9001');

        // Verify all 6 AboveContent table filters work cleanly.
        Livewire::test(ListApplicants::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$applicantIf, $applicantSi])
            ->filterTable('academic_period_id', $period->getKey())
            ->assertCanSeeTableRecords([$applicantIf, $applicantSi])
            ->filterTable('admission_track_id', $regularTrack->getKey())
            ->assertCanSeeTableRecords([$applicantIf])
            ->assertCanNotSeeTableRecords([$applicantSi])
            ->resetTableFilters()
            ->filterTable('status', ApplicantStatus::Passed->value)
            ->assertCanSeeTableRecords([$applicantSi])
            ->assertCanNotSeeTableRecords([$applicantIf])
            ->resetTableFilters()
            ->filterTable('learning_system', (string) $regularTrack->learning_system)
            ->assertCanSeeTableRecords([$applicantIf])
            ->assertCanNotSeeTableRecords([$applicantSi]);
    }

    public function test_one_day_service_stage_switching_contact_toggle_csv_export_and_verification_actions(): void
    {
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $reregFeeType = FeeType::query()->where('code', 'REREG')->first()
            ?? FeeType::query()->firstOrFail();

        // Ensure wave has clean NIM prefix for Fast ODS generation.
        $wave->forceFill([
            'nim_prefix' => '2026ODS',
            'nim_sequence_length' => 4,
            'reregistration_fee' => 1000000,
        ])->save();

        // Stage 1 lead (uncontacted)
        $lead = AdmissionInterest::query()->create([
            'admission_track_id' => $regularTrack->getKey(),
            'full_name' => 'Dinda Aulia',
            'whatsapp_number' => '081355551111',
            'email' => 'dinda.aulia@example.test',
            'school_origin' => 'SMAN 4 Jakarta',
            'degree_level' => 'S1',
            'planned_entry_year' => '2026/2027',
            'first_study_program_id' => $ifProgram->getKey(),
            'consent_given' => true,
            'is_contacted' => false,
        ]);

        // Stage 2 submitted applicant (for Verifikasi modal: approve)
        $submittedApplicant = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $regularTrack->getKey(),
            'registration_number' => 'ODS-STAGE2-001',
            'full_name' => 'Fajar Pratama',
            'first_choice_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Submitted,
            'submitted_at' => now(),
            'is_reregistered' => false,
        ]);

        // Stage 2 second submitted applicant (for Verifikasi modal: revision)
        $revisionApplicant = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $regularTrack->getKey(),
            'registration_number' => 'ODS-STAGE2-002',
            'full_name' => 'Gita Sari',
            'first_choice_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Submitted,
            'submitted_at' => now(),
            'is_reregistered' => false,
        ]);

        // Stage 4 passed applicant with settled re-registration fee & pending re-registration docs
        $reregApplicant = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $regularTrack->getKey(),
            'registration_number' => 'ODS-STAGE4-001',
            'full_name' => 'Hendra Wijaya',
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'passed_at' => now(),
            'is_reregistered' => false,
        ]);

        Invoice::query()->create([
            'invoice_number' => 'INV-ODS-REREG-001',
            'academic_period_id' => $wave->academic_period_id,
            'fee_type_id' => $reregFeeType->getKey(),
            'blocking_stage' => FeeBlockingStage::Reregistration,
            'applicant_id' => $reregApplicant->getKey(),
            'gross_amount' => 1000000,
            'discount_amount' => 0,
            'net_amount' => 1000000,
            'admin_fee' => 0,
            'total_payable' => 1000000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => InvoiceStatus::Paid,
            'paid_at' => now(),
        ]);

        $requiredReregTypes = DocumentType::query()
            ->forStage(AdmissionDocumentStage::Reregistration)
            ->where('is_required', true)
            ->get();

        foreach ($requiredReregTypes as $docType) {
            ApplicantDocument::query()->create([
                'applicant_id' => $reregApplicant->getKey(),
                'document_type_id' => $docType->getKey(),
                'file_path' => 'admission-documents/rereg-'.$docType->code.'.pdf',
                'original_file_name' => 'rereg-'.$docType->code.'.pdf',
                'verification_status' => DocumentVerificationStatus::Pending,
            ]);
        }

        // Stage 4 second passed applicant with unpaid re-registration fee
        $unpaidReregApplicant = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $regularTrack->getKey(),
            'registration_number' => 'ODS-STAGE4-002',
            'full_name' => 'Indra Gunawan',
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'passed_at' => now(),
            'is_reregistered' => false,
        ]);

        Invoice::query()->create([
            'invoice_number' => 'INV-ODS-REREG-002',
            'academic_period_id' => $wave->academic_period_id,
            'fee_type_id' => $reregFeeType->getKey(),
            'blocking_stage' => FeeBlockingStage::Reregistration,
            'applicant_id' => $unpaidReregApplicant->getKey(),
            'gross_amount' => 1000000,
            'discount_amount' => 0,
            'net_amount' => 1000000,
            'admin_fee' => 0,
            'total_payable' => 1000000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => InvoiceStatus::Unpaid,
        ]);

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // Page route responds 200 with header action and stage cards.
        $this->get('/spmb/one-day-service')
            ->assertOk()
            ->assertSee('Cari Semua Pendaftar')
            ->assertSee('Peminat')
            ->assertSee('Pendaftar')
            ->assertSee('Peserta Seleksi')
            ->assertSee('Daftar Ulang');

        // Stage 1: Peminat -> verify uncontacted lead, CSV export, and Sudah Dihubungi toggle.
        $ods = Livewire::test(OneDayServicePage::class)
            ->assertSet('activeStage', 'interests')
            ->assertSet('activeSubTab', 'uncontacted')
            ->assertSee('Dinda Aulia')
            ->assertSee('1 Peminat Baru')
            ->call('exportContactsCsv')
            ->assertFileDownloaded()
            ->call('toggleInterestContacted', $lead->getKey())
            ->assertNotified()
            ->assertDontSee('Dinda Aulia');

        $lead->refresh();
        $this->assertTrue($lead->is_contacted);
        $this->assertNotNull($lead->contacted_at);

        // Switching to Sudah Dihubungi sub-tab displays Dinda Aulia.
        $ods->call('selectSubTab', 'contacted')
            ->assertSee('Dinda Aulia');

        // Stage 2: Pendaftar -> switch stage, verify modal approve & revision actions.
        $ods->call('selectStage', 'applicants')
            ->assertSet('activeStage', 'applicants')
            ->assertSet('activeSubTab', 'needs_verification')
            ->assertSee('Fajar Pratama')
            ->assertSee('Gita Sari')
            ->callAction('verifyApplicant', data: [
                'decision' => 'approve',
                'notes' => 'Berkas lengkap di loket ODS',
            ], arguments: [
                'applicant_id' => $submittedApplicant->getKey(),
            ])
            ->assertNotified();

        $submittedApplicant->refresh();
        $this->assertSame(ApplicantStatus::Verified, $submittedApplicant->status);
        $this->assertNotNull($submittedApplicant->verified_at);

        $ods->callAction('verifyApplicant', data: [
            'decision' => 'revision',
            'notes' => 'Mohon unggah ulang scan KTP yang jelas',
        ], arguments: [
            'applicant_id' => $revisionApplicant->getKey(),
        ])
            ->assertNotified();

        $revisionApplicant->refresh();
        $this->assertSame(ApplicantStatus::Draft, $revisionApplicant->status);
        $this->assertSame('Mohon unggah ulang scan KTP yang jelas', $revisionApplicant->selection_notes);

        // Stage 3: Peserta Seleksi -> Fajar Pratama is now Verified -> quick one-click pass.
        $ods->call('selectStage', 'selection')
            ->assertSet('activeStage', 'selection')
            ->assertSet('activeSubTab', 'in_selection')
            ->assertSee('Fajar Pratama')
            ->call('quickPassApplicant', $submittedApplicant->getKey())
            ->assertNotified();

        $submittedApplicant->refresh();
        $this->assertSame(ApplicantStatus::Passed, $submittedApplicant->status);
        $this->assertSame($ifProgram->getKey(), $submittedApplicant->accepted_program_id);

        // Stage 4: Daftar Ulang -> verify sub-tabs (needs_verification, unpaid, completed) & Verifikasi Berkas + Fast NIM.
        $ods->call('selectStage', 'reregistration')
            ->assertSet('activeStage', 'reregistration')
            ->assertSet('activeSubTab', 'needs_verification')
            ->assertSee('Hendra Wijaya')
            ->assertDontSee('Indra Gunawan');

        $ods->call('selectSubTab', 'unpaid')
            ->assertSee('Indra Gunawan')
            ->assertDontSee('Hendra Wijaya');

        $ods->call('selectSubTab', 'needs_verification')
            ->callAction('verifyReregistration', data: [
                'decision' => 'approve',
                'generate_nim' => true,
                'notes' => 'Berkas daftar ulang sah, NIM terbit langsung via ODS',
            ], arguments: [
                'applicant_id' => $reregApplicant->getKey(),
            ])
            ->assertNotified();

        $reregApplicant->refresh();
        $this->assertTrue($reregApplicant->is_reregistered);
        $this->assertNotNull($reregApplicant->reregistered_at);
        $this->assertNotNull($reregApplicant->nim);
        $this->assertStringStartsWith('2026ODS', (string) $reregApplicant->nim);

        $ods->call('selectSubTab', 'completed')
            ->assertSee('Hendra Wijaya')
            ->assertSee((string) $reregApplicant->nim);
    }

    /**
     * Invoke a protected method on a Livewire widget instance for direct stat verification.
     */
    private function callProtectedMethod(object $instance, string $method): mixed
    {
        $reflection = new \ReflectionMethod($instance, $method);

        return $reflection->invoke($instance);
    }
}
