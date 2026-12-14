<?php

namespace Tests\Feature\BridgeFeeder;

use App\Enums\BridgefeederEntityType;
use App\Enums\BridgefeederSourceCategory;
use App\Enums\BridgefeederSyncStatus;
use App\Enums\Gender;
use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Enums\StudentActivityStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\BridgeFeeder\Pages\BridgefeederDashboardPage;
use App\Filament\BridgeFeeder\Pages\FeederDataPage;
use App\Filament\BridgeFeeder\Pages\Reporting\BiodataReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\CourseClassReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\GraduationDropOutReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\StudentActivityReportingPage;
use App\Filament\BridgeFeeder\Pages\Settings\ConnectionSettingPage;
use App\Filament\BridgeFeeder\Pages\Settings\InitialDataSetupPage;
use App\Filament\BridgeFeeder\Resources\ProgramMappings\Pages\ManageProgramMappings;
use App\Filament\BridgeFeeder\Resources\SourceMappings\Pages\ManageSourceMappings;
use App\Filament\BridgeFeeder\Resources\SyncLogs\Pages\ListSyncLogs;
use App\Filament\BridgeFeeder\Resources\SyncLogs\SyncLogResource;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Graduation;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Models\BridgeFeeder\BridgefeederProgramMapping;
use App\Models\BridgeFeeder\BridgefeederRecord;
use App\Models\BridgeFeeder\BridgefeederSourceMapping;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Feeder\NeoFeederClient;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * End-to-end Feature & Livewire tests for the dedicated SIM BridgeFeeder (/bridgefeeder) panel:
 * access control, Gate integration, Dashboard 4-box stats, Pelaporan workflow (Unduh -> Kirim -> CSV),
 * Data Feeder mirror, and Pengaturan (Unduh Data Awal, Program Studi, Pemetaan Sumber, Koneksi Neo Feeder).
 */
class BridgeFeederPanelTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $academicAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();

        $this->academicAdmin = User::factory()->create([
            'name' => 'BridgeFeeder Academic Admin',
            'username' => 'bf_academic',
            'email' => 'bf.academic@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->academicAdmin->assignRole(UserRole::AcademicAdmin->value);
    }

    public function test_bridgefeeder_panel_access_control_and_gate_integration(): void
    {
        // Unauthenticated users redirect to centralized Gate SSO login.
        $this->get('/bridgefeeder')->assertRedirect(url('/gate/login'));

        // Super Admin and Academic Admin can access /bridgefeeder and see Switch Module back to /gate.
        $this->actingAs($this->superAdmin)
            ->get('/bridgefeeder')
            ->assertOk()
            ->assertSee('SIM BridgeFeeder')
            ->assertSee(url('/gate'));

        $this->flushSession();
        $this->actingAs($this->academicAdmin)
            ->get('/bridgefeeder')
            ->assertOk()
            ->assertSee(url('/gate'));

        // Gate launcher exposes BridgeFeeder card to Academic Admin.
        $this->actingAs($this->academicAdmin)
            ->get('/gate')
            ->assertOk()
            ->assertSee(url('/bridgefeeder'));

        // Non-authorized roles are forbidden.
        foreach ([UserRole::FinanceAdmin, UserRole::AdmissionAdmin, UserRole::Lecturer, UserRole::Student, UserRole::Applicant] as $role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role->value);

            $this->flushSession();
            $this->actingAs($user)
                ->get('/bridgefeeder')
                ->assertForbidden();
        }

        // Verify panel uses top navigation and null icons on top-level items.
        $panel = Filament::getPanel('bridgefeeder');
        $this->assertTrue($panel->hasTopNavigation());
        $this->assertNull(BridgefeederDashboardPage::getNavigationIcon());
        $this->assertNull(BiodataReportingPage::getNavigationIcon());
        $this->assertNull(FeederDataPage::getNavigationIcon());
        $this->assertNull(InitialDataSetupPage::getNavigationIcon());
        $this->assertNull(ConnectionSettingPage::getNavigationIcon());
        $this->assertNull(SyncLogResource::getNavigationIcon());
        $this->assertFalse(SyncLogResource::canCreate());
        $this->assertFalse(SyncLogResource::canDeleteAny());

        // Academic panel must not expose legacy Profeeder pages or resources.
        $academicPanel = Filament::getPanel('academic');
        foreach ($academicPanel->getPages() as $pageClass) {
            $this->assertStringNotContainsString('FeederBridgePage', $pageClass);
        }
        foreach ($academicPanel->getResources() as $resourceClass) {
            $this->assertStringNotContainsString('FeederSyncLogResource', $resourceClass);
        }
        $this->flushSession();
        $this->actingAs($this->superAdmin)
            ->get('/academic/feeder-bridge-page')
            ->assertNotFound();
    }

    public function test_dashboard_renders_four_box_stats_and_all_seventeen_reporting_pages_load(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('bridgefeeder'));

        Livewire::test(BridgefeederDashboardPage::class)
            ->assertOk()
            ->assertSee(__('bridgefeeder.summary_cards.feeder_data'))
            ->assertSee(__('bridgefeeder.summary_cards.ready_to_send'))
            ->assertSee(__('bridgefeeder.summary_cards.invalid'))
            ->assertSee(__('bridgefeeder.summary_cards.siakad_data'));

        foreach (BridgefeederEntityType::reportingCases() as $entity) {
            $this->actingAs($this->superAdmin)
                ->get('/bridgefeeder/'.$entity->reportingSlug())
                ->assertOk()
                ->assertSee($entity->getLabel());
        }
    }

    public function test_pelaporan_biodata_kelas_akm_and_lulusan_download_push_and_csv_workflow(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->getKey())->firstOrFail();
        $religion = Religion::query()->where('feeder_code', '1')->firstOrFail();
        $regType = RegistrationType::query()->where('feeder_code', '1')->firstOrFail();
        $lecturer = Lecturer::query()->withoutUnitScope()->firstOrFail();
        $course = Course::query()->withoutUnitScope()->where('study_program_id', $program->getKey())->firstOrFail();

        $studentUser = User::factory()->create(['username' => '2026990001', 'email' => 'bf.student@siakad.test']);
        $studentUser->assignRole(UserRole::Student->value);

        $student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->getKey(),
            'study_program_id' => $program->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $period->getKey(),
            'nim' => '2026990001',
            'full_name' => 'Raka Pratama',
            'national_id_number' => '3273011205040001',
            'gender' => Gender::Male,
            'birth_place' => 'Bandung',
            'birth_date' => '2004-05-12',
            'religion_id' => $religion->getKey(),
            'mother_name' => 'Siti Aminah',
            'registration_type_id' => $regType->getKey(),
            'feeder_financing_code' => '1',
            'status' => StudentStatus::Active,
        ]);

        // Also seed an invalid student (bad NIK) to confirm Red card & validation rule.
        $badStudentUser = User::factory()->create(['username' => '2026990002', 'email' => 'bf.badstudent@siakad.test']);
        $badStudentUser->assignRole(UserRole::Student->value);

        Student::query()->withoutUnitScope()->create([
            'user_id' => $badStudentUser->getKey(),
            'study_program_id' => $program->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $period->getKey(),
            'nim' => '2026990002',
            'full_name' => 'Budi Invalid NIK',
            'national_id_number' => '12345',
            'gender' => Gender::Male,
            'birth_place' => 'Jakarta',
            'birth_date' => '2004-06-01',
            'religion_id' => $religion->getKey(),
            'mother_name' => 'Dewi Sartika',
            'registration_type_id' => $regType->getKey(),
            'feeder_financing_code' => '1',
            'status' => StudentStatus::Active,
        ]);

        $courseClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->getKey(),
            'study_program_id' => $program->getKey(),
            'course_id' => $course->getKey(),
            'name' => 'BF-A',
            'capacity' => 40,
            'is_active' => true,
        ]);
        ClassLecturer::query()->create([
            'course_class_id' => $courseClass->getKey(),
            'lecturer_id' => $lecturer->getKey(),
            'is_primary' => true,
            'credit_allocation' => 3.00,
            'planned_meetings' => 16,
            'actual_meetings' => 16,
        ]);

        StudentActivity::query()->create([
            'student_id' => $student->getKey(),
            'academic_period_id' => $period->getKey(),
            'status' => StudentActivityStatus::Active,
            'semester_credits' => 20,
            'total_credits' => 144,
            'semester_gpa' => 3.75,
            'cumulative_gpa' => 3.70,
            'tuition_fee' => 4000000,
            'feeder_financing_code' => '1',
        ]);

        Graduation::query()->create([
            'student_id' => $student->getKey(),
            'academic_period_id' => $period->getKey(),
            'exit_type' => GraduationExitType::Graduated,
            'status' => GraduationStatus::Approved,
            'decree_number' => 'SK-YUD-2026/001',
            'decree_date' => '2026-10-15',
            'graduation_date' => '2026-10-20',
            'national_diploma_number' => '552012026000001',
            'library_cleared' => true,
            'finance_cleared' => true,
            'final_gpa' => 3.70,
            'total_credits' => 144,
        ]);

        // Seed a feeder_only discrepancy row on Biodata to verify Hapus Selisih Data.
        BridgefeederRecord::query()->create([
            'entity_type' => BridgefeederEntityType::Biodata->value,
            'ref_academic_period_id' => $period->getKey(),
            'ref_study_program_id' => $program->getKey(),
            'siakad_source_id' => 'feeder_only:999',
            'feeder_id' => 'uuid-feeder-only-999',
            'record_code' => 'FEEDER-999',
            'record_title' => 'Ghost Record Only in Feeder',
            'sync_status' => BridgefeederSyncStatus::FeederOnly->value,
        ]);

        $this->actingAs($this->academicAdmin);
        Filament::setCurrentPanel(Filament::getPanel('bridgefeeder'));

        // 1. Biodata: Unduh -> Validasi -> Kirim -> Hapus Selisih -> Unduh CSV
        $biodataTest = Livewire::test(BiodataReportingPage::class)
            ->callAction('download')
            ->assertNotified();

        $this->assertDatabaseHas('bridgefeeder_records', [
            'entity_type' => 'biodata',
            'record_code' => '2026990001',
            'sync_status' => BridgefeederSyncStatus::Ready->value,
        ]);
        $this->assertDatabaseHas('bridgefeeder_records', [
            'entity_type' => 'biodata',
            'record_code' => '2026990002',
            'sync_status' => BridgefeederSyncStatus::Invalid->value,
        ]);

        $biodataTest
            ->callAction('validate')
            ->assertNotified()
            ->callAction('push')
            ->assertNotified()
            ->callAction('deleteDiscrepancies')
            ->assertNotified()
            ->callAction('exportCsv')
            ->assertFileDownloaded();

        $syncedStudentRecord = BridgefeederRecord::query()
            ->where('entity_type', 'biodata')
            ->where('record_code', '2026990001')
            ->firstOrFail();

        $this->assertSame(BridgefeederSyncStatus::Synced, $syncedStudentRecord->sync_status);
        $this->assertNotNull($syncedStudentRecord->feeder_id);
        $this->assertNotNull($syncedStudentRecord->last_synced_at);
        $this->assertDatabaseMissing('bridgefeeder_records', ['siakad_source_id' => 'feeder_only:999']);

        // 2. Kelas Kuliah: Unduh -> Kirim -> CSV
        Livewire::test(CourseClassReportingPage::class)
            ->callAction('download')
            ->assertNotified()
            ->callAction('push')
            ->assertNotified()
            ->callAction('exportCsv')
            ->assertFileDownloaded();

        $this->assertDatabaseHas('bridgefeeder_records', [
            'entity_type' => 'kelas',
            'siakad_source_id' => 'class:'.$courseClass->getKey(),
            'sync_status' => BridgefeederSyncStatus::Synced->value,
        ]);

        // 3. AKM: Unduh -> Kirim -> CSV
        Livewire::test(StudentActivityReportingPage::class)
            ->callAction('download')
            ->assertNotified()
            ->callAction('push')
            ->assertNotified()
            ->callAction('exportCsv')
            ->assertFileDownloaded();

        $this->assertDatabaseHas('bridgefeeder_records', [
            'entity_type' => 'akm',
            'record_code' => '2026990001-'.$period->code,
            'sync_status' => BridgefeederSyncStatus::Synced->value,
        ]);

        // 4. Lulusan / DO: Unduh -> Kirim -> CSV
        Livewire::test(GraduationDropOutReportingPage::class)
            ->callAction('download')
            ->assertNotified()
            ->callAction('push')
            ->assertNotified()
            ->callAction('exportCsv')
            ->assertFileDownloaded();

        $this->assertDatabaseHas('bridgefeeder_records', [
            'entity_type' => 'lulusan_do',
            'record_code' => '2026990001',
            'sync_status' => BridgefeederSyncStatus::Synced->value,
        ]);

        // Verify Unduh, PreFlight, and Kirim operations were recorded in Log Sinkronisasi inside /bridgefeeder.
        $this->assertDatabaseHas('feeder_sync_logs', ['action' => 'BridgeFeeder:Unduh:biodata']);
        $this->assertDatabaseHas('feeder_sync_logs', ['action' => 'BridgeFeeder:PreFlight:biodata']);
        $this->assertDatabaseHas('feeder_sync_logs', ['action' => 'BridgeFeeder:Kirim:biodata']);

        $biodataPushLog = FeederSyncLog::query()
            ->where('action', 'BridgeFeeder:Kirim:biodata')
            ->latest('id')
            ->firstOrFail();

        Livewire::test(ListSyncLogs::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$biodataPushLog]);
    }

    public function test_feeder_data_mirror_page_supports_entity_switching_refresh_and_delete(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        $mirrorRecord = BridgefeederRecord::query()->create([
            'entity_type' => BridgefeederEntityType::Lecturer->value,
            'ref_study_program_id' => $program->getKey(),
            'siakad_source_id' => 'mirror:lecturer:1',
            'feeder_id' => 'uuid-mirror-lecturer-1',
            'record_code' => '0101018501',
            'record_title' => 'Dr. Budi Santoso, M.Kom.',
            'sync_status' => BridgefeederSyncStatus::Synced->value,
            'last_synced_at' => now()->subDay(),
        ]);

        $this->actingAs($this->superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('bridgefeeder'));

        Livewire::test(FeederDataPage::class)
            ->set('selectedEntity', BridgefeederEntityType::Lecturer->value)
            ->assertCanSeeTableRecords([$mirrorRecord])
            ->callAction('refreshFeederData')
            ->assertNotified()
            ->callTableAction('deleteRecord', $mirrorRecord)
            ->assertNotified();

        $this->assertDatabaseMissing('bridgefeeder_records', ['id' => $mirrorRecord->getKey()]);
    }

    public function test_settings_pages_and_resources_work_end_to_end(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('bridgefeeder'));

        // 1. Pengaturan > Unduh Data Awal
        Livewire::test(InitialDataSetupPage::class)
            ->assertOk()
            ->callAction('testPerformance')
            ->assertNotified()
            ->callAction('downloadInitialData')
            ->assertNotified()
            ->callAction('recalculateData')
            ->assertNotified()
            ->callAction('validateAcademicData')
            ->assertNotified()
            ->callAction('resetBridgefeederData')
            ->assertNotified();

        $connection = BridgefeederConnection::resolveActive();
        $this->assertNotNull($connection->last_tested_at);
        $this->assertGreaterThan(0, (int) $connection->last_latency_ms);
        $this->assertSame(0, BridgefeederRecord::query()->count());

        // 2. Pengaturan > Program Studi
        BridgefeederProgramMapping::query()->update(['is_connected' => false, 'feeder_prodi_id' => null]);

        Livewire::test(ManageProgramMappings::class)
            ->assertOk()
            ->callAction('downloadProdi')
            ->assertNotified()
            ->callAction('connectProdi')
            ->assertNotified();

        $this->assertFalse(
            BridgefeederProgramMapping::query()->where('is_connected', false)->exists(),
        );

        // 3. Pengaturan > Pemetaan Sumber
        $religionRow = BridgefeederSourceMapping::query()
            ->where('category', BridgefeederSourceCategory::Religion->value)
            ->firstOrFail();

        Livewire::test(ManageSourceMappings::class)
            ->assertOk()
            ->filterTable('category', BridgefeederSourceCategory::Religion->value)
            ->assertCanSeeTableRecords([$religionRow])
            ->callAction('downloadFromFeeder')
            ->assertNotified()
            ->callTableAction('edit', $religionRow, data: [
                'category' => BridgefeederSourceCategory::Religion->value,
                'siakad_code' => $religionRow->siakad_code,
                'siakad_label' => $religionRow->siakad_label,
                'feeder_code' => '1',
                'feeder_label' => 'Islam (Feeder)',
                'is_mapped' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Islam (Feeder)', $religionRow->fresh()->feeder_label);

        // 4. Pengaturan > Koneksi Neo Feeder (encrypted password + cascade toggle)
        Livewire::test(ConnectionSettingPage::class)
            ->assertOk()
            ->fillForm([
                'name' => 'Neo Feeder Kampus Utama',
                'endpoint_url' => 'http://10.0.0.15:3003/ws/live2.php',
                'username' => 'operator_pddikti',
                'password' => 'super-secret-feeder-pass',
                'mode' => 'live',
                'cascade_delete_class' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $updated = BridgefeederConnection::resolveActive()->fresh();
        $this->assertSame('Neo Feeder Kampus Utama', $updated->name);
        $this->assertSame('http://10.0.0.15:3003/ws/live2.php', $updated->endpoint_url);
        $this->assertSame('live', $updated->mode);
        $this->assertFalse($updated->cascade_delete_class);
        $this->assertNotSame('super-secret-feeder-pass', $updated->encrypted_password);
        $this->assertSame('super-secret-feeder-pass', $updated->getPlainPassword());

        // Verify BridgefeederConnection is the single source of truth for NeoFeederClient over stale IntegrationSettings.
        $staleSettings = app(IntegrationSettings::class);
        $staleSettings->feeder_base_url = 'http://stale-integration.test:3003/ws/sandbox2.php';
        $staleSettings->feeder_sandbox_mode = true;
        $staleSettings->save();

        $this->assertSame(
            'http://10.0.0.15:3003/ws/live2.php',
            app(NeoFeederClient::class)->resolveEndpointUrl(),
        );
    }
}
