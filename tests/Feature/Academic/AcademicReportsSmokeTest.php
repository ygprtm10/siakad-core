<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\AttendanceSheetReportPage;
use App\Filament\Academic\Pages\Reports\KhsReportPage;
use App\Filament\Academic\Pages\Reports\KrsReportPage;
use App\Filament\Academic\Pages\Reports\StudentListReportPage;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering SIM Akademik Laporan > Laporan Manual
 * and Laporan > Mahasiswa (Daftar Hadir, KHS, KRS, Daftar Mahasiswa).
 * Uses strictly synthetic test records with zero real PII.
 */
class AcademicReportsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $period;

    private StudyProgram $studyProgram;

    private Employee $advisor;

    private Course $course;

    private LectureClass $lectureClass;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            EmployeeSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Synthetic Academic Report Tester',
                'username' => 'test_academic_reports_admin',
                'email' => 'test_academic_reports_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $this->studyProgram = StudyProgram::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        $this->advisor = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '199001012020011099',
            'nidn' => '0101909901',
            'full_name' => 'Synthetic Advisor Lecturer',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $this->course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN101',
            'name' => 'Synthetic Software Engineering',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'default_semester' => 3,
            'is_active' => true,
        ]);

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create([
                'code' => 'REG',
                'name' => 'Reguler',
            ]);

        $this->lectureClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'name' => 'SYN-A',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'start_date' => '2026-09-07',
            'is_grade_locked' => true,
            'is_grade_published' => true,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'sort_order' => 1,
        ]);

        LectureClassSession::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'session_number' => 1,
            'session_date' => '2026-09-07',
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'status' => LectureClassSession::STATUS_SCHEDULED,
        ]);

        $studentUser = User::factory()->create([
            'name' => 'Synthetic Student One',
            'username' => '2026990001',
            'email' => 'synthetic.student.01@campus.test',
            'locale' => 'id',
            'is_active' => true,
        ]);

        $curriculum = Curriculum::query()->withoutUnitScope()->first()
            ?? Curriculum::query()->withoutUnitScope()->create([
                'study_program_id' => $this->studyProgram->getKey(),
                'academic_period_id' => $this->period->getKey(),
                'code' => 'KUR-SYN-2026',
                'name' => 'Kurikulum Sintetik 2026',
                'total_credits_required' => 144,
                'mandatory_credits' => 120,
                'elective_credits' => 24,
                'is_active' => true,
            ]);

        $this->student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $this->period->getKey(),
            'advisor_lecturer_id' => $this->advisor->getKey(),
            'academic_advisor_id' => $this->advisor->getKey(),
            'nim' => '2026990001',
            'full_name' => 'Synthetic Student One',
            'nik' => '3171010101010001',
            'gender' => 'L',
            'mother_name' => 'Synthetic Mother One',
            'birth_place' => 'Synthetic City',
            'birth_date' => '2005-04-15',
            'address' => 'Jl. Synthetic Campus No. 10',
            'phone' => '081200000001',
            'campus_email' => 'synthetic.student.01@campus.test',
            'personal_email' => 'synthetic.personal.01@mail.test',
            'concentration' => 'Synthetic Track',
            'class_group' => 'REG-A',
            'special_needs' => 'Tidak Ada',
            'cohort_year' => 2026,
            'current_semester' => 3,
            'gpa' => 3.75,
            'status' => 'active',
            'status_code' => 'A',
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->student->getKey(),
            'ref_academic_period_id' => $this->period->getKey(),
            'semester_number' => 3,
            'status_code' => 'A',
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'academic_advisor_id' => $this->advisor->getKey(),
            'advisor_employee_id' => $this->advisor->getKey(),
            'semester_credits' => 3,
            'ips' => 3.75,
            'ipk' => 3.75,
            'max_credit_limit' => 24,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 88.00,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
        ]);
    }

    public function test_academic_sidebar_renders_laporan_manual_and_mahasiswa_report_menus(): void
    {
        $response = $this->get('/academic');

        $response
            ->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Laporan Manual')
            ->assertSee('Cetak Laporan Manual')
            ->assertSee('/academic/repp-laporan')
            ->assertSee('Mahasiswa')
            ->assertSee('Daftar Hadir')
            ->assertSee('/academic/repp-absensi')
            ->assertSee('KHS')
            ->assertSee('/academic/repp-khsmahasiswa')
            ->assertSee('KRS')
            ->assertSee('/academic/repp-krsmahasiswa')
            ->assertSee('Daftar Mahasiswa')
            ->assertSee('/academic/repp-daftarmhs');
    }

    public function test_all_five_filter_pages_return_200_and_student_list_enforces_max_two_entry_periods(): void
    {
        $this->get('/academic/repp-laporan')
            ->assertOk()
            ->assertSee('Cetak Laporan Manual')
            ->assertSee('Nama Laporan')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-absensi')
            ->assertOk()
            ->assertSee('Laporan Presensi Mahasiswa')
            ->assertSee('Jumlah Mahasiswa per Halaman')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-khsmahasiswa')
            ->assertOk()
            ->assertSee('Kartu Hasil Studi (KHS)')
            ->assertSee('Periode Akademik')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-krsmahasiswa')
            ->assertOk()
            ->assertSee('Kartu Rencana Studi (KRS)')
            ->assertSee('Periode Akademik')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-daftarmhs')
            ->assertOk()
            ->assertSee('Laporan Daftar Mahasiswa')
            ->assertSee('Maksimal memilih 2 periode')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(AttendanceSheetReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        Livewire::test(KhsReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        Livewire::test(KrsReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $extraPeriodA = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20251'],
            ['name' => '2025 Ganjil', 'academic_year' => '2025/2026', 'semester_type' => 1, 'is_active' => false],
        );
        $extraPeriodB = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20241'],
            ['name' => '2024 Ganjil', 'academic_year' => '2024/2025', 'semester_type' => 1, 'is_active' => false],
        );
        $extraPeriodC = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20231'],
            ['name' => '2023 Ganjil', 'academic_year' => '2023/2024', 'semester_type' => 1, 'is_active' => false],
        );

        Livewire::test(StudentListReportPage::class)
            ->fillForm([
                'entry_period_ids' => [
                    $extraPeriodA->getKey(),
                    $extraPeriodB->getKey(),
                    $extraPeriodC->getKey(),
                ],
            ])
            ->call('showReport')
            ->assertHasFormErrors(['entry_period_ids' => 'max'])
            ->fillForm([
                'entry_period_ids' => [
                    $this->period->getKey(),
                    $extraPeriodA->getKey(),
                ],
            ])
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');
    }

    public function test_all_four_printable_report_endpoints_return_200_with_expected_headers_and_synthetic_data(): void
    {
        // 1. Daftar Hadir (GET /academic/rep-absensi)
        $attendanceResponse = $this->get('/academic/rep-absensi?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'students_per_page' => '5',
            'use_kop' => '1',
        ]));

        $attendanceResponse
            ->assertOk()
            ->assertSee('DAFTAR HADIR MAHASISWA')
            ->assertSee('Halaman 1/1')
            ->assertSee('Pertemuan')
            ->assertSee('16')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Software Engineering')
            ->assertSee('2026990001')
            ->assertSee('Synthetic Student One')
            ->assertSee('kop-table');

        // 2. KHS (GET /academic/rep-khsmahasiswa)
        $khsResponse = $this->get('/academic/rep-khsmahasiswa?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'student_id' => $this->student->getKey(),
            'use_kop' => '1',
        ]));

        $khsResponse
            ->assertOk()
            ->assertSee('KARTU HASIL STUDI (KHS)')
            ->assertSee('HM')
            ->assertSee('NM')
            ->assertSee('KN')
            ->assertSee('Indeks Prestasi Semester (IPS)')
            ->assertSee('Indeks Prestasi Komulatif (IPK)')
            ->assertSee('Beban SKS Maks Sem. yang akan Datang')
            ->assertSee('LULUS')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Software Engineering')
            ->assertSee('kop-table');

        // 3. KRS (GET /academic/rep-krsmahasiswa)
        $krsResponse = $this->get('/academic/rep-krsmahasiswa?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'student_id' => $this->student->getKey(),
            'use_kop' => '1',
        ]));

        $krsResponse
            ->assertOk()
            ->assertSee('KARTU RENCANA STUDI')
            ->assertSee('DOSEN PEMBINA')
            ->assertSee('Dosen Wali')
            ->assertSee('Synthetic Student One')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('kop-table');

        // 4. Daftar Mahasiswa (GET /academic/rep-daftarmhs)
        $studentListResponse = $this->get('/academic/rep-daftarmhs?'.http_build_query([
            'entry_period_ids' => [$this->period->getKey()],
            'use_kop' => '1',
        ]));

        $studentListResponse
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR MAHASISWA')
            ->assertSee('No.')
            ->assertSee('NIM')
            ->assertSee('Nama')
            ->assertSee('NIK')
            ->assertSee('JK')
            ->assertSee('Nama Ibu')
            ->assertSee('Agama')
            ->assertSee('Kelas Perkuliahan')
            ->assertSee('Konsentrasi')
            ->assertSee('Tempat Lahir')
            ->assertSee('Tanggal Lahir')
            ->assertSee('Alamat')
            ->assertSee('HP')
            ->assertSee('Email Kampus')
            ->assertSee('Email Pribadi')
            ->assertSee('Berkebutuhan Khusus')
            ->assertSee('Tanggal Lahir Ijazah Elektronik')
            ->assertSee('2026990001')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Mother One')
            ->assertSee('synthetic.student.01@campus.test')
            ->assertSee('kop-table');
    }

    public function test_disabling_use_kop_cleanly_omits_kop_header_across_all_four_reports(): void
    {
        $urls = [
            '/academic/rep-absensi?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'lecture_class_id' => $this->lectureClass->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-khsmahasiswa?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'student_id' => $this->student->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-krsmahasiswa?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'student_id' => $this->student->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-daftarmhs?'.http_build_query([
                'entry_period_ids' => [$this->period->getKey()],
                'use_kop' => '0',
            ]),
        ];

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('<table class="kop-table">', false);
        }
    }
}
