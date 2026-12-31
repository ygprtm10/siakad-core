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

        // Verify Filament Action confirmation modal before running 8-step refresh
        $this->assertSame(0, AcademicCycleSnapshot::query()->count());

        $confirmComponent = Livewire::test(AcademicCycleMonitoringPage::class)
            ->mountAction('perbarui_data')
            ->assertMountedActionModalSee('Konfirmasi Perbarui Data')
            ->assertMountedActionModalSee('Proses memperbarui data Siklus Akademik dapat memakan waktu beberapa detik. Lanjutkan?')
            ->assertMountedActionModalSee('Batal')
            ->assertMountedActionModalSee('Lanjutkan')
            ->assertSet('isRefreshing', false);

        // Canceling / not confirming causes ZERO DB snapshot writes
        $this->assertSame(0, AcademicCycleSnapshot::query()->count());

        // Confirming Lanjutkan opens the 8-step refresh modal and executes all 8 steps
        $confirmComponent
            ->callMountedAction()
            ->assertDispatched('open-modal', id: 'cycle-refresh-modal')
            ->assertSet('isRefreshing', true)
            ->assertSet('refreshCurrentStep', 1);

        for ($step = 1; $step <= 8; $step++) {
            $confirmComponent->call('runNextRefreshStep');
        }

        $confirmComponent
            ->assertSet('isRefreshing', false)
            ->assertSet('refreshCompleted', true)
            ->assertSet('refreshProgress', 100)
            ->assertSee('Muat ulang data');

        $this->assertSame(1, AcademicCycleSnapshot::query()->where('ref_academic_period_id', $activePeriod->getKey())->count());
        $this->assertSame($expectedProdiCount, AcademicCycleProdiResult::query()->count());

        $snapshot = AcademicCycleSnapshot::query()->where('ref_academic_period_id', $activePeriod->getKey())->firstOrFail();

        // Backdate computed_at and confirm Muat ulang data reloads the page with ZERO recomputation
        $frozenTimestamp = now()->subMinutes(10)->startOfSecond();
        $snapshot->forceFill(['computed_at' => $frozenTimestamp])->save();

        $service = app(AcademicCycleMonitoringService::class);
        $defaultUnitKey = $service->resolveDefaultUnitKey();

        Livewire::test(AcademicCycleMonitoringPage::class)
            ->call('switchTab', 'perkuliahan')
            ->call('reloadMonitoringPage')
            ->assertRedirect(AcademicCycleMonitoringPage::getUrl([
                'period_id' => (int) $activePeriod->getKey(),
                'unit_key' => $defaultUnitKey,
                'tab' => 'perkuliahan',
            ], panel: 'academic'))
            ->assertSet('isRefreshing', false);

        $snapshot->refresh();
        $this->assertSame(1, AcademicCycleSnapshot::query()->where('ref_academic_period_id', $activePeriod->getKey())->count());
        $this->assertSame($frozenTimestamp->toDateTimeString(), $snapshot->computed_at?->toDateTimeString());

        // Verify Blade template has zero direct wire:click="startRefresh" and wires reloadMonitoringPage
        $bladeSourceCheck = file_get_contents(resource_path('views/filament/academic/pages/monitoring/academic-cycle-monitoring.blade.php'));
        $this->assertIsString($bladeSourceCheck);
        $this->assertStringNotContainsString('wire:click="startRefresh"', $bladeSourceCheck);
        $this->assertStringContainsString('wire:click="reloadMonitoringPage"', $bladeSourceCheck);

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

        // Verify HTTP 200 on monitoring page after snapshot exists (Agenda + 5-column primary stepper cards + overflow guards)
        $this->get('/academic/monitoring-siklusakademik')
            ->assertOk()
            ->assertSee('cycle-stepper-grid')
            ->assertSee('cycle-stepper-card--active')
            ->assertSee('shrink-0 whitespace-nowrap')
            ->assertSee('min-w-0 w-full max-w-full')
            ->assertSee('var(--primary-600)')
            ->assertSee('Agenda')
            ->assertSee('1 Kurikulum')
            ->assertSee('2 Persiapan KRS')
            ->assertSee('3 Perkuliahan')
            ->assertSee('4 Penilaian')
            ->assertSee('Rencana semester')
            ->assertSee('Sudah lewat batas, belum selesai')
            ->assertSee('Jatuh tempo 14 hari ke depan')
            ->assertSee('Lihat per program studi');

        // Verify Blade template uses native Filament Table and has zero custom stage tables
        $bladeSource = file_get_contents(resource_path('views/filament/academic/pages/monitoring/academic-cycle-monitoring.blade.php'));
        $this->assertIsString($bladeSource);
        $this->assertStringContainsString('{{ $this->table }}', $bladeSource);
        $this->assertStringNotContainsString('stage-fac-', $bladeSource);
        $this->assertStringNotContainsString('stage-row-', $bladeSource);

        $allResults = AcademicCycleProdiResult::query()
            ->where('academic_cycle_snapshot_id', $snapshot->getKey())
            ->get();

        // Verify Tab 1: Kurikulum (native Filament Table fi-ta, collapsible Faculty grouping, 7 columns, filter pills)
        $kurikulumPassedCount = $allResults->where('curriculum_status', AcademicCycleProdiResult::STATUS_PASSED)->count();
        $kurikulumProblemCount = $allResults->count() - $kurikulumPassedCount;

        Livewire::test(AcademicCycleMonitoringPage::class)
            ->call('switchTab', 'kurikulum')
            ->assertSet('activeTab', 'kurikulum')
            ->assertSet('stageFilter', 'all')
            ->assertSee('cycle-stepper-card--active')
            ->assertSee('fi-ta')
            ->assertSee('fi-ta-group-header')
            ->assertSee('flex flex-wrap items-center justify-between gap-3 w-full min-w-0')
            ->assertDontSee('stage-fac-')
            ->assertDontSee('stage-row-')
            ->assertCountTableRecords($expectedProdiCount)
            ->assertSee('Kurikulum aktif')
            ->assertSee('Kurikulum tervalidasi')
            ->assertSee('Skor desain OBE')
            ->assertSee('Skor asesmen OBE')
            ->assertSee('Tahap OBE')
            ->assertSee('Semua')
            ->assertSee('Bermasalah')
            ->assertSee('Lolos')
            ->assertSee('Buka Monitoring Kurikulum OBE')
            ->call('setStageFilter', 'problem')
            ->assertSet('stageFilter', 'problem')
            ->assertCountTableRecords($kurikulumProblemCount)
            ->call('setStageFilter', 'passed')
            ->assertSet('stageFilter', 'passed')
            ->assertCountTableRecords($kurikulumPassedCount)
            ->call('openUnavailableMonitoringNotice', 'Kurikulum OBE')
            ->assertNotified('Monitoring Kurikulum OBE belum tersedia')
            ->assertOk();

        // Verify Tab 2: Persiapan KRS (native Filament Table fi-ta, collapsible Faculty grouping, filter reset)
        $krsPassedCount = $allResults->where('krs_status', AcademicCycleProdiResult::STATUS_PASSED)->count();
        $krsProblemCount = $allResults->count() - $krsPassedCount;

        Livewire::test(AcademicCycleMonitoringPage::class)
            ->call('setStageFilter', 'problem')
            ->call('switchTab', 'persiapan_krs')
            ->assertSet('activeTab', 'persiapan_krs')
            ->assertSet('stageFilter', 'all')
            ->assertSee('fi-ta')
            ->assertSee('fi-ta-group-header')
            ->assertCountTableRecords($expectedProdiCount)
            ->assertSee('Jadwal, izin &amp; kelas', false)
            ->assertSee('Mahasiswa &amp; dosen PA', false)
            ->assertSee('AKM &amp; tagihan', false)
            ->assertSee('Buka Monitoring Persiapan KRS')
            ->call('setStageFilter', 'problem')
            ->assertCountTableRecords($krsProblemCount)
            ->call('setStageFilter', 'passed')
            ->assertCountTableRecords($krsPassedCount)
            ->call('openUnavailableMonitoringNotice', 'Persiapan KRS')
            ->assertNotified('Monitoring Persiapan KRS belum tersedia')
            ->assertOk();

        // Verify Tab 3: Perkuliahan (native Filament Table fi-ta, collapsible Faculty grouping, deadline strip + modal)
        $lecturePassedCount = $allResults->where('lecture_status', AcademicCycleProdiResult::STATUS_PASSED)->count();
        $lectureProblemCount = $allResults->count() - $lecturePassedCount;

        Livewire::test(AcademicCycleMonitoringPage::class)
            ->call('switchTab', 'perkuliahan')
            ->assertSet('activeTab', 'perkuliahan')
            ->assertSet('stageFilter', 'all')
            ->assertSee('fi-ta')
            ->assertSee('fi-ta-group-header')
            ->assertCountTableRecords($expectedProdiCount)
            ->assertSee('Tenggat:')
            ->assertSee('Kuliah berakhir')
            ->assertSee('tenggat bila berbeda')
            ->assertSee('Jadwal, dosen &amp; sesi kuliah', false)
            ->assertSee('Presensi')
            ->assertSee('Ujian &amp; cetak kartu', false)
            ->assertSee('Buka Monitoring Perkuliahan, tab Perkuliahan')
            ->assertSee('/academic/monitoring-perkuliahan?tab=perkuliahan')
            ->call('setStageFilter', 'problem')
            ->assertCountTableRecords($lectureProblemCount)
            ->call('setStageFilter', 'passed')
            ->assertCountTableRecords($lecturePassedCount)
            ->call('openLectureDeadlinesModal')
            ->assertDispatched('open-modal', id: 'cycle-lecture-deadlines-modal')
            ->assertOk();

        // Verify Tab 4: Penilaian (native Filament Table fi-ta, collapsible Faculty grouping, dynamic URL)
        $gradingPassedCount = $allResults->where('grading_status', AcademicCycleProdiResult::STATUS_PASSED)->count();
        $gradingProblemCount = $allResults->count() - $gradingPassedCount;

        Livewire::test(AcademicCycleMonitoringPage::class)
            ->call('switchTab', 'penilaian')
            ->assertSet('activeTab', 'penilaian')
            ->assertSet('stageFilter', 'all')
            ->assertSee('fi-ta')
            ->assertSee('fi-ta-group-header')
            ->assertCountTableRecords($expectedProdiCount)
            ->assertSee('Nilai masuk &amp; kelas dikunci', false)
            ->assertSee('Data bersih sebelum KHS')
            ->assertSee('Jadwal, KHS &amp; izin', false)
            ->assertSee('Mutu nilai')
            ->assertSee('Buka Monitoring Perkuliahan, tab Penilaian')
            ->assertSee('/academic/monitoring-perkuliahan?tab=penilaian')
            ->call('setStageFilter', 'problem')
            ->assertCountTableRecords($gradingProblemCount)
            ->call('setStageFilter', 'passed')
            ->assertCountTableRecords($gradingPassedCount)
            ->call('switchTab', 'agenda')
            ->assertSet('activeTab', 'agenda')
            ->assertSet('stageFilter', 'all')
            ->assertOk();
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
            ->assertSee('Jadwal KRS lengkap *')
            ->assertSee('Izin KRS &amp; validasi bertanggal *', false)
            ->assertSee('A3. Perkuliahan')
            ->assertSee('Kelas punya pertemuan UTS &amp; UAS *', false)
            ->assertSee('Cetak kartu dibuka sebelum ujian pertama *')
            ->assertSee('A4. Penilaian')
            ->assertSee('Jadwal penilaian lengkap *')
            ->assertSee('KRS sudah dinilai *')
            ->assertSee('Kelas dikunci *')
            ->assertSee('KRS di kelas terkunci tanpa nilai')
            ->assertSee('Status kunci KRS beda dengan kelas')
            ->assertSee('Mahasiswa Non Aktif/Cuti punya SKS')
            ->assertSee('* checkpoint wajib: dihitung dua kali dalam skor tahap.')
            ->assertSee('Lampiran B. Tenggat Semester dan Cara Membaca')
            ->assertSee('Tanggal (mayoritas program studi)')
            ->assertSee('Kuliah dimulai')
            ->assertSee('UTS dimulai')
            ->assertSee('UAS dimulai')
            ->assertSee('Kuliah berakhir')
            ->assertSee('tanggal UTS dihitung dari pertemuan UTS pertama di jadwal kelas; acuan resminya Tanggal Awal UTS di Periode')
            ->assertSee('tanggal UAS dihitung dari pertemuan UAS pertama di jadwal kelas; acuan resminya Tanggal Awal UAS di Periode')
            ->assertSee('Siklus semester terdiri atas empat tahap: Kurikulum, Persiapan KRS, Perkuliahan, dan Penilaian. Tiap tahap punya checkpoint, yaitu hal yang diperiksa.')
            ->assertSee('Skor tahap adalah rata-rata checkpoint: lolos 100, perlu perhatian 60, belum tercapai 0; checkpoint wajib dihitung dua kali.')
            ->assertSee('Disiapkan oleh')
            ->assertSee('Sumber: SIAKAD')
            ->assertSee('/academic/monitoring-siklusakademik');
    }
}
