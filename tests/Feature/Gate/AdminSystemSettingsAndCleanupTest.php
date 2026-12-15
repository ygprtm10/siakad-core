<?php

namespace Tests\Feature\Gate;

use App\Enums\WorkUnitLevel;
use App\Filament\Academic\Resources\AcademicPeriods\AcademicPeriodResource;
use App\Filament\Academic\Resources\Faculties\FacultyResource;
use App\Filament\Academic\Resources\StudyPrograms\StudyProgramResource;
use App\Filament\Admin\Resources\SystemSettingResource;
use App\Filament\Admin\Resources\SystemSettingResource\Pages\ManageSystemSettings;
use App\Filament\Finance\Pages\ManageFinanceSettings;
use App\Mail\SystemSettingTestMail;
use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Models\Gate\SystemSetting;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use App\Services\Gate\SystemSettingService;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SystemSettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSystemSettingsAndCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_pengaturan_group_contains_only_lean_application_settings_and_relocated_items_live_in_proper_panels(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        $adminMenus = app(RoleMenuAccessService::class)->discoverPanelMenus('admin');
        $pengaturanItems = collect($adminMenus)
            ->filter(static fn (array $row): bool => ! $row['is_group_header'] && $row['menu_group'] === 'Pengaturan')
            ->values();

        $this->assertCount(1, $pengaturanItems);
        $this->assertSame('Aplikasi', $pengaturanItems->first()['menu_label']);
        $this->assertSame(SystemSettingResource::class, $pengaturanItems->first()['entity_class']);

        // Confirm none of the legacy misplaced resources or pages remain in /admin.
        $adminEntityClasses = collect($adminMenus)->pluck('entity_class')->filter()->all();
        $this->assertContains(SystemSettingResource::class, $adminEntityClasses);
        $this->assertNotContains(FacultyResource::class, $adminEntityClasses);
        $this->assertNotContains(StudyProgramResource::class, $adminEntityClasses);
        $this->assertNotContains(AcademicPeriodResource::class, $adminEntityClasses);
        $this->assertNotContains(ManageFinanceSettings::class, $adminEntityClasses);

        // Confirm Finance settings page is registered on /finance under Pengaturan.
        $financePanel = Filament::getPanel('finance');
        $this->assertContains(ManageFinanceSettings::class, $financePanel->getPages());
        $this->assertSame('Pengaturan', ManageFinanceSettings::getNavigationGroup());

        $this->get('/finance/manage-finance-settings')
            ->assertOk()
            ->assertSee('Pengaturan Keuangan');

        // Confirm Faculty, StudyProgram, and AcademicPeriod resources are registered on /academic.
        $academicPanel = Filament::getPanel('academic');
        $this->assertContains(FacultyResource::class, $academicPanel->getResources());
        $this->assertContains(StudyProgramResource::class, $academicPanel->getResources());
        $this->assertContains(AcademicPeriodResource::class, $academicPanel->getResources());

        Filament::setCurrentPanel($academicPanel);
        $this->get(FacultyResource::getUrl('index', panel: 'academic'))->assertOk();
        $this->get(StudyProgramResource::getUrl('index', panel: 'academic'))->assertOk();
        $this->get(AcademicPeriodResource::getUrl('index', panel: 'academic'))->assertOk();

        // Confirm WorkUnitSyncService listeners on Faculty & StudyProgram remain intact.
        $newFaculty = Faculty::query()->create([
            'code' => 'FH99',
            'name' => 'Fakultas Hukum Baru',
            'short_name' => 'FH',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('ref_work_units', [
            'code' => 'FH99',
            'unit_level' => WorkUnitLevel::Faculty->value,
            'ref_faculty_id' => $newFaculty->id,
        ]);

        $newProgram = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $newFaculty->id,
            'code' => 'HK99',
            'name' => 'Ilmu Hukum',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('ref_work_units', [
            'code' => 'HK99',
            'unit_level' => WorkUnitLevel::StudyProgram->value,
            'ref_study_program_id' => $newProgram->id,
        ]);

        $this->assertGreaterThan(0, RefWorkUnit::query()->count());

        // Confirm shared reference tables/models remain intact after removing legacy /admin resources.
        $this->assertGreaterThan(0, Religion::query()->count());
        $this->assertGreaterThan(0, RegistrationType::query()->count());
        $this->assertGreaterThan(0, Region::query()->count());
    }

    public function test_ms_setting_renders_all_7_tabs_and_disables_create_and_delete(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertSame('Pengaturan', SystemSettingResource::getNavigationGroup());
        $this->assertNull(SystemSettingResource::getNavigationIcon());
        $this->assertSame(1, SystemSettingResource::getNavigationSort());
        $this->assertSame('Aplikasi', SystemSettingResource::getNavigationLabel());
        $this->assertFalse(SystemSettingResource::canCreate());

        $sampleSetting = SystemSetting::query()->firstOrFail();
        $this->assertFalse(SystemSettingResource::canDelete($sampleSetting));
        $this->assertFalse(SystemSettingResource::canDeleteAny());

        $this->get('/admin/ms-setting')
            ->assertOk()
            ->assertSee('Daftar Pengaturan SIM')
            ->assertSee('Perguruan Tinggi')
            ->assertSee('Penerimaan Mahasiswa Baru')
            ->assertSee('Halaman')
            ->assertSee('Email')
            ->assertSee('Aplikasi')
            ->assertSee('Plugin / Addon')
            ->assertSee('Label');

        $component = Livewire::test(ManageSystemSettings::class)->assertOk();
        $tabs = $component->instance()->getTabs();

        $this->assertSame(SystemSetting::GROUPS, array_keys($tabs));

        // Verify each group tab returns seeded records matching its group.
        foreach (SystemSetting::GROUPS as $group) {
            $firstInGroup = SystemSetting::query()->where('group', $group)->orderBy('sort_order')->firstOrFail();

            Livewire::test(ManageSystemSettings::class)
                ->set('activeTab', $group)
                ->assertCanSeeTableRecords([$firstInGroup]);
        }
    }

    public function test_ms_setting_modal_edits_rich_text_boolean_select_and_encrypted_secret_with_cache_invalidation(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $service = app(SystemSettingService::class);

        // 1. RichEditor (report_header in university tab)
        $reportHeader = SystemSetting::query()->where('key', 'report_header')->firstOrFail();
        $originalHeader = $service->get('report_header');
        $this->assertNotEmpty($originalHeader);

        $updatedHtml = '<h2><strong>Universitas Digital Nusantara</strong></h2><p>Jl. Merdeka Raya No. 88, Bandung</p>';

        Livewire::test(ManageSystemSettings::class)
            ->set('activeTab', SystemSetting::GROUP_UNIVERSITY)
            ->callTableAction('edit', $reportHeader, data: [
                'value' => $updatedHtml,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame($updatedHtml, $service->get('report_header'));
        $this->assertSame('Universitas Digital Nusantara Jl. Merdeka Raya No. 88, Bandung', $reportHeader->fresh()->formatValueForDisplay());

        // 2. Boolean Select (set_required_npsn in spmb tab)
        $requiredNpsn = SystemSetting::query()->where('key', 'set_required_npsn')->firstOrFail();
        $this->assertSame('1', $service->get('set_required_npsn'));
        $this->assertSame('Ya', $requiredNpsn->formatValueForDisplay());

        Livewire::test(ManageSystemSettings::class)
            ->set('activeTab', SystemSetting::GROUP_SPMB)
            ->callTableAction('edit', $requiredNpsn, data: [
                'value' => '0',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('0', $service->get('set_required_npsn'));
        $this->assertSame('Tidak', $requiredNpsn->fresh()->formatValueForDisplay());

        // 3. Select option (email_secure in email tab)
        $emailSecure = SystemSetting::query()->where('key', 'email_secure')->firstOrFail();

        Livewire::test(ManageSystemSettings::class)
            ->set('activeTab', SystemSetting::GROUP_EMAIL)
            ->callTableAction('edit', $emailSecure, data: [
                'value' => 'ssl',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('ssl', $service->get('email_secure'));
        $this->assertSame('SSL', $emailSecure->fresh()->formatValueForDisplay());

        // 4. Encrypted secret (email_password in email tab) — encrypts at rest, masks display, preserves on blank edit
        $emailPassword = SystemSetting::query()->where('key', 'email_password')->firstOrFail();
        $plainSecret = 'UltraSecretSmtpPass!2026';

        Livewire::test(ManageSystemSettings::class)
            ->set('activeTab', SystemSetting::GROUP_EMAIL)
            ->callTableAction('edit', $emailPassword, data: [
                'value' => $plainSecret,
            ])
            ->assertHasNoTableActionErrors();

        $rawDbValue = (string) DB::table('system_settings')->where('key', 'email_password')->value('value');
        $this->assertNotEmpty($rawDbValue);
        $this->assertNotSame($plainSecret, $rawDbValue);
        $this->assertStringNotContainsString($plainSecret, $rawDbValue);
        $this->assertSame($plainSecret, $service->get('email_password'));
        $this->assertSame('••••••••••••••••', $emailPassword->fresh()->formatValueForDisplay());

        // Submitting blank value in secret modal preserves existing encrypted password.
        Livewire::test(ManageSystemSettings::class)
            ->set('activeTab', SystemSetting::GROUP_EMAIL)
            ->callTableAction('edit', $emailPassword, data: [
                'value' => '',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame($plainSecret, $service->get('email_password'));
    }

    public function test_kirim_email_modal_is_only_visible_on_email_tab_and_sends_test_email_using_saved_smtp_settings(): void
    {
        Mail::fake();
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $service = app(SystemSettingService::class);
        $service->set('email_host', 'smtp.campus.ac.id');
        $service->set('email_port', '465');
        $service->set('email_secure', 'ssl');
        $service->set('email_username', 'siakad@campus.ac.id');
        $service->set('email_password', 'CampusSmtpSecret!99');

        // Header action hidden on non-email tab.
        Livewire::test(ManageSystemSettings::class)
            ->set('activeTab', SystemSetting::GROUP_UNIVERSITY)
            ->assertActionHidden('sendTestEmail');

        // Header action visible on email tab and sends SMTP test email.
        Livewire::test(ManageSystemSettings::class)
            ->set('activeTab', SystemSetting::GROUP_EMAIL)
            ->assertActionVisible('sendTestEmail')
            ->callAction('sendTestEmail', data: [
                'recipient_email' => 'qa-admin@campus.ac.id',
                'subject' => 'Test Konfigurasi Email SIAKAD',
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertSame('smtp.campus.ac.id', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('siakad@campus.ac.id', config('mail.mailers.smtp.username'));
        $this->assertSame('CampusSmtpSecret!99', config('mail.mailers.smtp.password'));

        Mail::assertSent(SystemSettingTestMail::class, static function (SystemSettingTestMail $mail): bool {
            return $mail->hasTo('qa-admin@campus.ac.id')
                && $mail->envelope()->subject === 'Test Konfigurasi Email SIAKAD'
                && $mail->smtpHost === 'smtp.campus.ac.id'
                && $mail->smtpPort === '465';
        });
    }

    public function test_system_setting_seeder_is_idempotent_and_syncs_legacy_settings_and_bridgefeeder(): void
    {
        $service = app(SystemSettingService::class);
        $service->set('app_name', 'Custom Campus SIAKAD');

        $initialCount = SystemSetting::query()->count();

        // Clear BridgeFeeder connections and populate legacy IntegrationSettings to verify fallback sync.
        BridgefeederConnection::query()->delete();

        $integration = app(IntegrationSettings::class);
        $integration->feeder_base_url = 'https://feeder.legacy.ac.id/ws/live2.php';
        $integration->feeder_username = 'legacy_feeder';
        $integration->feeder_password = 'LegacyFeederPassword!1';
        $integration->feeder_sandbox_mode = false;
        $integration->save();

        $this->seed(SystemSettingSeeder::class);

        $this->assertSame($initialCount, SystemSetting::query()->count());
        $this->assertSame('Custom Campus SIAKAD', $service->get('app_name'));

        $syncedConnection = BridgefeederConnection::query()->where('is_active', true)->first();
        $this->assertNotNull($syncedConnection);
        $this->assertSame('https://feeder.legacy.ac.id/ws/live2.php', $syncedConnection->endpoint_url);
        $this->assertSame('legacy_feeder', $syncedConnection->username);
        $this->assertSame('LegacyFeederPassword!1', $syncedConnection->getPlainPassword());
        $this->assertSame('live', $syncedConnection->mode);
    }

    public function test_zero_php_directives_exist_in_resources_views(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));

        $this->assertNotEmpty($bladeFiles);

        foreach ($bladeFiles as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/@php\b/i',
                File::get($file->getPathname()),
                sprintf('Found forbidden @php directive in Blade view: %s', $file->getRelativePathname()),
            );
        }
    }
}
