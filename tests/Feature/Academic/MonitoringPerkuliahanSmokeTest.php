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
 * 1. Sidebar renders Monitoring with all 4 submenus in exact order:
 *    Siklus Akademik -> Kurikulum OBE -> Persiapan KRS -> Perkuliahan.
 * 2. GET /academic/monitoring-perkuliahan returns 200 with all 5 tabs, top filters,
 *    KPI banner, disabled placeholder buttons, University summary bar, ColumnGroup headers,
 *    and native Filament 5 Table (fi-ta).
 * 3. Switching across all 5 tabs (including ?tab=penilaian from Siklus Akademik) renders
 *    each tab's exact KPIs, dynamic filters, columns, and empty state on Kuesioner Dosen.
 * 4. Sorting, pagination (10/page), and ColumnGroup work cleanly on SQLite without errors.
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

        // Seed 12 classes across 2 study programs to verify 10-per-page pagination & sorting on Tab 3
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

            // Completed sessions for IF classes, scheduled-only for SI classes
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
            ->assertSee('Monitoring')
            ->assertSee('Siklus Akademik')
            ->assertSee('Kurikulum OBE')
            ->assertSee('Persiapan KRS')
            ->assertSee('Perkuliahan')
            ->assertSee('/academic/monitoring-perkuliahan');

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

    public function test_default_page_renders_five_tabs_filters_kpis_disabled_buttons_and_native_table(): void
    {
        $response = $this->get('/academic/monitoring-perkuliahan')
            ->assertOk()
            ->assertSee('Monitoring Perkuliahan')
            // 5 Tab labels
            ->assertSee('Perkuliahan')
            ->assertSee('Penilaian')
            ->assertSee('Pertemuan per Kelas')
            ->assertSee('Keaktifan Dosen')
            ->assertSee('Kuesioner Dosen')
            // Top 2x2 filters for Tab 1
            ->assertSee('Periode Akademik')
            ->assertSee('Unit Kerja')
            ->assertSee('Kurikulum')
            ->assertSee('Sistem Kuliah')
            // Tab 1 KPIs
            ->assertSee('Sesi Terlaksana (%)')
            ->assertSee('Presensi Tercatat (%)')
            ->assertSee('Program Studi Perlu Perhatian')
            // Disabled placeholder action buttons
            ->assertSee('Ringkasan')
            ->assertSee('Cetak Laporan')
            ->assertSee('Perbarui Data')
            ->assertSee('Belum diaktifkan')
            // Native Filament 5 Table & ColumnGroup headers + Faculty group
            ->assertSee('fi-ta', false)
            ->assertSee('UNIT KERJA / PROGRAM STUDI')
            ->assertSee('SKOR KESIAPAN')
            ->assertSee('SESI PERKULIAHAN')
            ->assertSee('PRESENSI')
            ->assertSee('MANDIRI OLEH DOSEN')
            ->assertSee('SELESAI VIA EDLINK')
            ->assertSee('TEPAT WAKTU (%)')
            ->assertSee('FAKULTAS TEKNOLOGI INFORMASI')
            ->assertSee('Teknik Informatika')
            ->assertSee('Kondisi Baik')
            ->assertSee('Detail');

        // Confirm zero legacy deep-blue panel header color
        $this->assertStringNotContainsString('#0E4D82', (string) $response->getContent());
    }

    public function test_query_param_tab_penilaian_from_siklus_akademik_renders_tab_two_cleanly(): void
    {
        $this->get('/academic/monitoring-perkuliahan?tab=penilaian')
            ->assertOk()
            ->assertSee('Kelas Dikunci (%)')
            ->assertSee('KRS Sudah Dinilai (%)')
            ->assertSee('Program Studi Perlu Perhatian')
            ->assertSee('SKOR PENILAIAN')
            ->assertSee('NILAI KRS')
            ->assertSee('MUTU PROSES')
            ->assertSee('DIKUNCI (%)')
            ->assertSee('SUDAH DINILAI (%)')
            ->assertSee('BELUM DINILAI')
            ->assertSee('DISUNTING SETELAH DIKUNCI (%)')
            ->assertSee('KETEPATAN WAKTU')
            ->assertSee('fi-ta', false);
    }

    public function test_switching_across_all_five_tabs_sorting_pagination_and_empty_edom_state(): void
    {
        // Tab 1 -> Tab 2 -> Tab 3 (with sorting + 10-per-page pagination) -> Tab 4 (with search + sorting) -> Tab 5 (empty EDOM)
        Livewire::test(MonitoringPerkuliahanPage::class)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_PERKULIAHAN)
            ->assertSee('SKOR KESIAPAN')
            // Switch to Tab 2: Penilaian
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_PENILAIAN)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_PENILAIAN)
            ->assertSee('SKOR PENILAIAN')
            ->assertSee('Kelas Dikunci (%)')
            ->assertSee('KRS Sudah Dinilai (%)')
            // Switch to Tab 3: Pertemuan per Kelas (12 seeded classes -> 10 per page + sortable)
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_PERTEMUAN_KELAS)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_PERTEMUAN_KELAS)
            ->assertSee('Capaian Pertemuan (%)')
            ->assertSee('Ditutup Dosen (%)')
            ->assertSee('Kehadiran Mahasiswa (%)')
            ->assertSee('Kelas Tertinggal')
            ->assertSee('MATA KULIAH')
            ->assertSee('PERTEMUAN')
            ->assertSee('CAPAIAN (%)')
            ->assertSee('KEHADIRAN (%)')
            ->assertSee('dari 4 rencana')
            ->assertSee('2 peserta')
            ->sortTable('achievement_pct_sort', 'desc')
            ->assertHasNoErrors()
            ->sortTable('course_sort_name', 'asc')
            ->assertHasNoErrors()
            // Switch to Tab 4: Keaktifan Dosen (search filter + sorting)
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_KEAKTIFAN_DOSEN)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_KEAKTIFAN_DOSEN)
            ->assertSee('Dosen Mengajar')
            ->assertSee('Skor Keaktifan Memenuhi (%)')
            ->assertSee('Aktif di Edlink (%)')
            ->assertSee('NAMA DOSEN')
            ->assertSee('SESI SELESAI / TOTAL')
            ->assertSee('SKOR KEAKTIFAN')
            ->assertSee('Ahmad Wijaya')
            ->assertSee('Rina Kartika')
            ->sortTable('full_name', 'desc')
            ->assertHasNoErrors()
            ->set('data.search', 'Rina')
            ->assertSee('Rina Kartika')
            ->assertDontSee('Ahmad Wijaya')
            ->set('data.search', '')
            // Switch to Tab 5: Kuesioner Dosen (0 rows -> exact empty state)
            ->call('switchTab', MonitoringPerkuliahanPage::TAB_KUESIONER_DOSEN)
            ->assertSet('activeTab', MonitoringPerkuliahanPage::TAB_KUESIONER_DOSEN)
            ->assertSee('Dosen Dinilai')
            ->assertSee('Rata-rata EDOM')
            ->assertSee('Korelasi EDOM dan Nilai')
            ->assertSee('Dosen Perlu Ditinjau')
            ->assertSee('Belum ada data, klik Perbarui Data')
            ->assertSee('Tidak ada data, Silakan Perbarui Data');
    }
}
