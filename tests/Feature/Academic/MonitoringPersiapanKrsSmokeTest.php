<?php

namespace Tests\Feature\Academic;

use App\Enums\SemesterType;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\KrsMonitoringSnapshot;
use App\Models\Academic\KrsMonitoringSnapshotItem;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\KrsPreparationMonitoringService;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik (/academic) Monitoring > Persiapan KRS:
 * 1. Sidebar verification: Monitoring renders Persiapan KRS cleanly between Kurikulum OBE and Perkuliahan.
 * 2. GET /academic/monitoring-krs returns 200 with native Filament 5 grouped Table (fi-ta),
 *    all 3 filters, 4 KPI blocks, disabled placeholder controls, and all 11 column headers.
 * 3. Row-click detail action opens Detail Persiapan KRS modal with .krs-detail-modal full-width CSS,
 *    zero rowspan in Tab 1 Kesiapan, and valid clickable Halaman Pengisian links.
 * 4. Switching across ALL 4 modal tabs (kesiapan, mahasiswa, kelas_kurikulum, tindakan) renders
 *    cleanly with zero Livewire errors.
 */
class MonitoringPersiapanKrsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $prevPeriod;

    private AcademicPeriod $activePeriod;

    private StudyProgram $readyProdi;

    private StudyProgram $notReadyProdi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleAndPermissionSeeder::class]);

        $this->admin = User::factory()->create([
            'name' => 'KRS Prep Monitoring Tester',
            'username' => 'test_krs_prep_admin',
            'email' => 'test_krs_prep_admin@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admin->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->seedMinimalKrsFixtures();
    }

    private function seedMinimalKrsFixtures(): void
    {
        RefEducationLevel::query()->create([
            'code' => 'S1',
            'name' => 'Sarjana',
            'sort_order' => 1,
            'is_higher_education' => true,
        ]);

        $regularSystem = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
            'is_active' => true,
        ]);

        $this->prevPeriod = AcademicPeriod::query()->create([
            'code' => '20252',
            'name' => '2025 Genap',
            'short_name' => '20252',
            'academic_year' => '2025/2026',
            'semester_type' => SemesterType::Even,
            'is_active' => false,
        ]);

        $this->activePeriod = AcademicPeriod::query()->create([
            'code' => '20261',
            'name' => '2026 Ganjil',
            'short_name' => '20261',
            'academic_year' => '2026/2027',
            'semester_type' => SemesterType::Odd,
            'is_active' => true,
        ]);

        $facultyA = Faculty::query()->create([
            'code' => 'FTK',
            'name' => 'Fakultas Teknik',
            'short_name' => 'FTK',
            'is_active' => true,
        ]);

        $facultyB = Faculty::query()->create([
            'code' => 'FEB',
            'name' => 'Fakultas Ekonomi',
            'short_name' => 'FEB',
            'is_active' => true,
        ]);

        $this->readyProdi = StudyProgram::query()->create([
            'faculty_id' => $facultyA->getKey(),
            'code' => 'TI-01',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $this->notReadyProdi = StudyProgram::query()->create([
            'faculty_id' => $facultyB->getKey(),
            'code' => 'MN-01',
            'name' => 'Manajemen',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $advisor = Lecturer::query()->create([
            'homebase_program_id' => $this->readyProdi->getKey(),
            'nip' => '198001012010011001',
            'nidn' => '0401018001',
            'full_name' => 'Dr. Andi Wijaya',
            'is_active' => true,
        ]);

        // KRS settings: readyProdi is OPEN, notReadyProdi is CLOSED
        AcademicUnitSetting::query()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
            'unit_id' => $this->readyProdi->getKey(),
            'is_krs_open' => true,
            'krs_start_date' => '2026-08-15',
            'krs_end_date' => '2026-09-01',
        ]);

        AcademicUnitSetting::query()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
            'unit_id' => $this->notReadyProdi->getKey(),
            'is_krs_open' => false,
        ]);

        $currReady = Curriculum::query()->create([
            'study_program_id' => $this->readyProdi->getKey(),
            'academic_period_id' => $this->activePeriod->getKey(),
            'code' => 'KUR-TI-2024',
            'name' => 'Kurikulum TI 2024',
            'is_active' => true,
        ]);

        $currNotReady = Curriculum::query()->create([
            'study_program_id' => $this->notReadyProdi->getKey(),
            'academic_period_id' => $this->activePeriod->getKey(),
            'code' => 'KUR-MN-2024',
            'name' => 'Kurikulum MN 2024',
            'is_active' => true,
        ]);

        $courseReady = Course::query()->create([
            'study_program_id' => $this->readyProdi->getKey(),
            'curriculum_year' => '2024',
            'code' => 'TIF101',
            'name' => 'Algoritma Pemrograman',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'mandatory',
            'is_active' => true,
        ]);

        $courseNotReady = Course::query()->create([
            'study_program_id' => $this->notReadyProdi->getKey(),
            'curriculum_year' => '2024',
            'code' => 'MNJ101',
            'name' => 'Pengantar Manajemen',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'mandatory',
            'is_active' => true,
        ]);

        // Classes for readyProdi: 1 prev, 1 curr with lecturer
        LectureClass::query()->create([
            'ref_academic_period_id' => $this->prevPeriod->getKey(),
            'study_program_id' => $this->readyProdi->getKey(),
            'curriculum_year' => '2024',
            'course_id' => $courseReady->getKey(),
            'name' => 'A',
            'lecture_system_id' => $regularSystem->getKey(),
            'capacity' => 40,
        ]);

        $currClassReady = LectureClass::query()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->readyProdi->getKey(),
            'curriculum_year' => '2024',
            'course_id' => $courseReady->getKey(),
            'name' => 'A',
            'lecture_system_id' => $regularSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $currClassReady->getKey(),
            'employee_id' => $advisor->getKey(),
            'is_primary' => true,
        ]);

        // Classes for notReadyProdi: 2 prev, 0 curr -> drops to 0%
        LectureClass::query()->create([
            'ref_academic_period_id' => $this->prevPeriod->getKey(),
            'study_program_id' => $this->notReadyProdi->getKey(),
            'curriculum_year' => '2024',
            'course_id' => $courseNotReady->getKey(),
            'name' => 'A',
            'lecture_system_id' => $regularSystem->getKey(),
            'capacity' => 40,
        ]);

        LectureClass::query()->create([
            'ref_academic_period_id' => $this->prevPeriod->getKey(),
            'study_program_id' => $this->notReadyProdi->getKey(),
            'curriculum_year' => '2024',
            'course_id' => $courseNotReady->getKey(),
            'name' => 'B',
            'lecture_system_id' => $regularSystem->getKey(),
            'capacity' => 40,
        ]);

        // Students & AKM
        $userReady = User::factory()->create(['username' => 'mhs_ready_01', 'email' => 'mhs_ready_01@siakad.test']);
        $studentReady = Student::query()->create([
            'user_id' => $userReady->getKey(),
            'study_program_id' => $this->readyProdi->getKey(),
            'curriculum_id' => $currReady->getKey(),
            'entry_period_id' => $this->prevPeriod->getKey(),
            'advisor_lecturer_id' => $advisor->getKey(),
            'nim' => '2401001',
            'full_name' => 'Budi Santoso',
            'curriculum_year' => '2024',
            'lecture_system_id' => $regularSystem->getKey(),
            'status' => 'active',
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $studentReady->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 2,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'is_krs_submitted' => true,
            'is_krs_approved' => true,
            'advisor_employee_id' => $advisor->getKey(),
            'semester_credits' => 18,
        ]);

        $userNotReady = User::factory()->create(['username' => 'mhs_notready_01', 'email' => 'mhs_notready_01@siakad.test']);
        $studentNotReady = Student::query()->create([
            'user_id' => $userNotReady->getKey(),
            'study_program_id' => $this->notReadyProdi->getKey(),
            'curriculum_id' => $currNotReady->getKey(),
            'entry_period_id' => $this->prevPeriod->getKey(),
            'nim' => '2402001',
            'full_name' => 'Siti Rahma',
            'curriculum_year' => '2024',
            'lecture_system_id' => $regularSystem->getKey(),
            'status' => 'active',
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $studentNotReady->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 2,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'krs_status' => StudentSemesterStatus::KRS_NOT_SUBMITTED,
            'is_krs_submitted' => false,
            'is_krs_approved' => false,
            'is_held_finance' => true,
        ]);

        StudentBill::query()->create([
            'student_id' => $studentNotReady->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'bill_code' => 'INV-20261-001',
            'bill_type_code' => 'UKT',
            'bill_type_name' => 'UKT Semester Ganjil',
            'amount' => 3500000,
            'is_paid' => false,
        ]);
    }

    public function test_sidebar_places_persiapan_krs_between_kurikulum_obe_and_perkuliahan(): void
    {
        $response = $this->get('/academic')
            ->assertOk()
            ->assertSee('Monitoring')
            ->assertSee('Siklus Akademik')
            ->assertSee('Kurikulum OBE')
            ->assertSee('Persiapan KRS')
            ->assertSee('Perkuliahan')
            ->assertSee('/academic/monitoring-krs');

        $html = (string) $response->getContent();
        $siklusPos = strpos($html, '/academic/monitoring-siklusakademik');
        $obePos = strpos($html, '/academic/monitoring-kurikulum');
        $krsPos = strpos($html, '/academic/monitoring-krs');
        $lecturePos = strpos($html, '/academic/monitoring-perkuliahan');

        $this->assertNotFalse($siklusPos);
        $this->assertNotFalse($obePos);
        $this->assertNotFalse($krsPos);
        $this->assertNotFalse($lecturePos);

        $this->assertLessThan($obePos, $siklusPos);
        $this->assertLessThan($krsPos, $obePos);
        $this->assertLessThan($lecturePos, $krsPos);
    }

    public function test_main_page_renders_filters_kpi_disabled_placeholders_and_eleven_column_grouped_table(): void
    {
        $response = $this->get('/academic/monitoring-krs')
            ->assertOk()
            ->assertSee('Monitoring Persiapan KRS')
            ->assertSee('Rekap Kesiapan KRS per Program Studi')
            // 3 Filters
            ->assertSee('Periode Akademik')
            ->assertSee('Jenjang')
            ->assertSee('Kesimpulan')
            // 4 KPI Blocks
            ->assertSee('Progress Persiapan KRS')
            ->assertSee('Total Program Studi')
            ->assertSee('Kurang Persiapan')
            ->assertSee('Belum Siap KRS')
            // 4 Disabled Placeholder Buttons + Scoring Rules Link
            ->assertSee('Ringkasan')
            ->assertSee('Proyeksi Kelas')
            ->assertSee('Cetak Laporan')
            ->assertSee('Perbarui Data')
            ->assertSee('Lihat aturan skoring')
            ->assertSee('Belum diaktifkan')
            // Native Filament 5 Table & Collapsible Faculty Grouping
            ->assertSee('fi-ta')
            ->assertSee('fi-ta-group-header')
            ->assertSee('FAKULTAS TEKNIK')
            ->assertSee('FAKULTAS EKONOMI')
            // Exact 11 Column Headers
            ->assertSee('PROGRAM STUDI')
            ->assertSee('JUMLAH KELAS')
            ->assertSee('KURIKULUM')
            ->assertSee('SETTING BUKA KRS')
            ->assertSee('JUMLAH AKM')
            ->assertSee('PEMBAYARAN SESUAI ATURAN KRS')
            ->assertSee('DOSEN PA')
            ->assertSee('SEBARAN SISTEM KULIAH')
            ->assertSee('STATUS KRS')
            ->assertSee('KESIMPULAN')
            ->assertSee('TO DO LIST');

        $html = (string) $response->getContent();
        $this->assertStringNotContainsString('#0E4D82', $html);

        // Confirm KPI conclusion counts equal exact filtered row counts (1 Ready, 0 Warning, 1 Not Ready)
        $service = app(KrsPreparationMonitoringService::class);
        $stats = $service->buildSummaryStats((int) $this->activePeriod->getKey(), null, null);
        $this->assertSame(2, (int) $stats['total_prodi_count']);
        $this->assertSame(1, (int) $stats['ready_count']);
        $this->assertSame(0, (int) $stats['less_ready_count']);
        $this->assertSame(1, (int) $stats['not_ready_count']);

        Livewire::test(KrsPreparationMonitoringPage::class)
            ->assertCountTableRecords(2)
            ->set('data.conclusion', KrsPreparationMonitoringService::CONCLUSION_READY)
            ->assertCountTableRecords(1)
            ->set('data.conclusion', KrsPreparationMonitoringService::CONCLUSION_NOT_READY)
            ->assertCountTableRecords(1)
            ->set('data.conclusion', KrsPreparationMonitoringService::CONCLUSION_WARNING)
            ->assertCountTableRecords(0)
            ->assertOk();
    }

    public function test_row_click_opens_detail_modal_with_full_width_css_zero_rowspan_and_valid_links(): void
    {
        $component = Livewire::test(KrsPreparationMonitoringPage::class)
            ->call('detail', $this->notReadyProdi->getKey())
            ->assertDispatched('open-modal', id: 'krs-preparation-detail-modal')
            ->assertSet('selectedStudyProgramId', (int) $this->notReadyProdi->getKey())
            ->assertSet('activeModalTab', KrsPreparationMonitoringPage::MODAL_TAB_KESIAPAN)
            ->assertSee('Detail Persiapan KRS')
            ->assertSee('INDIKATOR')
            ->assertSee('TERPENUHI')
            ->assertSee('TOTAL')
            ->assertSee('PERSENTASE')
            ->assertSee('HALAMAN PENGISIAN')
            // 3 flat groups
            ->assertSee('Skor Persiapan')
            ->assertSee('(dasar kesimpulan)')
            ->assertSee('Kesiapan Perwalian')
            ->assertSee('Pelaksanaan KRS')
            // 10 indicator rows
            ->assertSee('Setting buka KRS (bobot 20%)')
            ->assertSee('Jumlah kelas dibanding periode lalu (bobot 45%)')
            ->assertSee('Mahasiswa sesuai aturan bayar KRS (bobot 20%)')
            ->assertSee('Kurikulum kelas dipakai mahasiswa (bobot 15%)')
            ->assertSee('Mahasiswa aktif sudah AKM')
            ->assertSee('Mahasiswa punya dosen PA')
            ->assertSee('Kelas punya pengajar')
            ->assertSee('Mahasiswa mengisi KRS')
            ->assertSee('KRS diajukan ke dosen PA')
            ->assertSee('KRS disetujui dosen PA')
            // Links & safe muted fallbacks
            ->assertSee('Setting Program Studi')
            ->assertSee('Kelas Kuliah')
            ->assertSee('Monitoring Aturan Akademik')
            ->assertSee('Kurikulum Mahasiswa')
            ->assertSee('Setting Dosen PA')
            ->assertSee('Dari perwalian mahasiswa')
            // Footnote
            ->assertSee('Skor Persiapan memakai bobot Kelas 45%, Setting buka KRS 20%, Aturan bayar 20%, Kurikulum 15%.')
            ->assertDontSee('rowspan', false)
            ->assertOk();

        $html = $component->html();
        $this->assertStringContainsString('krs-detail-modal', $html);
        $this->assertStringContainsString('.krs-detail-modal .krs-table-wrap', $html);
        $this->assertStringContainsString('display: table;', $html);
        $this->assertStringContainsString('width: 40%;', $html);
        $this->assertStringContainsString('width: 26%;', $html);
        $this->assertStringContainsString('/academic/data-settingprodi/detail/', $html);
        $this->assertStringContainsString('/academic/list-kelas', $html);
        $this->assertStringContainsString('/academic/list-kurikulum', $html);
        $this->assertStringContainsString('/academic/list-mhspa', $html);
        $this->assertStringContainsString('target="_blank"', $html);
    }

    public function test_switching_across_all_four_modal_tabs_renders_cleanly(): void
    {
        $component = Livewire::test(KrsPreparationMonitoringPage::class)
            ->call('detail', $this->notReadyProdi->getKey())
            // Tab 1: Kesiapan
            ->assertSet('activeModalTab', KrsPreparationMonitoringPage::MODAL_TAB_KESIAPAN)
            ->assertSee('Skor Persiapan')
            // Tab 2: Mahasiswa
            ->call('switchModalTab', KrsPreparationMonitoringPage::MODAL_TAB_MAHASISWA)
            ->assertSet('activeModalTab', KrsPreparationMonitoringPage::MODAL_TAB_MAHASISWA)
            ->assertSee('Alur Mahasiswa Menuju KRS Disetujui')
            ->assertSee('Mahasiswa AKM')
            ->assertSee('Punya dosen PA')
            ->assertSee('Sesuai aturan bayar')
            ->assertSee('Mengisi KRS')
            ->assertSee('KRS diajukan')
            ->assertSee('KRS disetujui')
            ->assertSee('Status AKM')
            ->assertSee('Dosen PA &amp; Cekal', false)
            ->assertSee('Dibanding Periode Lalu')
            ->assertSee('Belum memenuhi aturan bayar KRS');

        $tab2Html = $component->html();
        $this->assertStringContainsString('width: 52%;', $tab2Html);
        $this->assertStringContainsString('width: 16%;', $tab2Html);

        $component
            // Tab 3: Kelas & Kurikulum
            ->call('switchModalTab', KrsPreparationMonitoringPage::MODAL_TAB_KELAS_KURIKULUM)
            ->assertSet('activeModalTab', KrsPreparationMonitoringPage::MODAL_TAB_KELAS_KURIKULUM)
            ->assertSee('Kelas')
            ->assertSee('Kurikulum &amp; Sistem Kuliah', false)
            ->assertSee('Kelas tanpa dosen pengajar')
            ->assertSee('Kapasitas kelas vs AKM')
            ->assertSee('Kurikulum pada kelas')
            ->assertSee('Sistem kuliah pada kelas')
            // Tab 4: Tindakan (real findings generated for notReadyProdi)
            ->call('switchModalTab', KrsPreparationMonitoringPage::MODAL_TAB_TINDAKAN)
            ->assertSet('activeModalTab', KrsPreparationMonitoringPage::MODAL_TAB_TINDAKAN)
            ->assertSee('Tindakan yang Dibutuhkan')
            ->assertSee('Aktifkan setting KRS')
            ->assertSee('Koordinasi aturan bayar dengan keuangan')
            ->assertOk();
    }

    public function test_two_step_refresh_persists_snapshots_and_updates_data_timestamp(): void
    {
        $this->assertSame(0, KrsMonitoringSnapshot::query()->count());
        $this->assertSame(0, KrsMonitoringSnapshotItem::query()->count());

        // 1. Clicking Perbarui Data opens confirmation modal; Batal writes ZERO snapshots
        $component = Livewire::test(KrsPreparationMonitoringPage::class)
            ->call('openRefreshConfirmModal')
            ->assertDispatched('open-modal', id: 'krs-preparation-refresh-confirm-modal')
            ->assertSet('isRefreshing', false)
            ->assertSee('Konfirmasi Perbarui Data')
            ->assertSee('Proses memperbarui data Persiapan KRS dapat memakan waktu beberapa detik. Lanjutkan?')
            ->assertSee('Batal')
            ->assertSee('Lanjutkan')
            ->call('closeRefreshConfirmModal')
            ->assertDispatched('close-modal', id: 'krs-preparation-refresh-confirm-modal')
            ->assertSet('isRefreshing', false);

        $this->assertSame(0, KrsMonitoringSnapshot::query()->count());
        $this->assertSame(0, KrsMonitoringSnapshotItem::query()->count());

        // 2. Clicking Lanjutkan closes confirm modal, opens 2-step progress modal, and persists snapshot
        $component
            ->call('confirmAndStartRefresh')
            ->assertDispatched('close-modal', id: 'krs-preparation-refresh-confirm-modal')
            ->assertDispatched('open-modal', id: 'krs-preparation-refresh-modal')
            ->assertSet('isRefreshing', true)
            ->assertSet('refreshProgress', 0)
            ->assertSee('Perbarui Data Monitoring Persiapan KRS')
            ->assertSee('Hitung kesiapan KRS per program studi')
            ->assertSee('Simpan data')
            // Step 0 -> 50%
            ->call('runNextRefreshStep')
            ->assertSet('refreshProgress', 50)
            ->assertSet('refreshCurrentStep', 1)
            // Step 1 -> 100% + persisted snapshot
            ->call('runNextRefreshStep')
            ->assertSet('refreshProgress', 100)
            ->assertSet('isRefreshing', false)
            ->assertSet('refreshCompleted', true)
            ->assertSee('Selesai dalam')
            ->assertSee('Muat ulang data')
            ->assertSee('Data per')
            ->assertOk();

        $snapshot = KrsMonitoringSnapshot::query()
            ->where('ref_academic_period_id', $this->activePeriod->getKey())
            ->first();

        $this->assertInstanceOf(KrsMonitoringSnapshot::class, $snapshot);
        $this->assertSame(1, KrsMonitoringSnapshot::query()->count());
        $this->assertSame(2, (int) $snapshot->total_prodi_count);
        $this->assertSame(1, (int) $snapshot->ready_count);
        $this->assertSame(0, (int) $snapshot->less_ready_count);
        $this->assertSame(1, (int) $snapshot->not_ready_count);
        $this->assertSame((int) $this->admin->getKey(), (int) $snapshot->computed_by);
        $this->assertSame(
            2,
            KrsMonitoringSnapshotItem::query()
                ->where('krs_monitoring_snapshot_id', $snapshot->getKey())
                ->count(),
        );

        // 3. Clicking Muat ulang data reloads page preserving filters with ZERO recomputation
        $frozenTimestamp = now()->subMinutes(10)->startOfSecond();
        $snapshot->forceFill(['computed_at' => $frozenTimestamp])->save();

        $component
            ->set('data.conclusion', KrsPreparationMonitoringService::CONCLUSION_READY)
            ->call('reloadMonitoringPage')
            ->assertRedirect(KrsPreparationMonitoringPage::getUrl([
                'period_id' => (int) $this->activePeriod->getKey(),
                'conclusion' => KrsPreparationMonitoringService::CONCLUSION_READY,
            ], panel: 'academic'))
            ->assertSet('isRefreshing', false);

        $snapshot->refresh();
        $this->assertSame(1, KrsMonitoringSnapshot::query()->count());
        $this->assertSame($frozenTimestamp->toDateTimeString(), $snapshot->computed_at?->toDateTimeString());

        $bladeSource = file_get_contents(resource_path('views/filament/academic/pages/monitoring/krs-preparation-monitoring.blade.php'));
        $this->assertIsString($bladeSource);
        $this->assertStringNotContainsString('wire:click="startRefresh"', $bladeSource);
        $this->assertStringContainsString('wire:click="reloadMonitoringPage"', $bladeSource);
    }

    public function test_summary_modal_and_both_print_routes_render_cleanly_while_deferred_controls_stay_disabled(): void
    {
        // Confirm Ringkasan modal opens cleanly & Proyeksi Kelas + Lihat aturan skoring remain disabled
        $component = Livewire::test(KrsPreparationMonitoringPage::class)
            ->call('openSummaryModal')
            ->assertDispatched('open-modal', id: 'krs-preparation-summary-modal')
            ->assertSee('Ringkasan Persiapan KRS')
            ->assertSee('Kondisi umum')
            ->assertSee('Perlu perhatian (1 dari 2 program studi)')
            ->assertSee('Saran utama')
            ->assertSee('Salin')
            ->assertSee('Cetak')
            ->assertSee('/academic/monitoring-krs/cetak-ringkasan')
            ->assertSee('/academic/monitoring-krscetak')
            ->assertSee('Proyeksi Kelas')
            ->assertSee('Lihat aturan skoring')
            ->assertSee('Belum diaktifkan')
            ->assertOk();

        $pageHtml = $component->html();
        $this->assertMatchesRegularExpression('/disabled[^>]*>[\s\S]*?Lihat aturan skoring/i', $pageHtml);
        $this->assertMatchesRegularExpression('/disabled[^>]*>[\s\S]*?Proyeksi Kelas/i', $pageHtml);

        // 1. A4 Portrait Summary Print Route
        $this->get(route('academic.monitoring.krs.print-summary', [
            'period_id' => $this->activePeriod->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Ringkasan Persiapan KRS')
            ->assertSee('Kondisi umum')
            ->assertSee('Perlu perhatian (1 dari 2 program studi)')
            ->assertSee('Saran utama')
            ->assertSee('Kembali ke Monitoring')
            ->assertSee('/academic/monitoring-krs')
            ->assertSee('KRS Prep Monitoring Tester');

        // 2. A4 Landscape Full Report Print Route (Sections 1-4, Appendices A1-A5 & B)
        $this->get(route('academic.monitoring.krs.print-report', [
            'period_id' => $this->activePeriod->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Laporan Kesiapan Persiapan KRS')
            ->assertSee('Sertakan lampiran detail per program studi (A dan B)')
            ->assertSee('1. Ringkasan Eksekutif')
            ->assertSee('2. Rekap Kesiapan KRS per Program Studi')
            ->assertSee('3. Hal yang Perlu Dikerjakan')
            ->assertSee('4. Lampiran Pendukung')
            ->assertSee('Lampiran A. Detail Persiapan KRS')
            ->assertSee('A1. Indikator Kesiapan')
            ->assertSee('A2. Alur Mahasiswa Menuju KRS Disetujui')
            ->assertSee('A3. Mahasiswa, Dosen PA, dan Cekal')
            ->assertSee('A4. Kelas dan Kurikulum')
            ->assertSee('A5. Tindakan yang Dibutuhkan')
            ->assertSee('Program studi yang tidak tercantum tidak memiliki tindakan: seluruh indikator persiapan dan perwalian sudah terpenuhi.')
            ->assertSee('Lampiran B. Cara Membaca Laporan')
            ->assertSee('Kembali ke Monitoring')
            ->assertSee('/academic/monitoring-krs')
            ->assertSee('KRS Prep Monitoring Tester');
    }
}
