<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\OutcomeManagementSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SpmbEducationReferenceSeeder;
use Database\Seeders\StudyProgramCurriculumSeeder;
use Database\Seeders\StudyProgramSettingSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik Monitoring > Kurikulum OBE:
 * 1. Sidebar verification: /academic renders Monitoring and Kurikulum OBE right after Siklus Akademik.
 * 2. GET /academic/monitoring-kurikulum returns 200 with native Filament 5 grouped Table (fi-ta),
 *    4 filters, 3 KPI metrics, disabled placeholder buttons, and exact 8 column headers.
 * 3. Opening a row's detail action displays Detail Kurikulum modal with status badges, all 7 tabs,
 *    Tab 1 Kesiapan sections (Skor Desain, Skor Asesmen, Sub CPMK), and clean tab switching.
 */
class MonitoringKurikulumObeSmokeTest extends TestCase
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
            EmployeeSeeder::class,
            StudyProgramSettingSeeder::class,
            CourseCatalogSeeder::class,
            StudyProgramCurriculumSeeder::class,
            OutcomeManagementSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'OBE Monitoring Tester',
                'username' => 'test_obe_admin',
                'email' => 'test_obe_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_sidebar_renders_monitoring_and_kurikulum_obe_after_siklus_akademik(): void
    {
        $response = $this->get('/academic')
            ->assertOk()
            ->assertSee('Monitoring')
            ->assertSee('Siklus Akademik')
            ->assertSee('Kurikulum OBE')
            ->assertSee('/academic/monitoring-kurikulum');

        $html = (string) $response->getContent();
        $siklusPos = strpos($html, '/academic/monitoring-siklusakademik');
        $obePos = strpos($html, '/academic/monitoring-kurikulum');

        $this->assertNotFalse($siklusPos);
        $this->assertNotFalse($obePos);
        $this->assertLessThan($obePos, $siklusPos);
    }

    public function test_monitoring_kurikulum_page_renders_grouped_table_filters_kpis_and_eight_columns(): void
    {
        $expectedCount = StudyProgramCurriculum::query()->withoutUnitScope()->count();
        $this->assertGreaterThan(0, $expectedCount);

        $this->get('/academic/monitoring-kurikulum')
            ->assertOk()
            ->assertSee('Monitoring Kurikulum OBE')
            ->assertSee('Rekap Kurikulum OBE per Program Studi')
            ->assertSee('Unit Kerja')
            ->assertSee('Tahun Kurikulum')
            ->assertSee('Jenjang')
            ->assertSee('Status Kurikulum')
            ->assertSee('Rerata Kesiapan Kurikulum OBE')
            ->assertSee('Program Studi Menerapkan OBE')
            ->assertSee('Program Studi Tanpa Kurikulum')
            ->assertSee('Ringkasan')
            ->assertSee('Cetak Laporan')
            ->assertSee('Perbarui Data')
            ->assertSee('Lihat aturan skoring')
            ->assertSee('fi-ta')
            ->assertSee('fi-ta-group-header')
            ->assertSee('PROGRAM STUDI')
            ->assertSee('KURIKULUM')
            ->assertSee('PROFIL LULUSAN &amp; CPL', false)
            ->assertSee('MK WAJIB')
            ->assertSee('IMPLEMENTASI')
            ->assertSee('CAPAIAN CPL')
            ->assertSee('TAHAP &amp; KESIAPAN', false)
            ->assertSee('TINDAKAN BERIKUTNYA');

        Livewire::test(CurriculumObeMonitoringPage::class)
            ->assertCountTableRecords($expectedCount)
            ->assertOk();
    }

    public function test_row_detail_modal_displays_seven_tabs_readiness_groups_and_switches_cleanly(): void
    {
        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->orderBy('id')
            ->firstOrFail();

        Livewire::test(CurriculumObeMonitoringPage::class)
            ->call('detail', $curriculum->getKey())
            ->assertDispatched('open-modal', id: 'curriculum-obe-detail-modal')
            ->assertSet('selectedCurriculumId', (int) $curriculum->getKey())
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_KESIAPAN)
            ->assertSee('Detail Kurikulum')
            ->assertSee((string) $curriculum->curriculum_year)
            ->assertSee('Kesiapan')
            ->assertSee('Per Semester')
            ->assertSee('Capaian CPL')
            ->assertSee('Pengukuran CPL')
            ->assertSee('Capaian PL')
            ->assertSee('Analisis Lengkap')
            ->assertSee('Temuan &amp; Tindakan', false)
            ->assertSee('Skor Desain')
            ->assertSee('Skor Asesmen')
            ->assertSee('Sub CPMK')
            ->assertSee('CPL terpetakan ke PL')
            ->assertSee('CPL disangga MK wajib')
            ->assertSee('MK wajib memiliki CPL')
            ->assertSee('MK wajib memiliki CPMK')
            ->assertSee('CPMK MK wajib terpetakan ke CPL')
            ->assertSee('MK wajib memiliki RPS')
            ->assertSee('CPL memiliki target realistis')
            ->assertSee('CPMK MK wajib memiliki target realistis')
            ->assertSee('CPMK MK wajib memiliki penilaian')
            ->assertSee('MK wajib dievaluasi')
            ->assertSee('MK wajib memiliki Sub CPMK')
            ->assertSee('Sub CPMK terpetakan ke CPL')
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PER_SEMESTER)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PER_SEMESTER)
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_CPL)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_CPL)
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PENGUKURAN_CPL)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PENGUKURAN_CPL)
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_PL)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_PL)
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_ANALISIS_LENGKAP)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_ANALISIS_LENGKAP)
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_TEMUAN_TINDAKAN)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_TEMUAN_TINDAKAN)
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_KESIAPAN)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_KESIAPAN)
            ->assertOk();
    }
}
