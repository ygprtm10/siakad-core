<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Monitoring\AcademicCycleMonitoringPage;
use App\Models\Academic\AcademicCycleProdiResult;
use App\Models\Academic\AcademicCycleSnapshot;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\AcademicCycleMonitoringService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\LectureClassEnrollmentSeeder;
use Database\Seeders\LectureClassSeeder;
use Database\Seeders\LectureSessionSeeder;
use Database\Seeders\OutcomeManagementSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SpmbEducationReferenceSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\StudyProgramCurriculumSeeder;
use Database\Seeders\StudyProgramSettingSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik Monitoring > Siklus Akademik:
 * 1. Sidebar renders Monitoring & Siklus Akademik cleanly.
 * 2. GET /academic/monitoring-siklusakademik renders empty state ("belum tersedia") before refresh.
 * 3. 8-step Perbarui Data (service + Livewire step progression) creates AcademicCycleSnapshot &
 *    AcademicCycleProdiResult rows, populates Ringkasan Agenda copy text, Agenda timeline, and 5 tabs.
 * 4. Both authenticated A4 print routes return 200 with zero RouteNotFoundException (panel: 'academic').
 */
class MonitoringAcademicCycleSmokeTest extends TestCase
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
            LectureClassSeeder::class,
            StudentSeeder::class,
            LectureClassEnrollmentSeeder::class,
            LectureSessionSeeder::class,
            StudentSemesterStatusSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Academic Cycle Tester',
                'username' => 'test_cycle_admin',
                'email' => 'test_cycle_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_sidebar_renders_monitoring_and_siklus_akademik_cleanly(): void
    {
        $this->get('/academic')
            ->assertOk()
            ->assertSee('Monitoring')
            ->assertSee('Siklus Akademik')
            ->assertSee('/academic/monitoring-siklusakademik');
    }

    public function test_monitoring_page_renders_empty_state_before_snapshot_is_computed(): void
    {
        $this->assertSame(0, AcademicCycleSnapshot::query()->count());

        $this->get('/academic/monitoring-siklusakademik')
            ->assertOk()
            ->assertSee('Monitoring Siklus Akademik')
            ->assertSee('belum tersedia')
            ->assertSee('Perbarui Data');
    }

    public function test_eight_step_refresh_computes_snapshot_populates_summary_and_renders_all_five_tabs(): void
    {
        $activePeriod = AcademicPeriod::query()->where('is_active', true)->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->firstOrFail();

        $expectedProdiCount = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->count();

        $this->assertGreaterThan(0, $expectedProdiCount);

        // Verify direct service computation
        $service = app(AcademicCycleMonitoringService::class);
        $snapshot = $service->computeAndStoreSnapshot(
            (int) $activePeriod->getKey(),
            (int) $this->admin->getKey(),
            (string) $this->admin->name,
        );

        $this->assertInstanceOf(AcademicCycleSnapshot::class, $snapshot);
        $this->assertSame($expectedProdiCount, $snapshot->prodiResults()->count());

        // Verify Livewire 8-step sequential refresh workflow
        $component = Livewire::test(AcademicCycleMonitoringPage::class)
            ->call('startRefresh')
            ->assertSet('isRefreshing', true)
            ->assertSet('refreshCurrentStep', 1);

        for ($step = 1; $step <= 8; $step++) {
            $component->call('runNextRefreshStep');
        }

        $component
            ->assertSet('isRefreshing', false)
            ->assertSet('refreshCompleted', true)
            ->assertSet('refreshProgress', 100);

        $this->assertSame(1, AcademicCycleSnapshot::query()->where('ref_academic_period_id', $activePeriod->getKey())->count());
        $this->assertSame($expectedProdiCount, AcademicCycleProdiResult::query()->count());

        // Verify Ringkasan Agenda payload & exact copy text structure
        $viewData = $service->buildMonitoringViewData(
            (int) $activePeriod->getKey(),
            $service->resolveDefaultUnitKey(),
            null,
        );

        $this->assertTrue($viewData['has_snapshot']);
        $this->assertNotEmpty($viewData['summary']['kondisi_umum']);
        $this->assertNotEmpty($viewData['summary']['saran_utama']);
        $this->assertStringContainsString('Ringkasan Agenda', $viewData['summary']['copy_text']);
        $this->assertStringContainsString('Kondisi umum', $viewData['summary']['copy_text']);
        $this->assertStringContainsString('Perlu perhatian', $viewData['summary']['copy_text']);
        $this->assertStringContainsString('Saran utama', $viewData['summary']['copy_text']);

        // Verify HTTP 200 on monitoring page after snapshot exists (Agenda + 5 stepper cards)
        $this->get('/academic/monitoring-siklusakademik')
            ->assertOk()
            ->assertSee('Agenda')
            ->assertSee('1 Kurikulum')
            ->assertSee('2 Persiapan KRS')
            ->assertSee('3 Perkuliahan')
            ->assertSee('4 Penilaian')
            ->assertSee('Rencana semester')
            ->assertSee('Sudah lewat batas, belum selesai')
            ->assertSee('Jatuh tempo 14 hari ke depan')
            ->assertSee('Lihat per program studi');

        // Verify switching through all 4 stage checkpoint tabs
        foreach (['kurikulum', 'persiapan_krs', 'perkuliahan', 'penilaian', 'agenda'] as $tab) {
            Livewire::test(AcademicCycleMonitoringPage::class)
                ->call('switchTab', $tab)
                ->assertSet('activeTab', $tab)
                ->assertOk();
        }
    }

    public function test_both_print_routes_return_200_without_route_not_found_exception(): void
    {
        $activePeriod = AcademicPeriod::query()->where('is_active', true)->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->firstOrFail();

        $service = app(AcademicCycleMonitoringService::class);
        $service->computeAndStoreSnapshot(
            (int) $activePeriod->getKey(),
            (int) $this->admin->getKey(),
            (string) $this->admin->name,
        );

        $unitKey = $service->resolveDefaultUnitKey();
        $query = [
            'period_id' => $activePeriod->getKey(),
            'unit_key' => $unitKey,
        ];

        // 1. Clean A4 portrait Ringkasan Agenda print view
        $this->get(route('academic.monitoring.cycle.print-summary', $query))
            ->assertOk()
            ->assertSee('Ringkasan Agenda')
            ->assertSee('Kondisi umum')
            ->assertSee('Perlu perhatian')
            ->assertSee('Saran utama')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('/academic/monitoring-siklusakademik');

        // 2. Formal A4 landscape Laporan Siklus Akademik (Sections 1..6 + Appendices A1..A4 & B)
        $this->get(route('academic.monitoring.cycle.print-report', $query))
            ->assertOk()
            ->assertSee('Laporan Siklus Akademik')
            ->assertSee('MONITORING SIKLUS AKADEMIK')
            ->assertSee('Sertakan lampiran rincian checkpoint (A dan B)')
            ->assertSee('1. Ringkasan Eksekutif')
            ->assertSee('2. Status Empat Tahap')
            ->assertSee('3. Tenggat Terlewat dan Belum Terpenuhi')
            ->assertSee('4. Status Program Studi per Tahap')
            ->assertSee('5. Masalah di Banyak Program Studi')
            ->assertSee('6. Lampiran Pendukung')
            ->assertSee('Lampiran A. Rincian Checkpoint per Tahap')
            ->assertSee('A1. Kurikulum')
            ->assertSee('A2. Persiapan KRS')
            ->assertSee('A3. Perkuliahan')
            ->assertSee('A4. Penilaian')
            ->assertSee('Lampiran B. Tenggat Semester dan Cara Membaca Laporan')
            ->assertSee('/academic/monitoring-siklusakademik');
    }
}
