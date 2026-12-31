<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage;
use App\Filament\Academic\Widgets\Monitoring\CurriculumComponentCompletenessChart;
use App\Filament\Academic\Widgets\Monitoring\CurriculumReadinessPerSemesterChart;
use App\Models\Academic\Course;
use App\Models\Academic\CurriculumObeSnapshot;
use App\Models\Academic\CurriculumObeSnapshotItem;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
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
 * 1. Sidebar verification + main /academic/monitoring-kurikulum 200 with grouped native Table & 8 columns.
 * 2. Detail Kurikulum modal Tab 1 (Kesiapan): flat 5-column table, NO rowspan, all 3 groups & 12 rows,
 *    and valid clickable panel:'academic' Halaman Pengisian URLs (zero RouteNotFoundException).
 * 3. Tab 2 (Per Semester): summary strip, 2 Analisa callouts, both Filament 5 ChartWidgets,
 *    10-column Rincian per Semester table, and footnote.
 * 4. Tabs 3-7 (Capaian CPL, Pengukuran CPL, Capaian PL, Analisis Lengkap [sections 1..8 + Tracer Study],
 *    and Temuan & Tindakan [Tindakan yang Dibutuhkan + 1. Rancang kurikulum OBE + clickable links]).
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

    public function test_sidebar_and_main_page_render_grouped_table_and_eight_columns(): void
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

    public function test_detail_modal_tab_1_kesiapan_renders_flat_five_column_table_and_valid_links(): void
    {
        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->whereHas('activeCourses')
            ->orderBy('id')
            ->first()
            ?? StudyProgramCurriculum::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        $component = Livewire::test(CurriculumObeMonitoringPage::class)
            ->call('detail', $curriculum->getKey())
            ->assertDispatched('open-modal', id: 'curriculum-obe-detail-modal')
            ->assertSet('selectedCurriculumId', (int) $curriculum->getKey())
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_KESIAPAN)
            ->assertSee('Detail Kurikulum')
            ->assertSee('INDIKATOR')
            ->assertSee('TERPENUHI')
            ->assertSee('TOTAL')
            ->assertSee('PERSENTASE')
            ->assertSee('HALAMAN PENGISIAN')
            ->assertSee('Skor Desain')
            ->assertSee('Skor Asesmen')
            ->assertSee('Sub CPMK')
            ->assertSee('Tidak dihitung skor')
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
            ->assertSee('Manajemen Capaian')
            ->assertSee('Pemetaan CPL -&gt; MK', false)
            ->assertSee('Kurikulum Prodi')
            ->assertSee('Mata Kuliah')
            ->assertSee('Manajemen CPL')
            ->assertSee('Tahun Kurikulum')
            ->assertSee('Dari nilai kelas')
            ->assertDontSee('rowspan', false)
            ->assertOk();

        $renderedHtml = $component->html();
        $this->assertStringContainsString('obe-detail-modal', $renderedHtml);
        $this->assertStringContainsString('display: table !important;', $renderedHtml);
        $this->assertStringContainsString('width: 34%;', $renderedHtml);
        $this->assertStringContainsString('width: 30%;', $renderedHtml);
        $this->assertStringContainsString('/academic/list-capaian/'.$curriculum->getKey().'/manajemen-pl', $renderedHtml);
        $this->assertStringContainsString('/academic/list-capaian/'.$curriculum->getKey().'/manajemen-cpl', $renderedHtml);
        $this->assertStringContainsString('/academic/list-capaian/'.$curriculum->getKey().'/pemetaan-cpl-mk', $renderedHtml);
        $this->assertStringContainsString('/academic/list-kurikulum/'.$curriculum->getKey().'/mata-kuliah-kurikulum', $renderedHtml);
        $this->assertStringContainsString('/academic/list-matakuliah', $renderedHtml);
        $this->assertStringContainsString('/academic/ms-thnkurikulum', $renderedHtml);
        $this->assertStringContainsString('/academic/monitoring-kurikulumcetak?curriculum='.$curriculum->getKey(), $renderedHtml);
        $this->assertStringContainsString('target="_blank"', $renderedHtml);
    }

    public function test_detail_modal_tab_2_per_semester_renders_charts_analysis_and_ten_column_table(): void
    {
        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->whereHas('activeCourses')
            ->orderBy('id')
            ->first()
            ?? StudyProgramCurriculum::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        if (! $curriculum->activeCourses()->exists()) {
            $course = Course::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

            StudyProgramCurriculumCourse::query()->updateOrCreate(
                [
                    'study_program_curriculum_id' => $curriculum->getKey(),
                    'course_id' => $course->getKey(),
                ],
                [
                    'semester' => 1,
                    'min_grade' => 'C',
                    'is_mandatory' => true,
                    'is_package' => false,
                    'is_active' => true,
                ],
            );
        }

        Livewire::test(CurriculumObeMonitoringPage::class)
            ->call('detail', $curriculum->getKey())
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PER_SEMESTER)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PER_SEMESTER)
            ->assertSee('Semester Siap OBE Berurutan')
            ->assertSee('belum ada semester')
            ->assertSee('Analisa')
            ->assertSee('Belum ada semester yang siap OBE. Mulai dari semester 1 hingga kesiapan minimal 80%.')
            ->assertSee('Komponen paling tertinggal di seluruh kurikulum:')
            ->assertSee('Kesiapan OBE per Semester')
            ->assertSee('Kelengkapan Komponen OBE (semua MK)')
            ->assertSee('Rincian per Semester')
            ->assertSee('Semester 1')
            ->assertSee('Rencana Evaluasi')
            ->assertSee('Kesiapan')
            ->assertSee('Catatan: Skor kesiapan per semester merupakan rerata kelengkapan 5 komponen OBE')
            ->assertOk();

        Livewire::test(CurriculumReadinessPerSemesterChart::class, [
            'labels' => ['Smt 1', 'Smt 2'],
            'runningValues' => [60.0, 0.0],
            'inactiveValues' => [0.0, 40.0],
            'thresholdValues' => [80, 80],
        ])
            ->assertSee('Kesiapan OBE per Semester')
            ->assertOk();

        Livewire::test(CurriculumComponentCompletenessChart::class, [
            'labels' => ['MK ke CPL', 'CPMK', 'CPMK ke CPL', 'RPS', 'Rencana Evaluasi'],
            'values' => [10.0, 20.0, 0.0, 50.0, 30.0],
        ])
            ->assertSee('Kelengkapan Komponen OBE (semua MK)')
            ->assertOk();
    }

    public function test_detail_modal_tabs_3_through_7_render_cleanly_with_all_sections_and_findings(): void
    {
        // Pick a non-OBE curriculum (no PL/CPL seeded) so Tab 3 non-OBE notice & Tab 7 item #1 render.
        $nonObeCurriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->whereDoesntHave('graduateProfiles')
            ->orderBy('id')
            ->first()
            ?? StudyProgramCurriculum::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        Livewire::test(CurriculumObeMonitoringPage::class)
            ->call('detail', $nonObeCurriculum->getKey())
            // Tab 3: Capaian CPL
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_CPL)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_CPL)
            ->assertSee('Kurikulum non OBE: capaian CPL dihitung dari nilai angka akhir mata kuliah yang sudah dikunci')
            ->assertSee('Jumlah MK / MK Wajib')
            ->assertSee('Jumlah PL / CPL')
            ->assertSee('Semester Implementasi')
            ->assertSee('MK Wajib Dievaluasi')
            ->assertSee('Mahasiswa Dievaluasi')
            ->assertSee('Target CPL / CPMK Prodi')
            ->assertSee('CPL Bertarget Realistis')
            ->assertSee('CPL Tercapai')
            ->assertSee('Belum bertarget')
            ->assertSee('Rerata Capaian CPL')
            ->assertSee('Mahasiswa Tuntas Mencapai Semua CPL')
            ->assertSee('- (0 mahasiswa tuntas)')
            ->assertSee('CPL Tertinggi / Terendah')
            ->assertSee('Belum ada nilai CPL dari kelas yang nilainya sudah ditampilkan. Pastikan penilaian kelas memakai komponen CPMK.')
            // Tab 4: Pengukuran CPL
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PENGUKURAN_CPL)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_PENGUKURAN_CPL)
            ->assertSee('Belum ada nilai CPL dari kelas yang nilainya sudah ditampilkan. Pastikan penilaian kelas memakai komponen CPMK.')
            // Tab 5: Capaian PL
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_PL)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_PL)
            ->assertSee('PL Terpetakan ke CPL')
            ->assertSee('PL Bertarget (dari CPL)')
            ->assertSee('PL Tercapai')
            ->assertSee('Target CPL belum diisi')
            ->assertSee('Rerata Capaian PL')
            ->assertSee('Belum ada PL yang dipetakan ke CPL. Lengkapi pemetaan PL ke CPL beserta bobotnya.')
            // Tab 6: Analisis Lengkap (ALL 8 numbered sections + Benchmark + Tracer Study Lulusan)
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_ANALISIS_LENGKAP)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_ANALISIS_LENGKAP)
            ->assertSee('1. Analisis Capaian CPL per Angkatan')
            ->assertSee('2. Cakupan Pengukuran Lulusan')
            ->assertSee('3. Tren Capaian Tahunan')
            ->assertSee('4. Distribusi Nilai CPL')
            ->assertSee('5. Akar Masalah CPMK')
            ->assertSee('6. Mahasiswa Perlu Perhatian / Remedial')
            ->assertSee('7. Perbandingan (Benchmark)')
            ->assertSee('Skor Kesiapan OBE')
            ->assertSee('Mahasiswa Tuntas Melampaui Semua CPL (%)')
            ->assertSee('CPL Tercapai (%)')
            ->assertSee('8. Ukuran Tidak Langsung')
            ->assertSee('Evaluasi dosen oleh mahasiswa (EDOM)')
            ->assertSee('Tracer study lulusan')
            ->assertSee('Survei kepuasan pengguna lulusan')
            ->assertSee('Survei persepsi mahasiswa dan alumni')
            ->assertSee('Tracer Study Lulusan')
            ->assertSee('Bekerja')
            ->assertSee('Berwirausaha')
            ->assertSee('Melanjutkan studi')
            ->assertSee('Belum bekerja')
            ->assertSee('Mencari kerja')
            ->assertSee('Sangat Erat')
            ->assertSee('Tidak Sama Sekali')
            ->assertSee('Kesesuaian Bidang Kerja')
            ->assertSee('Lulusan')
            ->assertSee('Persen')
            ->assertSee('width: 35%;', false)
            ->assertSee('width: 52%;', false)
            ->assertSee('width: 56%;', false)
            ->assertDontSee('<table>', false)
            // Tab 7: Temuan & Tindakan
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_TEMUAN_TINDAKAN)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_TEMUAN_TINDAKAN)
            ->assertSee('Tindakan yang Dibutuhkan')
            ->assertSee('1. Rancang kurikulum OBE')
            ->assertSee('Kurikulum belum dirancang berbasis OBE. Bila prodi akan menerapkan OBE, tetapkan sebagai kurikulum OBE lalu susun Profil Lulusan dan CPL.')
            ->assertSee('Tahun Kurikulum')
            ->assertOk();
    }

    public function test_perbarui_data_five_step_refresh_creates_snapshot_and_items(): void
    {
        $expectedCurriculaCount = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->whereHas('studyProgram', static fn ($q) => $q->withoutUnitScope()->where('is_active', true))
            ->count();

        $this->assertGreaterThan(0, $expectedCurriculaCount);
        $this->assertSame(0, CurriculumObeSnapshot::query()->count());

        // 1. Clicking Perbarui Data opens confirmation modal; Batal performs ZERO computation or DB writes
        $component = Livewire::test(CurriculumObeMonitoringPage::class)
            ->call('openRefreshConfirmModal')
            ->assertDispatched('open-modal', id: 'curriculum-obe-refresh-confirm-modal')
            ->assertSet('isRefreshing', false)
            ->assertSee('Konfirmasi Perbarui Data')
            ->assertSee('Proses memperbarui data Kurikulum OBE dapat memakan waktu beberapa detik. Lanjutkan?')
            ->assertSee('Batal')
            ->assertSee('Lanjutkan')
            ->call('closeRefreshConfirmModal')
            ->assertDispatched('close-modal', id: 'curriculum-obe-refresh-confirm-modal')
            ->assertSet('isRefreshing', false);

        $this->assertSame(0, CurriculumObeSnapshot::query()->count());

        // 2. Clicking Lanjutkan closes confirm modal, opens 5-step progress modal, and runs all 5 steps
        $component
            ->call('confirmAndStartRefresh')
            ->assertDispatched('close-modal', id: 'curriculum-obe-refresh-confirm-modal')
            ->assertDispatched('open-modal', id: 'curriculum-obe-refresh-modal')
            ->assertSet('isRefreshing', true)
            ->assertSet('refreshCurrentStep', 0)
            ->assertSet('refreshProgress', 0)
            ->assertSee('Perbarui Data Monitoring Kurikulum OBE')
            ->assertSee('Data kurikulum per program studi')
            ->assertSee('Struktur PL, CPL, dan mata kuliah')
            ->assertSee('Capaian CPL dan PL')
            ->assertSee('Kesiapan per semester dan mata kuliah')
            ->assertSee('Simpan data')
            ->call('runNextRefreshStep')
            ->assertSet('refreshProgress', 20)
            ->call('runNextRefreshStep')
            ->assertSet('refreshProgress', 40)
            ->call('runNextRefreshStep')
            ->assertSet('refreshProgress', 60)
            ->call('runNextRefreshStep')
            ->assertSet('refreshProgress', 80)
            ->call('runNextRefreshStep')
            ->assertSet('refreshProgress', 100)
            ->assertSet('isRefreshing', false)
            ->assertSet('refreshCompleted', true)
            ->assertSee('Selesai dalam')
            ->assertSee('Muat ulang data')
            ->assertSee($this->admin->name)
            ->assertSee('Data per')
            ->assertOk();

        $snapshot = CurriculumObeSnapshot::query()->latest('id')->first();
        $this->assertNotNull($snapshot);
        $this->assertSame(1, CurriculumObeSnapshot::query()->count());
        $this->assertSame($expectedCurriculaCount, (int) $snapshot->total_curricula);
        $this->assertSame($this->admin->name, (string) $snapshot->computed_by_name);
        $this->assertSame($expectedCurriculaCount, CurriculumObeSnapshotItem::query()
            ->where('curriculum_obe_snapshot_id', $snapshot->getKey())
            ->count());
        $this->assertIsArray($snapshot->summary_payload);
        $this->assertArrayHasKey('conditions', $snapshot->summary_payload);
        $this->assertArrayHasKey('copy_text', $snapshot->summary_payload);

        // 3. Clicking Muat ulang data reloads page preserving active filters with ZERO recomputation
        $frozenTimestamp = now()->subMinutes(10)->startOfSecond();
        $snapshot->forceFill(['computed_at' => $frozenTimestamp])->save();

        $unitKey = (string) ($component->get('data.unit_key') ?? '');
        $component
            ->set('data.status', 'non_obe')
            ->call('reloadMonitoringPage')
            ->assertRedirect(CurriculumObeMonitoringPage::getUrl(array_filter([
                'unit_key' => $unitKey,
                'status' => 'non_obe',
            ], static fn (mixed $v): bool => filled($v)), panel: 'academic'))
            ->assertSet('isRefreshing', false);

        $snapshot->refresh();
        $this->assertSame(1, CurriculumObeSnapshot::query()->count());
        $this->assertSame($frozenTimestamp->toDateTimeString(), $snapshot->computed_at?->toDateTimeString());

        $bladeSource = file_get_contents(resource_path('views/filament/academic/pages/monitoring/curriculum-obe-monitoring.blade.php'));
        $this->assertIsString($bladeSource);
        $this->assertStringNotContainsString('wire:click="startRefresh"', $bladeSource);
        $this->assertStringContainsString('wire:click="reloadMonitoringPage"', $bladeSource);
    }

    public function test_ringkasan_modal_and_a4_portrait_summary_print_route_render_cleanly(): void
    {
        $component = Livewire::test(CurriculumObeMonitoringPage::class)
            ->call('openSummaryModal')
            ->assertDispatched('open-modal', id: 'curriculum-obe-summary-modal')
            ->assertSee('Ringkasan Kurikulum OBE')
            ->assertSee('Kondisi umum')
            ->assertSee('Perlu perhatian')
            ->assertSee('Salin')
            ->assertSee('Cetak')
            ->call('notifySummaryCopied')
            ->assertOk();

        $this->assertStringContainsString('/academic/monitoring-kurikulum/cetak-ringkasan', $component->html());

        $this->get('/academic/monitoring-kurikulum/cetak-ringkasan')
            ->assertOk()
            ->assertSee('Ringkasan Kurikulum OBE')
            ->assertSee('Kondisi umum')
            ->assertSee('Perlu perhatian')
            ->assertSee('Kembali ke Monitoring')
            ->assertSee('/academic/monitoring-kurikulum')
            ->assertSee('A4 portrait', false)
            ->assertSee($this->admin->name);
    }

    public function test_inner_modal_cetak_laporan_renders_all_fifteen_sections_svg_charts_and_appendices(): void
    {
        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->whereHas('activeCourses')
            ->orderBy('id')
            ->first()
            ?? StudyProgramCurriculum::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        $response = $this->get('/academic/monitoring-kurikulumcetak?curriculum='.$curriculum->getKey())
            ->assertOk()
            ->assertSee('Laporan Kesiapan Kurikulum OBE')
            ->assertSee('Kembali ke Monitoring')
            ->assertSee('/academic/monitoring-kurikulum')
            ->assertSee('Sertakan lampiran pengukuran CPL (A dan B)')
            ->assertSee('includeAppendicesAB', false)
            ->assertSee('A4 landscape', false)
            ->assertSee('1. Ringkasan')
            ->assertSee('2. Kesiapan')
            ->assertSee('3. Per Semester')
            ->assertSee('<svg', false)
            ->assertSee('4. Capaian CPL')
            ->assertSee('5. Analisis Capaian CPL per Angkatan')
            ->assertSee('6. Cakupan Pengukuran dan Capaian Lulusan')
            ->assertSee('7. Tren Capaian CPL per Tahun')
            ->assertSee('8. Sebaran Nilai dan Kualitas Asesmen')
            ->assertSee('9. Analisis Penyebab per CPMK')
            ->assertSee('10. Mahasiswa yang Perlu Remedial per CPL')
            ->assertSee('11. Pembanding antar Program Studi')
            ->assertSee('12. Ukuran Tidak Langsung')
            ->assertSee('13. Capaian PL')
            ->assertSee('14. Evaluasi dan Rencana Tindak Lanjut')
            ->assertSee('15. Lampiran Pendukung')
            ->assertSee('Lampiran A.')
            ->assertSee('Lampiran B.')
            ->assertSee('Lampiran C.')
            ->assertSee('Lampiran D.')
            ->assertSee('Lampiran E.')
            ->assertSee($this->admin->name)
            ->assertDontSee('Karirlink');

        $html = (string) $response->getContent();
        $this->assertStringContainsString('stroke-dasharray="5,4"', $html);
        $this->assertStringContainsString('x-show="includeAppendicesAB"', $html);
    }

    public function test_outer_banner_cetak_laporan_and_institutional_overview_report_render_cleanly(): void
    {
        // 1. Outer-banner Cetak Laporan link on /academic/monitoring-kurikulum is enabled and targets monitoring-kurikulumcetak without ?curriculum=
        $pageResponse = $this->get('/academic/monitoring-kurikulum')->assertOk();
        $pageHtml = (string) $pageResponse->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]+href="[^"]*\/academic\/monitoring-kurikulumcetak(?:\?(?!curriculum=)[^"]*)?"[^>]*target="_blank"[^>]*>/s',
            $pageHtml,
        );
        $this->assertStringNotContainsString('/academic/monitoring-kurikulumcetak?curriculum=', $pageHtml);

        // 2. GET /academic/monitoring-kurikulumcetak (without curriculum) renders institutional A4 landscape overview report
        $response = $this->get('/academic/monitoring-kurikulumcetak')
            ->assertOk()
            ->assertSee('Laporan Kesiapan Kurikulum OBE')
            ->assertSee('MONITORING KURIKULUM OBE')
            ->assertSee('Kembali ke Monitoring')
            ->assertSee('/academic/monitoring-kurikulum')
            ->assertSee('Cetak atau Simpan PDF')
            ->assertSee('Sertakan lampiran pendukung (A dan B)')
            ->assertSee('includeAppendices', false)
            ->assertSee('A4 landscape', false)
            ->assertSee('1. Ringkasan Eksekutif')
            ->assertSee('2. Rekap per Fakultas')
            ->assertSee('Seluruh program studi')
            ->assertSee('3. Kurikulum OBE yang Perlu Didahulukan')
            ->assertSee('4. Lampiran Pendukung')
            ->assertSee('Lampiran A. Rekap per Program Studi')
            ->assertSee('Program Studi')
            ->assertSee('Kurikulum')
            ->assertSee('Status')
            ->assertSee('Tahap')
            ->assertSee('PL')
            ->assertSee('CPL ke PL')
            ->assertSee('MK Wajib')
            ->assertSee('Desain')
            ->assertSee('Asesmen')
            ->assertSee('Kesiapan')
            ->assertSee('CPL Tercapai')
            ->assertSee('Mhs Tercapai')
            ->assertSee('Tindakan Berikutnya')
            ->assertSee('Lampiran B. Cara Membaca Laporan')
            ->assertSee('Tahap OBE')
            ->assertSee('Syarat')
            ->assertSee('Belum mulai')
            ->assertSee('Perancangan')
            ->assertSee('Pemetaan')
            ->assertSee('Implementasi')
            ->assertSee('Evaluasi')
            ->assertSee('Belum ada CPL')
            ->assertSee('Sudah ada CPL, belum ada CPL yang disangga MK wajib')
            ->assertSee('Skor Desain belum 80% atau belum ada CPL yang memiliki nilai')
            ->assertSee('Skor Desain minimal 80% dan penilaian berjalan, tetapi Skor Asesmen belum 80%, ada CPL tanpa nilai, atau ada CPL tanpa target realistis')
            ->assertSee('Skor Desain dan Skor Asesmen minimal 80%, seluruh CPL bertarget realistis dan sudah memiliki nilai mahasiswa')
            ->assertSee($this->admin->name);

        $html = (string) $response->getContent();
        $this->assertStringContainsString('x-show="includeAppendices"', $html);
        $this->assertStringContainsString('x-model="includeAppendices"', $html);

        // 3. Filtered overview route & existing ?curriculum={id} per-curriculum 15-section report remain intact
        $this->get('/academic/monitoring-kurikulumcetak?status=non_obe')
            ->assertOk()
            ->assertSee('1. Ringkasan Eksekutif')
            ->assertSee('Lampiran A. Rekap per Program Studi');

        $curriculum = StudyProgramCurriculum::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $this->get('/academic/monitoring-kurikulumcetak?curriculum='.$curriculum->getKey())
            ->assertOk()
            ->assertSee('1. Ringkasan')
            ->assertSee('15. Lampiran Pendukung');
    }
}
