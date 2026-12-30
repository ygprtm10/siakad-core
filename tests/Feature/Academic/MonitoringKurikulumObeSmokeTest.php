<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage;
use App\Filament\Academic\Widgets\Monitoring\CurriculumComponentCompletenessChart;
use App\Filament\Academic\Widgets\Monitoring\CurriculumReadinessPerSemesterChart;
use App\Models\Academic\Course;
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
        $this->assertStringContainsString('/academic/list-capaian/'.$curriculum->getKey().'/manajemen-pl', $renderedHtml);
        $this->assertStringContainsString('/academic/list-capaian/'.$curriculum->getKey().'/manajemen-cpl', $renderedHtml);
        $this->assertStringContainsString('/academic/list-capaian/'.$curriculum->getKey().'/pemetaan-cpl-mk', $renderedHtml);
        $this->assertStringContainsString('/academic/list-kurikulum/'.$curriculum->getKey().'/mata-kuliah-kurikulum', $renderedHtml);
        $this->assertStringContainsString('/academic/list-matakuliah', $renderedHtml);
        $this->assertStringContainsString('/academic/ms-thnkurikulum', $renderedHtml);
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
            // Tab 7: Temuan & Tindakan
            ->call('switchModalTab', CurriculumObeMonitoringPage::MODAL_TAB_TEMUAN_TINDAKAN)
            ->assertSet('activeModalTab', CurriculumObeMonitoringPage::MODAL_TAB_TEMUAN_TINDAKAN)
            ->assertSee('Tindakan yang Dibutuhkan')
            ->assertSee('1. Rancang kurikulum OBE')
            ->assertSee('Kurikulum belum dirancang berbasis OBE. Bila prodi akan menerapkan OBE, tetapkan sebagai kurikulum OBE lalu susun Profil Lulusan dan CPL.')
            ->assertSee('Tahun Kurikulum')
            ->assertOk();
    }
}
