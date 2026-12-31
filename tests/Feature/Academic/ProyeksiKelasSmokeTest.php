<?php

namespace Tests\Feature\Academic;

use App\Enums\SemesterType;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\AcademicAdvisorPage;
use App\Filament\Academic\Pages\Monitoring\ClassProjectionPage;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\ClassProjectionItem;
use App\Models\Academic\ClassProjectionSnapshot;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\LectureClass;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\AcademicAdvisorService;
use App\Services\Academic\ClassProjectionService;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik (/academic) Proyeksi Kelas (/academic/proyeksikelas):
 * 1. Monitoring > Persiapan KRS (/academic/monitoring-krs) renders an enabled Proyeksi Kelas link to /academic/proyeksikelas.
 * 2. GET /academic/proyeksikelas returns 200, renders all 6 filters, KPI banner, 7 Kesiapan KRS Mahasiswa mini-cards,
 *    5-col prodi readiness table, and 16-col native Filament 5 Table (fi-ta).
 * 3. Running 1-step Perbarui Data creates ClassProjectionSnapshot + ClassProjectionItem rows cleanly
 *    and populates Ringkasan Proyeksi Kelas modal (Kondisi umum, Mata kuliah kurang kelas, Saran utama, Salin, Cetak).
 * 4. GET /academic/proyeksikelas/cetak-ringkasan returns 200 (A4 portrait summary, zero RouteNotFoundException).
 * 5. GET /academic/proyeksikelascetak returns 200 rendering Sections 1..6, Lampiran A, Lampiran B,
 *    toggle checkbox, and zero RouteNotFoundException.
 */
class ProyeksiKelasSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $activePeriod;

    private StudyProgram $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleAndPermissionSeeder::class]);

        $this->admin = User::factory()->create([
            'name' => 'Class Projection Tester',
            'username' => 'test_cp_admin',
            'email' => 'test_cp_admin@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admin->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->seedMinimalFixtures();
    }

    private function seedMinimalFixtures(): void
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

        $this->activePeriod = AcademicPeriod::query()->create([
            'code' => '20261',
            'name' => '2026 Ganjil',
            'short_name' => '20261',
            'academic_year' => '2026/2027',
            'semester_type' => SemesterType::Odd,
            'is_active' => true,
        ]);

        RefCurriculumYear::query()->create([
            'year' => '2026',
            'effective_academic_period_id' => $this->activePeriod->getKey(),
        ]);

        $faculty = Faculty::query()->create([
            'code' => 'FTK',
            'name' => 'Fakultas Teknik',
            'short_name' => 'FTK',
            'is_active' => true,
        ]);

        $this->prodi = StudyProgram::query()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => 'TI-01',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        AcademicUnitSetting::query()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
            'unit_id' => $this->prodi->getKey(),
            'is_krs_open' => false,
        ]);

        $advisor = Lecturer::query()->create([
            'homebase_program_id' => $this->prodi->getKey(),
            'nip' => '198102022010011002',
            'nidn' => '0402028102',
            'full_name' => 'Dr. Rina Kusuma',
            'is_active' => true,
        ]);

        $legacyCurr = Curriculum::query()->create([
            'study_program_id' => $this->prodi->getKey(),
            'academic_period_id' => $this->activePeriod->getKey(),
            'code' => 'KUR-TI-2026',
            'name' => 'Kurikulum TI 2026',
            'is_active' => true,
        ]);

        $spCurr = StudyProgramCurriculum::query()->create([
            'study_program_id' => $this->prodi->getKey(),
            'curriculum_year' => '2026',
        ]);

        // Course 1: has 1 class capacity 1 -> with 2 students it will be Kelas Kurang (shortage 1 seat)
        $courseShortage = Course::query()->create([
            'study_program_id' => $this->prodi->getKey(),
            'curriculum_year' => '2026',
            'code' => 'TIF101',
            'name' => 'Pemrograman Dasar',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'mandatory',
            'is_active' => true,
        ]);

        // Course 2: has 1 class capacity 40 -> with 2 students it will be Kelas Cukup
        $courseSufficient = Course::query()->create([
            'study_program_id' => $this->prodi->getKey(),
            'curriculum_year' => '2026',
            'code' => 'TIF102',
            'name' => 'Matematika Diskrit',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'mandatory',
            'is_active' => true,
        ]);

        StudyProgramCurriculumCourse::query()->create([
            'study_program_curriculum_id' => $spCurr->getKey(),
            'course_id' => $courseShortage->getKey(),
            'semester' => 1,
            'is_mandatory' => true,
            'is_active' => true,
        ]);

        StudyProgramCurriculumCourse::query()->create([
            'study_program_curriculum_id' => $spCurr->getKey(),
            'course_id' => $courseSufficient->getKey(),
            'semester' => 1,
            'is_mandatory' => true,
            'is_active' => true,
        ]);

        LectureClass::query()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->prodi->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseShortage->getKey(),
            'name' => '1A',
            'lecture_system_id' => $regularSystem->getKey(),
            'capacity' => 1,
        ]);

        LectureClass::query()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->prodi->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseSufficient->getKey(),
            'name' => '1A',
            'lecture_system_id' => $regularSystem->getKey(),
            'capacity' => 40,
        ]);

        // 2 active semester-1 students: 1 ready, 1 without advisor
        $u1 = User::factory()->create(['username' => 'cp_mhs_01', 'email' => 'cp_mhs_01@siakad.test']);
        $s1 = Student::query()->create([
            'user_id' => $u1->getKey(),
            'study_program_id' => $this->prodi->getKey(),
            'curriculum_id' => $legacyCurr->getKey(),
            'entry_period_id' => $this->activePeriod->getKey(),
            'advisor_lecturer_id' => $advisor->getKey(),
            'nim' => '2601001',
            'full_name' => 'Agus Pratama',
            'cohort_year' => 2026,
            'curriculum_year' => '2026',
            'current_semester' => 1,
            'lecture_system_id' => $regularSystem->getKey(),
            'status' => 'active',
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $s1->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 1,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'advisor_employee_id' => $advisor->getKey(),
        ]);

        $u2 = User::factory()->create(['username' => 'cp_mhs_02', 'email' => 'cp_mhs_02@siakad.test']);
        $s2 = Student::query()->create([
            'user_id' => $u2->getKey(),
            'study_program_id' => $this->prodi->getKey(),
            'curriculum_id' => $legacyCurr->getKey(),
            'entry_period_id' => $this->activePeriod->getKey(),
            'nim' => '2601002',
            'full_name' => 'Dewi Lestari',
            'cohort_year' => 2026,
            'curriculum_year' => '2026',
            'current_semester' => 1,
            'lecture_system_id' => $regularSystem->getKey(),
            'status' => 'active',
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $s2->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 1,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
        ]);
    }

    public function test_krs_monitoring_page_renders_enabled_proyeksi_kelas_link(): void
    {
        $response = $this->get('/academic/monitoring-krs')
            ->assertOk()
            ->assertSee('Proyeksi Kelas')
            ->assertSee('/academic/proyeksikelas')
            ->assertSee('Lihat aturan skoring');

        $html = (string) $response->getContent();
        $this->assertStringContainsString('/academic/proyeksikelas?period_id='.$this->activePeriod->getKey(), $html);
        $this->assertMatchesRegularExpression('/disabled[^>]*>[\s\S]*?Lihat aturan skoring/i', $html);
    }

    public function test_proyeksi_kelas_page_renders_filters_kpis_prodi_table_and_sixteen_col_table(): void
    {
        // Pre-compute snapshot so both prodi table and 16-col native table populate on initial GET
        app(ClassProjectionService::class)->computeAndStoreSnapshot(
            academicPeriodId: (int) $this->activePeriod->getKey(),
            curriculumYear: '2026',
            userId: (int) $this->admin->getKey(),
            userName: (string) $this->admin->name,
        );

        $response = $this->get('/academic/proyeksikelas?period_id='.$this->activePeriod->getKey())
            ->assertOk()
            ->assertSee('Proyeksi Kelas')
            ->assertSee('Hasil Proyeksi Kelas')
            // 6 Filters
            ->assertSee('Periode Akademik')
            ->assertSee('Program Studi')
            ->assertSee('Kurikulum')
            ->assertSee('Angkatan')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Status Kelas')
            // 7 Kesiapan KRS Mahasiswa KPI mini-cards
            ->assertSee('Kesiapan KRS Mahasiswa')
            ->assertSee('Mahasiswa diproyeksikan')
            ->assertSee('Siap KRS')
            ->assertSee('Belum AKM')
            ->assertSee('Belum punya dosen PA')
            ->assertSee('Cekal akademik')
            ->assertSee('Tertahan prasyarat')
            ->assertSee('KRS diisi / disetujui')
            // 5-col Prodi Readiness Table
            ->assertSee('PROGRAM STUDI')
            ->assertSee('MAHASISWA')
            ->assertSee('SETTING KRS')
            ->assertSee('PENGISIAN KRS')
            ->assertSee('VALIDASI KRS')
            // Native Filament 5 16-col Table
            ->assertSee('Proyeksi per Mata Kuliah')
            ->assertSee('fi-ta')
            ->assertSee('ID MK')
            ->assertSee('NAMA MK')
            ->assertSee('W/P')
            ->assertSee('SEM')
            ->assertSee('JUMLAH PROGRAM STUDI')
            ->assertSee('JUMLAH MAHASISWA')
            ->assertSee('JUMLAH AMBIL KRS')
            ->assertSee('ADA MENGULANG')
            ->assertSee('DAYA TAMPUNG KELAS')
            ->assertSee('JUMLAH KELAS')
            ->assertSee('RERATA DAYA TAMPUNG')
            ->assertSee('JUMLAH KELAS IDEAL')
            ->assertSee('STATUS')
            ->assertSee('KESIAPAN KRS')
            ->assertSee('KELAS')
            // Projected rows
            ->assertSee('TIF101')
            ->assertSee('Pemrograman Dasar')
            ->assertSee('Kelas Kurang')
            ->assertSee('TIF102')
            ->assertSee('Matematika Diskrit')
            ->assertSee('Kelas Cukup')
            // 3 Wired External Shortcut Buttons (panel: 'academic')
            ->assertSee('Setting Program Studi')
            ->assertSee('Setting Dosen PA')
            ->assertSee('Kelas Kuliah');

        $html = (string) $response->getContent();
        $this->assertStringNotContainsString('#0E4D82', $html);
        $this->assertStringContainsString('/academic/list-settingprodi', $html);
        $this->assertStringContainsString('/academic/set-dpa?period_id='.$this->activePeriod->getKey(), $html);
        $this->assertStringContainsString('/academic/list-kelas', $html);
        $this->assertStringContainsString('target="_blank"', $html);
    }

    public function test_one_step_refresh_persists_snapshot_and_populates_summary_modal(): void
    {
        $this->assertSame(0, ClassProjectionSnapshot::query()->count());
        $this->assertSame(0, ClassProjectionItem::query()->count());

        // 1. Clicking Perbarui Data opens confirmation modal; Batal performs ZERO computation or DB writes
        $component = Livewire::test(ClassProjectionPage::class)
            ->call('openRefreshConfirmModal')
            ->assertDispatched('open-modal', id: 'class-projection-refresh-confirm-modal')
            ->assertSet('isRefreshing', false)
            ->assertSee('Konfirmasi Perbarui Data')
            ->assertSee('Proses memperbarui data Proyeksi Kelas dapat memakan waktu beberapa detik. Lanjutkan?')
            ->assertSee('Batal')
            ->assertSee('Lanjutkan')
            ->call('closeRefreshConfirmModal')
            ->assertDispatched('close-modal', id: 'class-projection-refresh-confirm-modal')
            ->assertSet('isRefreshing', false);

        $this->assertSame(0, ClassProjectionSnapshot::query()->count());
        $this->assertSame(0, ClassProjectionItem::query()->count());

        // 2. Clicking Lanjutkan closes confirm modal, opens 1-step progress modal, and persists snapshot
        $component
            ->call('confirmAndStartRefresh')
            ->assertDispatched('close-modal', id: 'class-projection-refresh-confirm-modal')
            ->assertDispatched('open-modal', id: 'class-projection-refresh-modal')
            ->assertSet('isRefreshing', true)
            ->assertSet('refreshProgress', 0)
            ->assertSee('Perbarui Data Proyeksi Kelas')
            ->assertSee('Hitung proyeksi kebutuhan kelas per mata kuliah')
            ->call('runRefreshStep')
            ->assertSet('refreshProgress', 100)
            ->assertSet('isRefreshing', false)
            ->assertSet('refreshCompleted', true)
            ->assertSee('Selesai dalam')
            ->assertSee('Muat ulang data')
            ->assertCountTableRecords(2)
            ->call('openSummaryModal')
            ->assertDispatched('open-modal', id: 'class-projection-summary-modal')
            ->assertSee('Ringkasan Proyeksi Kelas')
            ->assertSee('Kondisi umum')
            ->assertSee('Mata kuliah kurang kelas (1 dari 2 mata kuliah)')
            ->assertSee('Pemrograman Dasar (TIF101), semester 1: 2 mahasiswa, kurang 1 kursi')
            ->assertSee('Saran utama')
            ->assertSee('Salin')
            ->assertSee('Cetak')
            ->assertSee('/academic/proyeksikelas/cetak-ringkasan')
            ->assertSee('/academic/proyeksikelascetak')
            ->assertOk();

        $snapshot = ClassProjectionSnapshot::query()
            ->where('ref_academic_period_id', $this->activePeriod->getKey())
            ->where('curriculum_year', '2026')
            ->first();

        $this->assertInstanceOf(ClassProjectionSnapshot::class, $snapshot);
        $this->assertSame(1, ClassProjectionSnapshot::query()->count());
        $this->assertSame(2, ClassProjectionItem::query()->where('class_projection_snapshot_id', $snapshot->getKey())->count());

        // 3. Clicking Muat ulang data reloads page preserving active filters with ZERO recomputation
        $frozenTimestamp = now()->subMinutes(10)->startOfSecond();
        $snapshot->forceFill(['computed_at' => $frozenTimestamp])->save();

        $component
            ->set('data.status', ClassProjectionItem::STATUS_SHORTAGE)
            ->call('reloadMonitoringPage')
            ->assertRedirect(ClassProjectionPage::getUrl([
                'period_id' => (int) $this->activePeriod->getKey(),
                'curriculum_year' => '2026',
                'status' => ClassProjectionItem::STATUS_SHORTAGE,
            ], panel: 'academic'))
            ->assertSet('isRefreshing', false);

        $snapshot->refresh();
        $this->assertSame(1, ClassProjectionSnapshot::query()->count());
        $this->assertSame($frozenTimestamp->toDateTimeString(), $snapshot->computed_at?->toDateTimeString());

        $bladeSource = file_get_contents(resource_path('views/filament/academic/pages/monitoring/class-projection.blade.php'));
        $this->assertIsString($bladeSource);
        $this->assertStringNotContainsString('wire:click="startRefresh"', $bladeSource);
        $this->assertStringContainsString('wire:click="reloadMonitoringPage"', $bladeSource);
    }

    public function test_both_proyeksi_kelas_print_routes_render_cleanly(): void
    {
        app(ClassProjectionService::class)->computeAndStoreSnapshot(
            academicPeriodId: (int) $this->activePeriod->getKey(),
            curriculumYear: '2026',
            userId: (int) $this->admin->getKey(),
            userName: (string) $this->admin->name,
        );

        // 1. A4 Portrait Summary Print Route
        $this->get(route('academic.monitoring.class-projection.print-summary', [
            'period_id' => $this->activePeriod->getKey(),
            'curriculum_year' => '2026',
        ]))
            ->assertOk()
            ->assertSee('Ringkasan Proyeksi Kelas')
            ->assertSee('Kondisi umum')
            ->assertSee('Mata kuliah kurang kelas (1 dari 2 mata kuliah)')
            ->assertSee('Saran utama')
            ->assertSee('Kembali ke Proyeksi Kelas')
            ->assertSee('/academic/proyeksikelas')
            ->assertSee('Class Projection Tester');

        // 2. A4 Landscape Full Report Print Route (Sections 1..6 + Appendices A & B)
        $this->get(route('academic.monitoring.class-projection.print-report', [
            'period_id' => $this->activePeriod->getKey(),
            'curriculum_year' => '2026',
        ]))
            ->assertOk()
            ->assertSee('Laporan Proyeksi Kelas')
            ->assertSee('Sertakan lampiran kuota per program studi (A dan B)')
            ->assertSee('1. Ringkasan Eksekutif')
            ->assertSee('2. Kesiapan KRS Mahasiswa')
            ->assertSee('3. Setting KRS per Program Studi')
            ->assertSee('4. Mata Kuliah yang Kelasnya Kurang')
            ->assertSee('5. Proyeksi per Mata Kuliah')
            ->assertSee('6. Lampiran Pendukung')
            ->assertSee('Lampiran A. Kuota per Program Studi')
            ->assertSee('Lampiran B. Cara Membaca Laporan')
            ->assertSee('TIF101')
            ->assertSee('Pemrograman Dasar')
            ->assertSee('Kembali ke Proyeksi Kelas')
            ->assertSee('/academic/proyeksikelas')
            ->assertSee('Class Projection Tester');

        // Confirm Lampiran A course group header uses full colspan="8"
        $reportResponse = $this->get(route('academic.monitoring.class-projection.print-report', [
            'period_id' => $this->activePeriod->getKey(),
            'curriculum_year' => '2026',
        ]));
        $this->assertStringContainsString('colspan="8"', (string) $reportResponse->getContent());
    }

    public function test_quota_by_study_program_modal_renders_eight_columns_total_row_and_note(): void
    {
        $snapshot = app(ClassProjectionService::class)->computeAndStoreSnapshot(
            academicPeriodId: (int) $this->activePeriod->getKey(),
            curriculumYear: '2026',
            userId: (int) $this->admin->getKey(),
            userName: (string) $this->admin->name,
        );

        $shortageItem = ClassProjectionItem::query()
            ->where('class_projection_snapshot_id', $snapshot->getKey())
            ->where('course_code', 'TIF101')
            ->firstOrFail();

        $component = Livewire::test(ClassProjectionPage::class)
            ->call('openQuotaModal', $shortageItem->getKey())
            ->assertDispatched('open-modal', id: 'class-projection-quota-modal')
            ->assertSee('Kuota per Program Studi')
            ->assertSee('TIF101 · Pemrograman Dasar · Periode 20261')
            ->assertSee('Terdapat kekurangan daya tampung pada 1 dari 1 program studi (1 kursi).')
            ->assertSee('PROGRAM STUDI')
            ->assertSee('SEM')
            ->assertSee('JUMLAH MAHASISWA')
            ->assertSee('AMBIL KRS')
            ->assertSee('KELAS DAPAT DIPAKAI')
            ->assertSee('DAYA TAMPUNG')
            ->assertSee('KEKURANGAN')
            ->assertSee('KELAS')
            ->assertSee('Total')
            ->assertSee('Kolom Daya Tampung per baris sudah memperhitungkan sebaran program studi')
            ->assertDontSee('rowspan', false)
            ->assertOk();

        $html = $component->html();
        $this->assertStringContainsString('proj-quota-modal', $html);
        $this->assertStringContainsString('display: table;', $html);
    }

    public function test_pembimbing_akademik_set_dpa_actions_toolbox_and_unassign_data_safety(): void
    {
        $sourceLecturer = Lecturer::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        // Create a second lecturer with zero advised students (also serves as target DPA & empty-state test)
        $targetLecturer = Lecturer::query()->create([
            'homebase_program_id' => $this->prodi->getKey(),
            'nip' => '198905052015011009',
            'nidn' => '0405058909',
            'full_name' => 'Budi Hartono',
            'is_active' => true,
        ]);

        // 1. Page renders cleanly without standalone header Hapus Mahasiswa button, with empty state on empty lecturer
        $this->get('/academic/set-dpa?period_id='.$this->activePeriod->getKey().'&lecturer_id='.$targetLecturer->getKey())
            ->assertOk()
            ->assertSee('Pembimbing Akademik')
            ->assertSee('Daftar Mahasiswa Anak Bimbing')
            ->assertSee('Periode')
            ->assertSee('Program Studi')
            ->assertSee('Dosen')
            ->assertSee('Cari Pembimbing Akademik')
            ->assertSee('Tambah Mahasiswa')
            ->assertSee('Pindah DPA')
            ->assertSee('NIM')
            ->assertSee('Nama')
            ->assertSee('Prodi')
            ->assertSee('Angkatan')
            ->assertSee('Smt')
            ->assertSee('Status')
            ->assertSee('DPA')
            ->assertSee('Dosen tidak memiliki mahasiswa anak bimbing');

        // Locate unassigned student AKM (Dewi Lestari) and assigned student AKM (Agus Pratama)
        $unassignedAkm = StudentSemesterStatus::query()
            ->where('ref_academic_period_id', $this->activePeriod->getKey())
            ->whereNull('advisor_employee_id')
            ->firstOrFail();
        $unassignedStudentId = (int) $unassignedAkm->student_id;

        $assignedAkm = StudentSemesterStatus::query()
            ->where('ref_academic_period_id', $this->activePeriod->getKey())
            ->where('advisor_employee_id', $sourceLecturer->getKey())
            ->firstOrFail();
        $assignedStudentId = (int) $assignedAkm->student_id;

        // 2. Verify standalone header delete_students is GONE, bulk unassign_students & row unassign exist in toolbox,
        //    and + Tambah Mahasiswa assigns unassigned student to sourceLecturer
        $component = Livewire::test(AcademicAdvisorPage::class)
            ->set('data.period_id', $this->activePeriod->getKey())
            ->set('data.lecturer_id', $sourceLecturer->getKey())
            ->assertActionDoesNotExist(TestAction::make('delete_students')->table())
            ->assertActionExists(TestAction::make('add_student')->table())
            ->assertActionExists(TestAction::make('transfer_advisor')->table())
            ->assertActionExists(TestAction::make('unassign_students')->table()->bulk())
            ->assertActionExists(TestAction::make('unassign')->table($assignedAkm))
            ->assertCountTableRecords(1)
            ->callAction(TestAction::make('add_student')->table(), data: [
                'student_ids' => [$unassignedAkm->getKey()],
            ])
            ->assertHasNoActionErrors()
            ->assertCountTableRecords(2);

        $this->assertDatabaseHas('student_semester_statuses', [
            'id' => $unassignedAkm->getKey(),
            'advisor_employee_id' => $sourceLecturer->getKey(),
        ]);

        // 3. Reject identical source & target advisor in service
        try {
            app(AcademicAdvisorService::class)->transferStudents(
                academicPeriodId: (int) $this->activePeriod->getKey(),
                sourceAdvisorId: (int) $sourceLecturer->getKey(),
                targetAdvisorId: (int) $sourceLecturer->getKey(),
            );
            $this->fail('Expected InvalidArgumentException when source and target advisor are identical.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        // 4. Transfer all advised students from sourceLecturer -> targetLecturer via Pindah DPA modal
        $component
            ->mountAction(TestAction::make('transfer_advisor')->table())
            ->assertMountedActionModalSee('Pemindahan DPA')
            ->assertMountedActionModalSee('DPA Tujuan')
            ->assertMountedActionModalSee('Pindahkan')
            ->assertMountedActionModalSee('Batal')
            ->setActionData([
                'target_advisor_id' => $targetLecturer->getKey(),
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertCountTableRecords(0);

        $this->assertDatabaseHas('student_semester_statuses', [
            'id' => $assignedAkm->getKey(),
            'advisor_employee_id' => $targetLecturer->getKey(),
        ]);
        $this->assertDatabaseHas('student_semester_statuses', [
            'id' => $unassignedAkm->getKey(),
            'advisor_employee_id' => $targetLecturer->getKey(),
        ]);

        // 5. Switch to targetLecturer, unassign 1 via row ActionGroup toolbox and 1 via BulkActionGroup Hapus Mahasiswa
        //    and CONFIRM underlying student & AKM rows STILL EXIST in DB (NEVER deleted!)
        $component
            ->set('data.lecturer_id', $targetLecturer->getKey())
            ->assertCountTableRecords(2)
            ->callAction(TestAction::make('unassign')->table($assignedAkm))
            ->assertHasNoActionErrors()
            ->assertCountTableRecords(1)
            ->selectTableRecords([$unassignedAkm->getKey()])
            ->callAction(TestAction::make('unassign_students')->table()->bulk())
            ->assertHasNoActionErrors()
            ->assertCountTableRecords(0);

        // CRITICAL DATA SAFETY: Advisor FK is NULL, and both Student & AKM records still exist!
        $this->assertDatabaseHas('student_semester_statuses', [
            'id' => $assignedAkm->getKey(),
            'student_id' => $assignedStudentId,
            'advisor_employee_id' => null,
        ]);
        $this->assertDatabaseHas('student_semester_statuses', [
            'id' => $unassignedAkm->getKey(),
            'student_id' => $unassignedStudentId,
            'advisor_employee_id' => null,
        ]);
        $this->assertDatabaseHas('academic_students', [
            'id' => $assignedStudentId,
            'advisor_lecturer_id' => null,
        ]);
        $this->assertDatabaseHas('academic_students', [
            'id' => $unassignedStudentId,
            'advisor_lecturer_id' => null,
        ]);
    }
}
