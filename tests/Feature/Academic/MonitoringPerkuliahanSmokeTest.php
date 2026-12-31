<?php

namespace Tests\Feature\Academic;

use App\Enums\SemesterType;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\MonitoringPerkuliahanPage;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Academic\LectureMonitoringLecturerItem;
use App\Models\Academic\LectureMonitoringProdiItem;
use App\Models\Academic\LectureMonitoringSnapshot;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik (/academic) Monitoring > Perkuliahan:
 * 1. Sidebar renders Monitoring with all 4 submenus in exact order.
 * 2. Default page renders all 5 tabs, filters, KPI banner, active controls, ColumnGroup & native Table.
 * 3. Switching across all 5 tabs (including ?tab=penilaian), sorting, pagination, and empty EDOM state.
 * 4. 1-step Perbarui Data persists LectureMonitoringSnapshot, LectureMonitoringProdiItem & LectureMonitoringLecturerItem.
 * 5. Ringkasan modal + all 3 Detail modals (Perkuliahan, Penilaian, Keaktifan Dosen with Tutup) render full-width cleanly.
 * 6. Both A4 print routes (/cetak-ringkasan & /monitoring-perkuliahancetak with A1-A4 & toggle) return 200.
 */
class MonitoringPerkuliahanSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $activePeriod;

    private StudyProgram $prodiIf;

    private StudyProgram $prodiSi;

    private Employee $lecturerOne;

    private Employee $lecturerTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleAndPermissionSeeder::class]);

        $this->admin = User::factory()->create([
            'name' => 'Lecture Monitoring Tester',
            'username' => 'test_lecture_mon_admin',
            'email' => 'test_lecture_mon_admin@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admin->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->seedFixtures();
    }

    private function seedFixtures(): void
    {
        RefCurriculumYear::query()->create([
            'year' => '2024',
            'description' => 'Kurikulum 2024',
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
            'semester_type' => SemesterType::Odd->value,
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'lecture_start_date' => '2026-09-07',
            'lecture_end_date' => '2026-12-28',
            'grading_end_at' => '2027-01-20 23:59:59',
            'is_active' => true,
        ]);

        $faculty = Faculty::query()->create([
            'code' => 'FTI',
            'name' => 'Fakultas Teknologi Informasi',
            'short_name' => 'FTI',
            'is_active' => true,
        ]);

        $this->prodiIf = StudyProgram::query()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => 'IF',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $this->prodiSi = StudyProgram::query()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => 'SI',
            'name' => 'Sistem Informasi',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $this->lecturerOne = Employee::query()->create([
            'homebase_program_id' => $this->prodiIf->getKey(),
            'homebase_type' => Employee::HOMEBASE_TYPE_STUDY_PROGRAM,
            'homebase_id' => $this->prodiIf->getKey(),
            'nip' => '198801012015011001',
            'nidn' => '0101018801',
            'full_name' => 'Ahmad Wijaya',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $this->lecturerTwo = Employee::query()->create([
            'homebase_program_id' => $this->prodiSi->getKey(),
            'homebase_type' => Employee::HOMEBASE_TYPE_STUDY_PROGRAM,
            'homebase_id' => $this->prodiSi->getKey(),
            'nip' => '199002022018022002',
            'nidn' => '0202029002',
            'full_name' => 'Rina Kartika',
            'front_title' => 'Dr.',
            'back_title' => 'M.T.',
            'is_active' => true,
        ]);

        // Seed 12 classes across 2 study programs to verify 10-per-page pagination, sorting & A3 (>=3 sessions)
        for ($i = 1; $i <= 12; $i++) {
            $isIf = $i <= 10;
            $prodi = $isIf ? $this->prodiIf : $this->prodiSi;
            $lecturer = $isIf ? $this->lecturerOne : $this->lecturerTwo;

            $course = Course::query()->create([
                'study_program_id' => $prodi->getKey(),
                'curriculum_year' => '2024',
                'code' => sprintf('MK%03d', $i),
                'name' => sprintf('Mata Kuliah Simulasi %02d', $i),
                'theory_credits' => 3,
                'practice_credits' => 0,
                'total_credits' => 3,
                'credits' => 3.00,
                'is_active' => true,
            ]);

            $class = LectureClass::query()->create([
                'ref_academic_period_id' => $this->activePeriod->getKey(),
                'study_program_id' => $prodi->getKey(),
                'curriculum_year' => '2024',
                'course_id' => $course->getKey(),
                'name' => 'A',
                'lecture_system_id' => $regularSystem->getKey(),
                'capacity' => 40,
                'enrolled_count' => 2,
                'meeting_count' => 4,
                'is_grade_locked' => $isIf,
                'grade_locked_at' => $isIf ? '2027-01-10 10:00:00' : null,
            ]);

            LectureClassLecturer::query()->create([
                'lecture_class_id' => $class->getKey(),
                'employee_id' => $lecturer->getKey(),
                'is_primary' => true,
                'sks_load' => 3.00,
            ]);

            $completedCount = $isIf ? 4 : 1;
            for ($s = 1; $s <= 4; $s++) {
                $isCompleted = $s <= $completedCount;
                $session = LectureClassSession::query()->create([
                    'lecture_class_id' => $class->getKey(),
                    'session_number' => $s,
                    'session_date' => '2026-09-'.str_pad((string) ($s + 6), 2, '0', STR_PAD_LEFT),
                    'start_time' => '08:00',
                    'end_time' => '10:30',
                    'status' => $isCompleted ? LectureClassSession::STATUS_COMPLETED : LectureClassSession::STATUS_SCHEDULED,
                    'completion_source' => $isCompleted ? LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL : null,
                    'has_attendance' => $isCompleted,
                    'is_attendance_on_time' => $isCompleted,
                ]);

                if ($isCompleted && $i === 1) {
                    LectureClassSessionStudentAttendance::query()->create([
                        'lecture_class_session_id' => $session->getKey(),
                        'student_nim' => '26010001',
                        'student_name' => 'Mahasiswa Uji Satu',
                        'status' => LectureClassSessionStudentAttendance::STATUS_PRESENT,
                        'is_valid' => true,
                    ]);
                }
            }

            LectureClassEnrollment::query()->create([
                'lecture_class_id' => $class->getKey(),
                'student_nim' => sprintf('2601%04d', $i * 2 - 1),
                'student_name' => 'Mahasiswa Uji A'.$i,
                'study_program_id' => $prodi->getKey(),
                'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                'attendance_pct' => $isIf ? 95.0 : 50.0,
                'final_score' => $isIf ? 86.5 : null,
                'grade_letter' => $isIf ? 'A' : null,
                'grade_point' => $isIf ? 4.0 : null,
            ]);

            LectureClassEnrollment::query()->create([
                'lecture_class_id' => $class->getKey(),
                'student_nim' => sprintf('2601%04d', $i * 2),
                'student_name' => 'Mahasiswa Uji B'.$i,
                'study_program_id' => $prodi->getKey(),
                'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                'attendance_pct' => $isIf ? 90.0 : 40.0,
                'final_score' => $isIf ? 80.0 : null,
                'grade_letter' => $isIf ? 'A-' : null,
                'grade_point' => $isIf ? 3.7 : null,
            ]);
        }
    }

    public function test_sidebar_renders_monitoring_group_with_all_four_submenus_in_order(): void
    {
        $response = $this->get('/academic')
            ->assertOk()
            ->assertSee('Dasbor')
            ->assertSee('Portal')
            ->assertSee('Perkuliahan')
            ->assertSee('Kemahasiswaan')
            ->assertSee('Kampus Berdampak')
            ->assertSee('Data Pelengkap')
            ->assertSee('Laporan')
            ->assertSee('Setting')
            ->assertSee('Monitoring')
            ->assertSee('Siklus Akademik')
            ->assertSee('Kurikulum OBE')
            ->assertSee('Persiapan KRS')
            ->assertSee('/academic/monitoring-perkuliahan')
            ->assertDontSee('Ruang Kerja Dosen')
            ->assertDontSee('Perwalian (ACC KRS)')
            ->assertDontSee('Presensi Massal &amp; BAP', false)
            ->assertDontSee('Presensi Massal & BAP')
            ->assertDontSee('Grid Penilaian Kelas')
            ->assertDontSee('Bimbingan &amp; Sidang TA', false)
            ->assertDontSee('Bimbingan & Sidang TA');

        $panel = Filament::getPanel('academic');
        $groupLabels = array_values(array_map(
            static fn (\Filament\Navigation\NavigationGroup|string $group): string => $group instanceof \Filament\Navigation\NavigationGroup
                ? (string) $group->getLabel()
                : (string) $group,
            $panel->getNavigationGroups(),
        ));

        $this->assertSame([
            'Portal',
            'Perkuliahan',
            'Kemahasiswaan',
            'Kampus Berdampak',
            'Data Pelengkap',
            'Laporan',
            'Setting',
            'Monitoring',
        ], $groupLabels);

        foreach ([
            '/academic/academic-advisory-page',
            '/academic/bulk-attendance-bap-page',
            '/academic/class-grid-grading-page',
            '/academic/thesis-supervision-page',
        ] as $removedPath) {
            $this->get($removedPath)->assertNotFound();
        }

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

    public function test_default_page_renders_five_tabs_filters_kpis_active_actions_and_native_table(): void
    {
        $response = $this->get('/academic/monitoring-perkuliahan')
            ->assertOk()
            ->assertSee('Monitoring Perkuliahan')
            ->assertSee('Perkuliahan')
            ->assertSee('Penilaian')
            ->assertSee('Pertemuan per Kelas')
            ->assertSee('Keaktifan Dosen')
            ->assertSee('Kuesioner Dosen')
            ->assertSee('Periode Akademik')
            ->assertSee('Unit Kerja')
            ->assertSee('Kurikulum')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Sesi Terlaksana (%)')
            ->assertSee('Presensi Tercatat (%)')
            ->assertSee('Program Studi Perlu Perhatian')
            ->assertSee('Ringkasan')
            ->assertSee('Cetak Laporan')
            ->assertSee('Perbarui Data')
            ->assertSee('/academic/monitoring-perkuliahancetak')
            ->assertSee('fi-ta', false)
            ->assertSee('UNIT KERJA / PROGRAM STUDI')
            ->assertSee('SKOR KESIAPAN')
            ->assertSee('SESI PERKULIAHAN')
            ->assertSee('PRESENSI')
            ->assertSee('FAKULTAS TEKNOLOGI INFORMASI')
            ->assertSee('Teknik Informatika')
            ->assertSee('Kondisi Baik');

        $this->assertStringNotContainsString('#0E4D82', (string) $response->getContent());
    }

    public function test_query_param_tab_penilaian_from_siklus_akademik_renders_tab_two_cleanly(): void
    {
        $this->get('/academic/monitoring-perkuliahan?tab=penilaian')
            ->assertOk()
            ->assertSee('Kelas Dikunci (%)')
            ->assertSee('KRS Sudah Dinilai (%)')
            ->assertSee('SKOR PENILAIAN')
            ->assertSee('NILAI KRS')
            ->assertSee('MUTU PROSES')
            ->assertSee('DISUNTING SETELAH DIKUNCI (%)')
            ->assertSee('KETEPATAN WAKTU')
            ->assertSee('fi-ta', false);
    }

    public function test_switching_across_all_five_tabs_sorting_pagination_and_empty_edom_state(): void
    {
        Livewire::test(MonitoringPerkuliahanPage::class)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_PERKULIAHAN)
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_PENILAIAN)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_PENILAIAN)
            ->assertSee('SKOR PENILAIAN')
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_PERTEMUAN_KELAS)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_PERTEMUAN_KELAS)
            ->assertSee('Capaian Pertemuan (%)')
            ->assertSee('dari 4 rencana')
            ->assertSee('2 peserta')
            ->sortTable('achievement_pct_sort', 'desc')
            ->assertHasNoErrors()
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_KEAKTIFAN_DOSEN)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_KEAKTIFAN_DOSEN)
            ->assertSee('Ahmad Wijaya')
            ->assertSee('Rina Kartika')
            ->sortTable('full_name', 'desc')
            ->assertHasNoErrors()
            ->set('data.search', 'Rina')
            ->assertSee('Rina Kartika')
            ->assertDontSee('Ahmad Wijaya')
            ->set('data.search', '')
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_KUESIONER_DOSEN)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_KUESIONER_DOSEN)
            ->assertSee('Belum ada data, klik Perbarui Data')
            ->assertSee('Tidak ada data, Silakan Perbarui Data');
    }

    public function test_refresh_summary_and_all_three_detail_modals_work_cleanly(): void
    {
        $this->assertSame(0, LectureMonitoringSnapshot::query()->count());

        // 0. Clicking Perbarui Data opens confirmation modal; Batal performs ZERO computation or DB writes
        $component = Livewire::test(MonitoringPerkuliahanPage::class)
            ->call('openRefreshConfirmModal')
            ->assertDispatched('open-modal', id: 'lecture-monitoring-refresh-confirm-modal')
            ->assertSet('isRefreshing', false)
            ->assertSee('Konfirmasi Perbarui Data')
            ->assertSee('Proses memperbarui data Perkuliahan dapat memakan waktu beberapa detik. Lanjutkan?')
            ->assertSee('Batal')
            ->assertSee('Lanjutkan')
            ->call('closeRefreshConfirmModal')
            ->assertDispatched('close-modal', id: 'lecture-monitoring-refresh-confirm-modal')
            ->assertSet('isRefreshing', false);

        $this->assertSame(0, LectureMonitoringSnapshot::query()->count());

        // 1. Confirming Lanjutkan runs 1-step Perbarui Data refresh persisting snapshot + prodi items + lecturer items
        $component
            ->call('confirmAndStartRefresh')
            ->assertDispatched('close-modal', id: 'lecture-monitoring-refresh-confirm-modal')
            ->assertDispatched('open-modal', id: 'lecture-monitoring-refresh-modal')
            ->assertSet('isRefreshing', true)
            ->call('runRefreshStep')
            ->assertSet('isRefreshing', false)
            ->assertSet('refreshCompleted', true)
            ->assertSet('refreshProgress', 100)
            ->assertSee('Sesi perkuliahan dan presensi')
            ->assertSee('Muat ulang data')
            ->assertSee('Data per ')
            // 2. Ringkasan Perkuliahan modal
            ->call('openSummaryModal')
            ->assertSee('Ringkasan Perkuliahan')
            ->assertSee('Kondisi umum')
            ->assertSee('Perlu perhatian')
            ->assertSee('Salin')
            ->assertSee('Cetak')
            ->assertSee('/academic/monitoring-perkuliahan/cetak-ringkasan')
            // 3. Tab 1 Detail Perkuliahan modal
            ->call('openLectureDetail', (int) $this->prodiIf->getKey())
            ->assertSee('Detail Perkuliahan')
            ->assertSee('S1 · Teknik Informatika')
            ->assertSee('lm-detail-modal', false)
            ->assertSee('Kelas Memiliki Pengajar')
            ->assertSee('Terjadwal, belum dimulai')
            ->assertSee('Ditutup dosen sendiri')
            ->assertSee('Ditutup lewat Edlink')
            ->assertSee('Hari kuliah atau sehari sesudahnya')
            ->assertSee('Terlambat 2 sampai 3 hari')
            ->assertSee('Terlambat 4 sampai 7 hari')
            ->assertSee('Terlambat lebih dari 7 hari')
            ->assertSee('Belum ada presensi')
            // 4. Tab 2 Detail Penilaian modal
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_PENILAIAN)
            ->call('openGradingDetail', (int) $this->prodiIf->getKey())
            ->assertSee('Detail Penilaian')
            ->assertSee('Kelas Dikunci')
            ->assertSee('Nilai Dikunci (dari yang sudah dinilai)')
            ->assertSee('Nilai Disunting Setelah Dikunci')
            ->assertSee('Jadwal Pengisian Nilai')
            ->assertSee('Sebaran Nilai Huruf')
            // 5. Tab 4 Detail Keaktifan Dosen modal (must include Tutup footer button!)
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_KEAKTIFAN_DOSEN)
            ->call('openLecturerDetail', (int) $this->lecturerOne->getKey())
            ->assertSee('Detail Keaktifan Dosen')
            ->assertSee('Ahmad Wijaya')
            ->assertSee('Ditutup lewat Edlink')
            ->assertSee('Aktif Memakai Edlink')
            ->assertSee('10 kelas dari 10 mata kuliah di periode terpilih.')
            ->assertSee('Tutup')
            ->assertHasNoErrors();

        $this->assertNotNull($component);

        // Verify persisted snapshot DB tables
        $snapshot = LectureMonitoringSnapshot::query()
            ->where('ref_academic_period_id', $this->activePeriod->getKey())
            ->where('is_period_snapshot', true)
            ->first();

        $this->assertInstanceOf(LectureMonitoringSnapshot::class, $snapshot);
        $this->assertSame('Lecture Monitoring Tester', $snapshot->computed_by_name);
        $this->assertGreaterThanOrEqual(2, LectureMonitoringProdiItem::query()->where('lecture_monitoring_snapshot_id', $snapshot->getKey())->count());
        $this->assertGreaterThanOrEqual(2, LectureMonitoringLecturerItem::query()->where('lecture_monitoring_snapshot_id', $snapshot->getKey())->count());

        // 6. Clicking Muat ulang data reloads page preserving active filters & tab with ZERO recomputation
        $frozenTimestamp = now()->subMinutes(10)->startOfSecond();
        $snapshot->forceFill(['computed_at' => $frozenTimestamp])->save();

        $unitKey = (string) ($component->get('data.unit_key') ?? '');
        Livewire::test(MonitoringPerkuliahanPage::class)
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_PENILAIAN)
            ->call('reloadMonitoringPage')
            ->assertRedirect(MonitoringPerkuliahanPage::getUrl(array_filter([
                'period_id' => (int) $this->activePeriod->getKey(),
                'unit_key' => $unitKey,
                'tab' => MonitoringPerkuliahanPage::TAB_PENILAIAN,
            ], static fn (mixed $v): bool => filled($v)), panel: 'academic'))
            ->assertSet('isRefreshing', false);

        $snapshot->refresh();
        $this->assertSame(1, LectureMonitoringSnapshot::query()->where('is_period_snapshot', true)->count());
        $this->assertSame($frozenTimestamp->toDateTimeString(), $snapshot->computed_at?->toDateTimeString());

        $bladeSource = file_get_contents(resource_path('views/filament/academic/pages/monitoring-perkuliahan.blade.php'));
        $this->assertIsString($bladeSource);
        $this->assertStringNotContainsString('wire:click="startRefresh"', $bladeSource);
        $this->assertStringContainsString('wire:click="reloadMonitoringPage"', $bladeSource);
    }

    public function test_a4_portrait_summary_and_a4_landscape_report_routes_return_200(): void
    {
        // A4 Portrait Summary Route
        $this->get('/academic/monitoring-perkuliahan/cetak-ringkasan')
            ->assertOk()
            ->assertSee('Ringkasan Perkuliahan')
            ->assertSee('Kondisi umum')
            ->assertSee('Perlu perhatian')
            ->assertSee('Kembali ke Monitoring')
            ->assertSee('/academic/monitoring-perkuliahan')
            ->assertSee('Lecture Monitoring Tester');

        // A4 Landscape Report Route (Sections 1..3 + Appendix A1..A4 + Alpine toggle)
        $this->get('/academic/monitoring-perkuliahancetak')
            ->assertOk()
            ->assertSee('Laporan Monitoring Perkuliahan · Perkuliahan')
            ->assertSee('Sertakan lampiran detail per program studi')
            ->assertSee('1. Ringkasan Eksekutif')
            ->assertSee('2. Pelaksanaan Perkuliahan per Program Studi')
            ->assertSee('3. Lampiran Pendukung')
            ->assertSee('Lampiran A. Detail per Program Studi')
            ->assertSee('A1. Kelas, Sesi, dan Presensi')
            ->assertSee('A2. Ketepatan Waktu Presensi')
            ->assertSee('A3. Dosen Rajin Mengisi Presensi')
            ->assertSee('A4. Catatan dan Tindak Lanjut per Program Studi')
            ->assertSee('Ahmad Wijaya')
            ->assertSee('Kembali ke Monitoring')
            ->assertSee('/academic/monitoring-perkuliahan')
            ->assertSee('Lecture Monitoring Tester');
    }
}
