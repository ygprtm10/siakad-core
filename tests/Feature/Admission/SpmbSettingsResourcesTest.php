<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionTrackType;
use App\Enums\ApplicantStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Filament\Spmb\Resources\ProgramDistributions\Pages\ManageProgramDistributions;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\EditRegistrationPeriod;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ListRegistrationPeriods;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodProgramTypes;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodQuestionnaires;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodRequirements;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodSelectionComposition;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodSelections;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodStudyPrograms;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodTariffs;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ViewRegistrationPeriod;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Filament\Spmbfront\Pages\ApplicantJourneyPage;
use App\Livewire\Pmb\RegistrationWizard;
use App\Mail\ApplicantCredentialsMail;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackProgramType;
use App\Models\Admission\AdmissionTrackQuestionnaire;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Admission\AdmissionTrackSelection;
use App\Models\Admission\AdmissionTrackSelectionComposition;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\AdmissionTrackTariff;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RefQuestionnaireAnswer;
use App\Models\Reference\RefQuestionnaireQuestion;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for SPMB Settings Resources:
 * - Menu 1: Periode Pendaftaran (RegistrationPeriodResource) list table, AboveContent filters,
 *   funnel counts, paid/free indicator, and all 7 SubNavigationPosition::Start sub-navigation pages.
 * - Menu 2: Program Studi / Sebaran Program Studi (ProgramDistributionResource) list table,
 *   AboveContent filters, Tambah/Edit/Delete modals, and Salin Data copy modal action.
 */
class SpmbSettingsResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Settings Admin',
            'email' => 'spmb.settings@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_registration_periods_table_columns_filters_and_funnel_counts(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $openWave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $closedWave = AdmissionWave::query()->where('code', 'WAVE-2026-EARLY-CLOSED')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();
        $closedTrack = AdmissionTrack::query()->where('code', 'EARLY_BIRD_CLOSED')->firstOrFail();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        // Mark one track inactive to verify the Status (Aktif/Nonaktif) filter.
        $postgradTrack = AdmissionTrack::query()->where('code', 'POSTGRAD_REGULAR')->firstOrFail();
        $postgradTrack->update(['is_active' => false]);

        // Seed funnel activity on REGULAR_WAVE_1: 1 lead, 2 applicants (1 passed + reregistered, 1 enrolled).
        AdmissionInterest::query()->create([
            'admission_track_id' => $regularTrack->getKey(),
            'full_name' => 'Funnel Lead One',
            'whatsapp_number' => '081233334444',
            'school_origin' => 'SMAN 1',
            'degree_level' => 'S1',
            'planned_entry_year' => $period->academic_year,
            'first_study_program_id' => $ifProgram->getKey(),
            'consent_given' => true,
        ]);

        Applicant::query()->create([
            'admission_wave_id' => $openWave->getKey(),
            'admission_track_id' => $regularTrack->getKey(),
            'registration_number' => 'SPMB-FNL-001',
            'full_name' => 'Funnel Applicant Passed',
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'is_reregistered' => true,
        ]);

        Applicant::query()->create([
            'admission_wave_id' => $openWave->getKey(),
            'admission_track_id' => $regularTrack->getKey(),
            'registration_number' => 'SPMB-FNL-002',
            'full_name' => 'Funnel Applicant Enrolled',
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Enrolled,
            'is_reregistered' => true,
        ]);

        $this->assertTrue($regularTrack->isPaidForm());
        $this->assertFalse($kipkTrack->isPaidForm());

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // Page route renders SEVIMA columns, open/closed badges, and funnel counts.
        $this->get('/spmb/registration-periods')
            ->assertOk()
            ->assertSee('Periode Pendaftaran')
            ->assertSee('Nama Periode Pendaftaran')
            ->assertSee('Jalur Pendaftaran')
            ->assertSee('Waktu Pelaksanaan')
            ->assertSee('Bayar')
            ->assertSee('Funnel Pendaftaran')
            ->assertSee('Dibuka')
            ->assertSee('Pendaftaran Ditutup')
            ->assertSee('Peminat: 1')
            ->assertSee('Pendaftar: 2')
            ->assertSee('Lulus: 2')
            ->assertSee('Daftar Ulang: 2')
            ->assertSee('Mahasiswa: 1');

        // Verify ViewAction exists and all AboveContent relational filters work cleanly on SQLite & MySQL compatible queries.
        $waveTwoRef = RefAdmissionWave::query()->where('code', '2')->firstOrFail();
        $kipkTrackRef = RefAdmissionTrack::query()->where('code', '5')->firstOrFail();
        $employeeSystemRef = RefLearningSystem::query()->where('code', '2')->firstOrFail();

        Livewire::test(ListRegistrationPeriods::class)
            ->assertOk()
            ->assertTableActionExists(ViewAction::class)
            ->assertTableActionHasUrl(ViewAction::class, RegistrationPeriodResource::getUrl('view', ['record' => $regularTrack]), $regularTrack)
            ->assertCanSeeTableRecords([$regularTrack, $kipkTrack, $closedTrack, $postgradTrack])
            ->filterTable('academic_period_id', $period->getKey())
            ->assertCanSeeTableRecords([$regularTrack, $kipkTrack])
            ->resetTableFilters()
            ->filterTable('ref_admission_wave_id', $waveTwoRef->getKey())
            ->assertCanSeeTableRecords([$closedTrack])
            ->assertCanNotSeeTableRecords([$regularTrack])
            ->resetTableFilters()
            ->filterTable('ref_admission_track_id', $kipkTrackRef->getKey())
            ->assertCanSeeTableRecords([$kipkTrack])
            ->assertCanNotSeeTableRecords([$regularTrack])
            ->resetTableFilters()
            ->filterTable('ref_learning_system_id', $employeeSystemRef->getKey())
            ->assertCanSeeTableRecords([$postgradTrack])
            ->assertCanNotSeeTableRecords([$regularTrack])
            ->resetTableFilters()
            ->filterTable('is_active', '0')
            ->assertCanSeeTableRecords([$postgradTrack])
            ->assertCanNotSeeTableRecords([$regularTrack])
            ->resetTableFilters()
            ->filterTable('registration_status', 'open')
            ->assertCanSeeTableRecords([$regularTrack, $kipkTrack])
            ->assertCanNotSeeTableRecords([$closedTrack])
            ->filterTable('registration_status', 'closed')
            ->assertCanSeeTableRecords([$closedTrack])
            ->assertCanNotSeeTableRecords([$regularTrack]);
    }

    public function test_registration_period_detail_and_all_seven_sub_navigation_pages(): void
    {
        $track = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();

        $this->assertSame(SubNavigationPosition::Start, RegistrationPeriodResource::getSubNavigationPosition());

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // 1a. Data Periode View Page (/spmb/registration-periods/{record}): SEVIMA 2-column summary + 3 Tabs + all 8 left sub-nav links.
        $this->get('/spmb/registration-periods/'.$track->getKey())
            ->assertOk()
            ->assertSee('Kembali')
            ->assertSee('Data Periode')
            ->assertSee('Jenis Program')
            ->assertSee('Tarif Formulir')
            ->assertSee('Program Studi')
            ->assertSee('Seleksi Pendaftaran')
            ->assertSee('Komposisi Seleksi')
            ->assertSee('Syarat Pendaftaran')
            ->assertSee('Kuesioner')
            ->assertSee('Nama')
            ->assertSee('Periode')
            ->assertSee('Gelombang')
            ->assertSee('Jalur')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Jenis Pendaftaran')
            ->assertSee('Jenjang Pendidikan')
            ->assertSee('Proses Seleksi')
            ->assertSee('Status')
            ->assertSee('Pelengkap')
            ->assertSee('Pengaturan')
            ->assertSee('Keterangan')
            ->assertSee('Tanggal Mulai')
            ->assertSee('Tanggal Akhir')
            ->assertSee('Tanggal Akhir Finalisasi')
            ->assertSee('Tanggal Awal Daftar Ulang')
            ->assertSee('Tanggal Akhir Daftar Ulang')
            ->assertSee('Berbayar?')
            ->assertSee('Konsentrasi')
            ->assertSee('Batas Expired VA Formulir')
            ->assertSee('Jumlah NIK Unik')
            ->assertSee('Buka KIP Kuliah?')
            ->assertSee('Kode Pendaftar')
            ->assertSee('Jml. Kode Pendaftar')
            ->assertSee('No. Ujian')
            ->assertSee('Jml. No. Ujian')
            ->assertSee('No. Urut')
            ->assertSee('Penilaian Rapor?')
            ->assertSee('Dapat Menggunakan Referral Rekomendasi')
            ->assertSee('Tarif Formulir Efektif')
            ->assertSee($track->name);

        Livewire::test(ViewRegistrationPeriod::class, ['record' => $track->getKey()])
            ->assertOk()
            ->assertActionExists('back')
            ->assertActionHasUrl('back', RegistrationPeriodResource::getUrl('index'))
            ->assertActionExists(EditAction::class);

        // 1b. Data Periode Edit Page (/spmb/registration-periods/{record}/edit): left sidebar sub-nav + 3 Tabs
        $this->get('/spmb/registration-periods/'.$track->getKey().'/edit')
            ->assertOk()
            ->assertSee('Data Periode')
            ->assertSee('Jenis Program')
            ->assertSee('Tarif Formulir')
            ->assertSee('Program Studi')
            ->assertSee('Seleksi Pendaftaran')
            ->assertSee('Syarat Pendaftaran')
            ->assertSee('Kuesioner')
            ->assertSee('Pelengkap')
            ->assertSee('Pengaturan')
            ->assertSee('Keterangan');

        Livewire::test(EditRegistrationPeriod::class, ['record' => $track->getKey()])
            ->assertOk()
            ->fillForm([
                // Pelengkap
                'is_paid' => true,
                'va_expiry_days' => 21,
                'max_unique_nik' => 3,
                'reregistration_reminder_days' => 5,
                'max_kipk_points' => 85,
                'applicant_code_prefix' => 'PMB26X',
                'applicant_code_digits' => 5,
                'exam_number_prefix' => 'EX26X',
                'exam_number_digits' => 4,
                'uses_report_card_scoring' => true,
                'allows_referral' => false,
                // Pengaturan
                'max_entry_year' => 2027,
                'max_graduation_year' => 2026,
                'min_birth_date' => '2000-01-01',
                'max_birth_date' => '2010-12-31',
                'show_quota' => true,
                'show_pesantren_data' => true,
                'show_selection_score' => true,
                'score_announcement_date' => '2027-02-01',
                'score_announcement_time' => '09:00',
                'acceptance_announcement_date' => '2027-02-05',
                'acceptance_announcement_time' => '14:30',
                'can_edit_biodata' => true,
                'can_change_program' => true,
                'can_choose_same_program' => true,
                'can_choose_same_faculty' => false,
                'allows_voucher' => true,
                'opens_scholarship' => true,
                'generate_selection_invoice_on_finalization' => true,
                'auto_pass_selection' => true,
                // Keterangan (8 RichEditors)
                'track_detail_info' => '<p>Detail jalur seleksi kustom.</p>',
                'finalization_info' => '<p>Petunjuk finalisasi kustom.</p>',
                'registration_proof_info' => '<p>Bukti pendaftaran kustom.</p>',
                'exam_card_location_info' => '<p>Peninjauan lokasi kustom.</p>',
                'exam_card_lateness_info' => '<p>Toleransi keterlambatan 10 menit.</p>',
                'exam_card_notes_info' => '<p>Bawa kartu identitas asli.</p>',
                'accepted_info' => '<p>Selamat diterima kustom!</p>',
                'rejected_info' => '<p>Belum lulus kustom.</p>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $track->refresh();
        $this->assertSame(21, $track->va_expiry_days);
        $this->assertSame(3, $track->max_unique_nik);
        $this->assertSame(5, $track->reregistration_reminder_days);
        $this->assertSame(85, $track->max_kipk_points);
        $this->assertSame('PMB26X', $track->applicant_code_prefix);
        $this->assertTrue($track->uses_report_card_scoring);
        $this->assertFalse($track->allows_referral);
        $this->assertSame(2027, $track->max_entry_year);
        $this->assertSame(2026, $track->max_graduation_year);
        $this->assertSame('2000-01-01', $track->min_birth_date?->toDateString());
        $this->assertSame('2010-12-31', $track->max_birth_date?->toDateString());
        $this->assertTrue($track->show_pesantren_data);
        $this->assertTrue($track->show_selection_score);
        $this->assertSame('09:00', $track->score_announcement_time);
        $this->assertSame('14:30', $track->acceptance_announcement_time);
        $this->assertTrue($track->can_change_program);
        $this->assertTrue($track->can_choose_same_program);
        $this->assertFalse($track->can_choose_same_faculty);
        $this->assertTrue($track->allows_voucher);
        $this->assertTrue($track->opens_scholarship);
        $this->assertTrue($track->generate_selection_invoice_on_finalization);
        $this->assertTrue($track->auto_pass_selection);
        $this->assertStringContainsString('Detail jalur seleksi kustom.', (string) $track->track_detail_info);
        $this->assertStringContainsString('Bukti pendaftaran kustom.', (string) $track->registration_proof_info);
        $this->assertStringContainsString('Selamat diterima kustom!', (string) $track->accepted_info);
        $this->assertStringContainsString('Belum lulus kustom.', (string) $track->rejected_info);

        // 2. Jenis Program (SEVIMA Period Summary Card + relational Jenis Program CRUD table)
        $ipcProgramType = RefProgramType::query()->where('code', 'IPC')->firstOrFail();

        $this->get('/spmb/registration-periods/'.$track->getKey().'/program-types')
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Periode')
            ->assertSee('Jalur Pendaftaran')
            ->assertSee('Tanggal Awal')
            ->assertSee('Gelombang')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Tanggal Akhir')
            ->assertSee('Jenis Program')
            ->assertSee('Jumlah Pilihan Prodi')
            ->assertSee('Jumlah Pilihan Wajib')
            ->assertSee('Keterangan')
            ->assertSee($track->name);

        Livewire::test(ManageRegistrationPeriodProgramTypes::class, ['record' => $track->getKey()])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasUrl('backToList', RegistrationPeriodResource::getUrl('index'))
            ->callTableAction(CreateAction::class, data: [
                'ref_program_type_id' => $ipcProgramType->getKey(),
                'max_program_choices' => 3,
                'mandatory_program_choices' => 2,
                'notes' => 'Pilihan lintas jurusan IPC',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('admission_track_program_types', [
            'admission_track_id' => $track->getKey(),
            'ref_program_type_id' => $ipcProgramType->getKey(),
            'max_program_choices' => 3,
            'mandatory_program_choices' => 2,
            'notes' => 'Pilihan lintas jurusan IPC',
        ]);

        // 3. Tarif Formulir
        $this->get('/spmb/registration-periods/'.$track->getKey().'/tariffs')->assertOk();
        Livewire::test(ManageRegistrationPeriodTariffs::class, ['record' => $track->getKey()])
            ->assertOk()
            ->callTableAction(CreateAction::class, data: [
                'ref_program_type_id' => $ipcProgramType->getKey(),
                'amount' => 450000,
                'end_date' => '2026-12-31',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('admission_track_tariffs', [
            'admission_track_id' => $track->getKey(),
            'ref_program_type_id' => $ipcProgramType->getKey(),
            'amount' => 450000.00,
        ]);

        // 4. Program Studi (scoped to this period)
        $this->get('/spmb/registration-periods/'.$track->getKey().'/study-programs')->assertOk();
        Livewire::test(ManageRegistrationPeriodStudyPrograms::class, ['record' => $track->getKey()])
            ->assertOk();

        // 5. Seleksi Pendaftaran
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $wkSelection = RefSelectionType::query()->where('code', 'WK')->firstOrFail();

        $this->get('/spmb/registration-periods/'.$track->getKey().'/selections')
            ->assertOk()
            ->assertSee('Seleksi Pendaftaran')
            ->assertSee('Komposisi Seleksi');

        Livewire::test(ManageRegistrationPeriodSelections::class, ['record' => $track->getKey()])
            ->assertOk()
            ->callTableAction(CreateAction::class, data: [
                'ref_study_program_id' => $ifProgram->getKey(),
                'ref_selection_type_id' => $wkSelection->getKey(),
                'sequence_order' => 3,
                'weight_percentage' => 25,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-15',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('admission_track_selections', [
            'admission_track_id' => $track->getKey(),
            'ref_study_program_id' => $ifProgram->getKey(),
            'ref_selection_type_id' => $wkSelection->getKey(),
            'sequence_order' => 3,
        ]);

        // 5b. Komposisi Seleksi
        $comp04 = RefSelectionComposition::query()->where('code', '04')->firstOrFail();

        $this->get('/spmb/registration-periods/'.$track->getKey().'/selection-composition')
            ->assertOk()
            ->assertSee('Komposisi Seleksi');

        Livewire::test(ManageRegistrationPeriodSelectionComposition::class, ['record' => $track->getKey()])
            ->assertOk()
            ->callTableAction(CreateAction::class, data: [
                'ref_selection_type_id' => $wkSelection->getKey(),
                'ref_program_type_id' => $ipcProgramType->getKey(),
                'ref_selection_composition_id' => $comp04->getKey(),
                'weight_percentage' => 100,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('admission_track_selection_compositions', [
            'admission_track_id' => $track->getKey(),
            'ref_selection_type_id' => $wkSelection->getKey(),
            'ref_program_type_id' => $ipcProgramType->getKey(),
            'ref_selection_composition_id' => $comp04->getKey(),
        ]);

        // 6. Syarat Pendaftaran
        $bmType = RefRequirementType::query()->where('code', 'BM')->firstOrFail();
        $kipRequirement = RefSelectionRequirement::query()->where('code', 'KIP')->firstOrFail();

        $this->get('/spmb/registration-periods/'.$track->getKey().'/requirements')->assertOk();
        Livewire::test(ManageRegistrationPeriodRequirements::class, ['record' => $track->getKey()])
            ->assertOk()
            ->callTableAction(CreateAction::class, data: [
                'ref_requirement_type_id' => $bmType->getKey(),
                'ref_selection_requirement_id' => $kipRequirement->getKey(),
                'is_mandatory' => true,
                'requires_upload' => true,
                'document_count' => 2,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('admission_track_requirements', [
            'admission_track_id' => $track->getKey(),
            'ref_requirement_type_id' => $bmType->getKey(),
            'ref_selection_requirement_id' => $kipRequirement->getKey(),
            'document_count' => 2,
        ]);

        // 7. Kuesioner
        $pesantrenQuestion = RefQuestionnaireQuestion::query()->where('code', '10')->firstOrFail();

        $this->get('/spmb/registration-periods/'.$track->getKey().'/questionnaires')->assertOk();
        Livewire::test(ManageRegistrationPeriodQuestionnaires::class, ['record' => $track->getKey()])
            ->assertOk()
            ->callTableAction(CreateAction::class, data: [
                'ref_questionnaire_question_id' => $pesantrenQuestion->getKey(),
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('admission_track_questionnaires', [
            'admission_track_id' => $track->getKey(),
            'ref_questionnaire_question_id' => $pesantrenQuestion->getKey(),
            'question' => $pesantrenQuestion->question,
        ]);
    }

    public function test_program_distributions_table_filters_modals_and_salin_data_action(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $sourceTrack = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $targetTrack = AdmissionTrack::query()->where('code', 'RPL_TRANSFER')->firstOrFail();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        // Ensure targetTrack starts clean so we can verify Salin Data cleanly.
        AdmissionTrackStudyProgram::query()->where('admission_track_id', $targetTrack->getKey())->delete();

        $sourceDistributions = AdmissionTrackStudyProgram::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->get();
        $this->assertGreaterThan(0, $sourceDistributions->count());

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // Page route responds 200 with SEVIMA table headers and header buttons.
        $this->get('/spmb/program-distributions')
            ->assertOk()
            ->assertSee('Sebaran Program Studi')
            ->assertSee('Tambah')
            ->assertSee('Salin Data')
            ->assertSee('Jenis Pilihan')
            ->assertSee('Kuota')
            ->assertSee('Grade')
            ->assertSee('Prefix NIM')
            ->assertSee('Jumlah Urutan NIM')
            ->assertSee('60,00');

        // Verify all AboveContent relational filters on Sebaran Program Studi.
        $ipsProgramType = RefProgramType::query()->where('code', 'IPS')->firstOrFail();
        $ipcProgramType = RefProgramType::query()->where('code', 'IPC')->firstOrFail();

        $table = Livewire::test(ManageProgramDistributions::class)
            ->assertOk()
            ->filterTable('academic_period_id', $period->getKey())
            ->assertCanSeeTableRecords($sourceDistributions)
            ->resetTableFilters()
            ->filterTable('ref_admission_wave_id', $sourceTrack->ref_admission_wave_id)
            ->assertCanSeeTableRecords($sourceDistributions)
            ->resetTableFilters()
            ->filterTable('ref_admission_track_id', $sourceTrack->ref_admission_track_id)
            ->assertCanSeeTableRecords($sourceDistributions)
            ->resetTableFilters()
            ->filterTable('ref_learning_system_id', $sourceTrack->ref_learning_system_id)
            ->assertCanSeeTableRecords($sourceDistributions)
            ->resetTableFilters();

        // Test Salin Data action: copy from REGULAR_WAVE_1 into RPL_TRANSFER.
        $table->callAction('copyData', data: [
            'source_track_id' => $sourceTrack->getKey(),
            'target_track_id' => $targetTrack->getKey(),
            'overwrite_existing' => false,
        ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $copiedDistributions = AdmissionTrackStudyProgram::query()
            ->where('admission_track_id', $targetTrack->getKey())
            ->get();
        $this->assertSame($sourceDistributions->count(), $copiedDistributions->count());

        $sourceIf = $sourceDistributions->firstWhere('ref_study_program_id', $ifProgram->getKey());
        $copiedIf = $copiedDistributions->firstWhere('ref_study_program_id', $ifProgram->getKey());
        $this->assertNotNull($sourceIf);
        $this->assertNotNull($copiedIf);
        $this->assertSame($sourceIf->quota, $copiedIf->quota);
        $this->assertSame((string) $sourceIf->passing_grade, (string) $copiedIf->passing_grade);
        $this->assertSame($sourceIf->nim_prefix, $copiedIf->nim_prefix);
        $this->assertSame($sourceIf->nim_sequence_digits, $copiedIf->nim_sequence_digits);

        // Update source IF quota and re-run Salin Data with overwrite_existing = true.
        $sourceIf->update(['quota' => 125, 'passing_grade' => 72.50, 'nim_prefix' => '2026NEWIF']);

        $table->callAction('copyData', data: [
            'source_track_id' => $sourceTrack->getKey(),
            'target_track_id' => $targetTrack->getKey(),
            'overwrite_existing' => true,
        ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $copiedIf->refresh();
        $this->assertSame(125, $copiedIf->quota);
        $this->assertSame('72.50', (string) $copiedIf->passing_grade);
        $this->assertSame('2026NEWIF', $copiedIf->nim_prefix);

        // Test Edit and Delete modal actions on a copied record, then re-create via Tambah modal.
        $table->callTableAction(EditAction::class, $copiedIf, data: [
            'admission_track_id' => $targetTrack->getKey(),
            'ref_study_program_id' => $ifProgram->getKey(),
            'ref_program_type_id' => $ipsProgramType->getKey(),
            'quota' => 95,
            'passing_grade' => 68.00,
            'nim_prefix' => '2026EDITIF',
            'nim_sequence_digits' => 5,
        ])->assertHasNoTableActionErrors();

        $copiedIf->refresh();
        $this->assertSame($ipsProgramType->getKey(), $copiedIf->ref_program_type_id);
        $this->assertSame('IPS', $copiedIf->choice_type);
        $this->assertSame(95, $copiedIf->quota);
        $this->assertSame('2026EDITIF', $copiedIf->nim_prefix);

        $table->callTableAction(DeleteAction::class, $copiedIf)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_study_programs', [
            'id' => $copiedIf->getKey(),
        ]);

        $table->callAction(CreateAction::class, data: [
            'admission_track_id' => $targetTrack->getKey(),
            'ref_study_program_id' => $ifProgram->getKey(),
            'ref_program_type_id' => $ipcProgramType->getKey(),
            'quota' => 45,
            'passing_grade' => 62.50,
            'nim_prefix' => '2026RPLIF',
            'nim_sequence_digits' => 4,
        ])->assertHasNoActionErrors();

        $this->assertDatabaseHas('admission_track_study_programs', [
            'admission_track_id' => $targetTrack->getKey(),
            'ref_study_program_id' => $ifProgram->getKey(),
            'ref_program_type_id' => $ipcProgramType->getKey(),
            'choice_type' => 'IPC',
            'quota' => 45,
            'nim_prefix' => '2026RPLIF',
        ]);
    }

    public function test_uat_demo_seeder_populates_period_settings_idempotently(): void
    {
        $this->seed(UatDemoSeeder::class);

        $this->assertGreaterThan(0, RefQuestionnaireQuestion::query()->count());
        $this->assertGreaterThan(0, RefQuestionnaireAnswer::query()->count());
        $this->assertGreaterThan(0, AdmissionTrackProgramType::query()->count());
        $this->assertGreaterThan(0, AdmissionTrackStudyProgram::query()->count());
        $this->assertGreaterThan(0, AdmissionTrackTariff::query()->count());
        $this->assertGreaterThan(0, AdmissionTrackSelection::query()->count());
        $this->assertGreaterThan(0, AdmissionTrackSelectionComposition::query()->count());
        $this->assertGreaterThan(0, AdmissionTrackRequirement::query()->count());
        $this->assertGreaterThan(0, AdmissionTrackQuestionnaire::query()->count());

        $scholarshipTrack = AdmissionTrack::query()->where('code', 'SCHOLARSHIP')->firstOrFail();
        $ipaProgramType = RefProgramType::query()->where('code', 'IPA')->firstOrFail();
        $ipcProgramType = RefProgramType::query()->where('code', 'IPC')->firstOrFail();
        $pesantrenQuestion = RefQuestionnaireQuestion::query()->where('code', '10')->firstOrFail();

        $this->assertDatabaseHas('admission_track_program_types', [
            'admission_track_id' => $scholarshipTrack->getKey(),
            'ref_program_type_id' => $ipcProgramType->getKey(),
            'max_program_choices' => 3,
            'mandatory_program_choices' => 2,
        ]);
        $this->assertDatabaseHas('admission_track_study_programs', [
            'admission_track_id' => $scholarshipTrack->getKey(),
            'quota' => 30,
        ]);
        $this->assertDatabaseHas('admission_track_tariffs', [
            'admission_track_id' => $scholarshipTrack->getKey(),
            'ref_program_type_id' => $ipaProgramType->getKey(),
            'amount' => 150000.00,
        ]);
        $this->assertDatabaseHas('admission_track_questionnaires', [
            'admission_track_id' => $scholarshipTrack->getKey(),
            'ref_questionnaire_question_id' => $pesantrenQuestion->getKey(),
            'sort_order' => 4,
        ]);
    }

    public function test_dynamic_registration_rules_applicant_code_prefix_va_expiry_and_is_paid(): void
    {
        Mail::fake();

        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();

        $track->update([
            'is_paid' => true,
            'is_fee_waived' => false,
            'va_expiry_days' => 9,
            'max_unique_nik' => 1,
            'applicant_code_prefix' => 'DYN26',
            'applicant_code_digits' => 4,
            'max_graduation_year' => 2025,
            'min_birth_date' => '2003-01-01',
            'max_birth_date' => '2009-12-31',
            'can_choose_same_program' => false,
            'can_choose_same_faculty' => false,
            'registration_proof_info' => '<p>CUSTOM-PROOF-NOTICE-991</p>',
        ]);

        // 1. Out-of-bounds birth date, graduation year > max_graduation_year, and same program choice are rejected.
        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'program' => $ifProgram->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Candidate Invalid Rules')
            ->set('gender', Gender::Male->value)
            ->set('phone', '081211112233')
            ->set('email', 'invalid.rules@example.test')
            ->set('dateOfBirth', '1999-05-01')
            ->set('birthPlace', 'Jakarta')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3171010105990001')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 1 Jakarta')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2026')
            ->set('firstStudyProgramId', (string) $ifProgram->getKey())
            ->set('secondStudyProgramId', (string) $ifProgram->getKey())
            ->call('submit')
            ->assertHasErrors(['dateOfBirth', 'graduationYear', 'secondStudyProgramId']);

        // 2. Same faculty choice is rejected when can_choose_same_faculty = false (IF and SI share the same faculty).
        if ($ifProgram->faculty_id === $siProgram->faculty_id) {
            Livewire::withQueryParams([
                'track' => $track->getKey(),
                'program' => $ifProgram->getKey(),
                'wave' => $wave->getKey(),
            ])
                ->test(RegistrationWizard::class)
                ->set('fullName', 'Same Faculty Candidate')
                ->set('gender', Gender::Female->value)
                ->set('phone', '081211112244')
                ->set('email', 'same.faculty@example.test')
                ->set('dateOfBirth', '2007-05-01')
                ->set('birthPlace', 'Jakarta')
                ->set('nationality', 'Indonesia')
                ->set('nationalIdNumber', '3171010105070002')
                ->set('schoolProvinceId', (string) $province->getKey())
                ->set('schoolRegencyId', (string) $regency->getKey())
                ->set('schoolType', 'SMA')
                ->set('schoolNpsnName', 'SMAN 1 Jakarta')
                ->set('schoolMajor', 'IPA')
                ->set('graduationYear', '2025')
                ->set('firstStudyProgramId', (string) $ifProgram->getKey())
                ->set('secondStudyProgramId', (string) $siProgram->getKey())
                ->call('submit')
                ->assertHasErrors(['secondStudyProgramId']);
        }

        // 3. Valid submission generates DYN260001, sets due_date to now + 9 days, and embeds registration_proof_info in invoice & email.
        $track->update(['can_choose_same_program' => true, 'can_choose_same_faculty' => true]);

        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'program' => $ifProgram->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Dynamic Prefix Applicant')
            ->set('gender', Gender::Male->value)
            ->set('phone', '081211112255')
            ->set('email', 'dynamic.prefix@example.test')
            ->set('dateOfBirth', '2007-06-15')
            ->set('birthPlace', 'Bandung')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3273011506070055')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 3 Bandung')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2025')
            ->set('firstStudyProgramId', (string) $ifProgram->getKey())
            ->set('secondStudyProgramId', (string) $ifProgram->getKey())
            ->call('submit')
            ->assertHasNoErrors();

        $applicant = Applicant::query()->where('email', 'dynamic.prefix@example.test')->firstOrFail();
        $this->assertSame('DYN260001', $applicant->registration_number);

        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->firstOrFail();
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame(now()->addDays(9)->toDateString(), $invoice->due_date?->toDateString());

        Mail::assertSent(ApplicantCredentialsMail::class, static function (ApplicantCredentialsMail $mail): bool {
            return $mail->hasTo('dynamic.prefix@example.test')
                && str_contains($mail->render(), 'CUSTOM-PROOF-NOTICE-991');
        });

        $this->get(route('pmb.invoice', ['registrationNumber' => 'DYN260001']))
            ->assertOk()
            ->assertSee('CUSTOM-PROOF-NOTICE-991');

        // 4. Second registration with the exact same NIK is blocked by max_unique_nik = 1.
        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'program' => $ifProgram->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Duplicate Nik Applicant')
            ->set('gender', Gender::Male->value)
            ->set('phone', '081211112266')
            ->set('email', 'duplicate.nik@example.test')
            ->set('dateOfBirth', '2007-06-15')
            ->set('birthPlace', 'Bandung')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3273011506070055')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 3 Bandung')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2025')
            ->set('firstStudyProgramId', (string) $ifProgram->getKey())
            ->call('submit')
            ->assertHasErrors(['nationalIdNumber']);

        // 5. Setting is_paid = false creates a Waived Rp 0 invoice and next sequential code DYN260002.
        $track->update(['is_paid' => false, 'max_unique_nik' => 2]);

        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'program' => $ifProgram->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Free Track Applicant')
            ->set('gender', Gender::Female->value)
            ->set('phone', '081211112277')
            ->set('email', 'free.track@example.test')
            ->set('dateOfBirth', '2007-07-10')
            ->set('birthPlace', 'Jakarta')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3273011506070055')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 2 Jakarta')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2025')
            ->set('firstStudyProgramId', (string) $ifProgram->getKey())
            ->call('submit')
            ->assertHasNoErrors();

        $freeApplicant = Applicant::query()->where('email', 'free.track@example.test')->firstOrFail();
        $this->assertSame('DYN260002', $freeApplicant->registration_number);

        $freeInvoice = Invoice::query()
            ->where('applicant_id', $freeApplicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->firstOrFail();
        $this->assertSame(InvoiceStatus::Waived, $freeInvoice->status);
        $this->assertSame('0.00', (string) $freeInvoice->total_payable);
    }

    public function test_dynamic_rich_text_rendering_and_spmbfront_period_gating(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        $track->update([
            'track_detail_info' => '<p>DYNAMIC-TRACK-DETAIL-777</p>',
            'finalization_info' => '<p>DYNAMIC-FINALIZATION-GUIDE-777</p>',
            'exam_card_location_info' => '<p>EXAM-LOCATION-HALL-A</p>',
            'exam_card_lateness_info' => '<p>EXAM-LATENESS-10-MIN</p>',
            'exam_card_notes_info' => '<p>EXAM-NOTES-BRING-KTP</p>',
            'accepted_info' => '<p>CONGRATS-ACCEPTED-TEMPLATE-777</p>',
            'rejected_info' => '<p>SORRY-REJECTED-TEMPLATE-777</p>',
            'can_edit_biodata' => false,
            'can_change_program' => false,
            'finalization_end_date' => now()->subDay()->toDateString(),
            'acceptance_announcement_date' => now()->addDays(2)->toDateString(),
            'acceptance_announcement_time' => '15:00',
            'reregistration_start_date' => now()->addDays(5)->toDateString(),
            'reregistration_end_date' => now()->addDays(15)->toDateString(),
        ]);

        // 1. Track detail page renders track_detail_info dynamically.
        $this->get(route('pmb.tracks.show', ['track' => $track->getKey()]))
            ->assertOk()
            ->assertSee('DYNAMIC-TRACK-DETAIL-777');

        // 2. Draft applicant on /spmbfront sees locked biodata, finalization_info, and finalization deadline block.
        $draftUser = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $draftUser->assignRole(UserRole::Applicant->value);

        Applicant::query()->create([
            'user_id' => $draftUser->getKey(),
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'GATE-DRAFT-001',
            'full_name' => 'Draft Gated Applicant',
            'email' => $draftUser->email,
            'first_choice_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Draft,
            'is_reregistered' => false,
        ]);

        $this->actingAs($draftUser);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmbfront'));

        Livewire::test(ApplicantJourneyPage::class)
            ->call('selectStep', 2)
            ->assertSee('DYNAMIC-FINALIZATION-GUIDE-777')
            ->assertSee('Perubahan pilihan program studi dikunci')
            ->call('finalizeApplication')
            ->assertNotified();

        // 3. Passed applicant before acceptance_announcement_date sees awaiting_announcement instead of accepted_info.
        $passedUser = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $passedUser->assignRole(UserRole::Applicant->value);

        $passedApplicant = Applicant::query()->create([
            'user_id' => $passedUser->getKey(),
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'GATE-PASS-001',
            'full_name' => 'Passed Gated Applicant',
            'email' => $passedUser->email,
            'first_choice_program_id' => $ifProgram->getKey(),
            'accepted_program_id' => $ifProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'is_reregistered' => false,
        ]);

        $this->actingAs($passedUser);
        Livewire::test(ApplicantJourneyPage::class)
            ->call('selectStep', 4)
            ->assertSee('Menunggu Jadwal Pengumuman Kelulusan')
            ->assertDontSee('CONGRATS-ACCEPTED-TEMPLATE-777')
            ->assertSee('EXAM-LOCATION-HALL-A')
            ->assertSee('EXAM-LATENESS-10-MIN')
            ->assertSee('EXAM-NOTES-BRING-KTP');

        // 4. Once acceptance_announcement_date has passed, accepted_info renders AND reregistration window notice shows.
        $track->update([
            'acceptance_announcement_date' => now()->subDay()->toDateString(),
            'acceptance_announcement_time' => '08:00',
        ]);

        Livewire::test(ApplicantJourneyPage::class)
            ->call('selectStep', 4)
            ->assertSee('CONGRATS-ACCEPTED-TEMPLATE-777')
            ->assertSee('Periode daftar ulang hanya dibuka pada');

        // 5. Failed applicant sees dynamic rejected_info.
        $passedApplicant->update(['status' => ApplicantStatus::Failed]);

        Livewire::test(ApplicantJourneyPage::class)
            ->call('selectStep', 4)
            ->assertSee('SORRY-REJECTED-TEMPLATE-777');
    }

    public function test_registration_period_program_types_crud_validation_and_dynamic_register_choices(): void
    {
        Mail::fake();

        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $ipa = RefProgramType::query()->where('code', 'IPA')->firstOrFail();
        $ips = RefProgramType::query()->where('code', 'IPS')->firstOrFail();
        $ipc = RefProgramType::query()->where('code', 'IPC')->firstOrFail();
        $rpl = RefProgramType::query()->where('code', 'RPL')->firstOrFail();

        // Baseline DatabaseSeeder seeds IPA and IPS (max=2, mandatory=1) on open tracks.
        $this->assertDatabaseHas('admission_track_program_types', [
            'admission_track_id' => $track->getKey(),
            'ref_program_type_id' => $ipa->getKey(),
            'max_program_choices' => 2,
            'mandatory_program_choices' => 1,
        ]);
        $this->assertDatabaseHas('admission_track_program_types', [
            'admission_track_id' => $track->getKey(),
            'ref_program_type_id' => $ips->getKey(),
            'max_program_choices' => 2,
            'mandatory_program_choices' => 1,
        ]);

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // Verify Period Summary Card renders wave, academic period, track, learning system, and dates.
        $this->get('/spmb/registration-periods/'.$track->getKey().'/program-types')
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee($wave->academicPeriod->name)
            ->assertSee($wave->name)
            ->assertSee($track->name)
            ->assertSee((string) $track->learning_system)
            ->assertSee('IPA')
            ->assertSee('IPS');

        // Validation rejects mandatory_program_choices > max_program_choices.
        Livewire::test(ManageRegistrationPeriodProgramTypes::class, ['record' => $track->getKey()])
            ->callTableAction(CreateAction::class, data: [
                'ref_program_type_id' => $ipc->getKey(),
                'max_program_choices' => 2,
                'mandatory_program_choices' => 3,
                'notes' => 'Invalid choice rule',
            ])
            ->assertHasTableActionErrors(['mandatory_program_choices']);

        $page = Livewire::test(ManageRegistrationPeriodProgramTypes::class, ['record' => $track->getKey()])
            ->assertOk()
            ->assertCanSeeTableRecords($track->programTypes()->get());

        // Valid CreateAction creates IPC row cleanly.
        $page->callTableAction(CreateAction::class, data: [
            'ref_program_type_id' => $ipc->getKey(),
            'max_program_choices' => 3,
            'mandatory_program_choices' => 2,
            'notes' => 'Kelompok IPC lintas jurusan',
        ])->assertHasNoTableActionErrors();

        $ipcRule = AdmissionTrackProgramType::query()
            ->where('admission_track_id', $track->getKey())
            ->where('ref_program_type_id', $ipc->getKey())
            ->firstOrFail();

        $this->assertSame(3, $ipcRule->max_program_choices);
        $this->assertSame(2, $ipcRule->mandatory_program_choices);

        // EditAction updates max/mandatory choices and notes.
        $page->callTableAction(EditAction::class, $ipcRule, data: [
            'ref_program_type_id' => $ipc->getKey(),
            'max_program_choices' => 4,
            'mandatory_program_choices' => 2,
            'notes' => 'Kelompok IPC diperbarui',
        ])->assertHasNoTableActionErrors();

        $ipcRule->refresh();
        $this->assertSame(4, $ipcRule->max_program_choices);
        $this->assertSame(2, $ipcRule->mandatory_program_choices);
        $this->assertSame('Kelompok IPC diperbarui', $ipcRule->notes);

        // DeleteAction removes the row cleanly.
        $page->callTableAction(DeleteAction::class, $ipcRule)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_program_types', [
            'id' => $ipcRule->getKey(),
        ]);

        // Dynamic /pmb/register wiring: configure IPA = (max 3, mandatory 2) and RPL = (max 1, mandatory 1).
        $ipaRule = AdmissionTrackProgramType::query()
            ->where('admission_track_id', $track->getKey())
            ->where('ref_program_type_id', $ipa->getKey())
            ->firstOrFail();
        $ipaRule->update([
            'max_program_choices' => 3,
            'mandatory_program_choices' => 2,
        ]);

        $rplRule = AdmissionTrackProgramType::query()->create([
            'admission_track_id' => $track->getKey(),
            'ref_program_type_id' => $rpl->getKey(),
            'max_program_choices' => 1,
            'mandatory_program_choices' => 1,
            'notes' => 'Single choice RPL rule',
        ]);

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();

        $track->update([
            'can_choose_same_program' => false,
            'can_choose_same_faculty' => true,
            'max_graduation_year' => (int) now()->year + 1,
            'min_birth_date' => '1990-01-01',
            'max_birth_date' => '2012-12-31',
        ]);

        // With IPA rule (max=3, mandatory=2), Pilihan 3 renders and Pilihan 2 is mandatory.
        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->assertSee('Pilihan 1')
            ->assertSee('Pilihan 2')
            ->assertSee('Pilihan 3')
            ->set('selectedProgramTypeId', (string) $ipaRule->getKey())
            ->set('fullName', 'Mandatory Two Choices Candidate')
            ->set('gender', Gender::Male->value)
            ->set('phone', '081233339991')
            ->set('email', 'mandatory.two@example.test')
            ->set('dateOfBirth', '2007-05-10')
            ->set('birthPlace', 'Jakarta')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3171011005070091')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 1 Jakarta')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', (string) now()->year)
            ->set('firstStudyProgramId', (string) $ifProgram->getKey())
            ->set('secondStudyProgramId', '')
            ->call('submit')
            ->assertHasErrors(['secondStudyProgramId']);

        // Providing both mandatory choices (1st & 2nd) passes validation even with optional 3rd choice empty.
        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('selectedProgramTypeId', (string) $ipaRule->getKey())
            ->set('fullName', 'Valid Two Of Three Candidate')
            ->set('gender', Gender::Female->value)
            ->set('phone', '081233339992')
            ->set('email', 'valid.two.three@example.test')
            ->set('dateOfBirth', '2007-06-12')
            ->set('birthPlace', 'Bandung')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3273011206070092')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 3 Bandung')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', (string) now()->year)
            ->set('firstStudyProgramId', (string) $ifProgram->getKey())
            ->set('secondStudyProgramId', (string) $siProgram->getKey())
            ->call('submit')
            ->assertHasNoErrors();

        // Switching to RPL rule (max=1, mandatory=1) hides Pilihan 2 and accepts single choice cleanly.
        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('selectedProgramTypeId', (string) $rplRule->getKey())
            ->assertSee('Pilihan 1')
            ->assertDontSee('Pilihan 2')
            ->set('fullName', 'Single Choice Candidate')
            ->set('gender', Gender::Male->value)
            ->set('phone', '081233339993')
            ->set('email', 'single.choice@example.test')
            ->set('dateOfBirth', '2004-08-20')
            ->set('birthPlace', 'Surabaya')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3578012008040093')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMK')
            ->set('schoolNpsnName', 'SMKN 1 Surabaya')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', (string) now()->year)
            ->set('firstStudyProgramId', (string) $ifProgram->getKey())
            ->call('submit')
            ->assertHasNoErrors();
    }
}
