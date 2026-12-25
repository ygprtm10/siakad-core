<?php

namespace Tests\Feature\Academic;

use App\Enums\SemesterType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\AcademicAdvisors\Pages\ListAcademicAdvisors;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentKrs;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentCompletedCreditsChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentGpaProgressChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentGradeComparisonChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentLectureProgressChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentPassedCreditsChart;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik Portal > Mahasiswa detail clusters:
 * 1. Status Semester Detail, Edit, and Create pages inside StudentResource
 * 2. Kemajuan Belajar page + 5 native Filament 5 ChartWidgets + Cetak Grafik printable report
 * 3. Kartu Rencana Studi (Riwayat KRS) page + period switching + explicit omission of Aksi/Konsultasi KRS
 * 4. AcademicAdvisorResource (list-mhspa) row Eye deep-link to StudentResource krs route
 */
class StudentDetailClustersSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private Faculty $faculty;

    private StudyProgram $studyProgram;

    private Curriculum $curriculum;

    private AcademicPeriod $previousPeriod;

    private AcademicPeriod $activePeriod;

    private AcademicPeriod $futurePeriod;

    private Employee $advisor;

    private Student $student;

    private StudentSemesterStatus $prevStatus;

    private StudentSemesterStatus $activeStatus;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        Role::firstOrCreate(['name' => UserRole::SuperAdmin->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => UserRole::Student->value, 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin Akademik',
            'username' => 'superadmin_detail_cluster',
            'email' => 'superadmin.cluster@demo.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole(UserRole::SuperAdmin->value);

        $this->faculty = Faculty::query()->create([
            'code' => 'FTI',
            'name' => 'Fakultas Teknologi Informasi',
            'short_name' => 'FTI',
            'is_active' => true,
        ]);

        $this->studyProgram = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $this->faculty->getKey(),
            'code' => '55201',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $this->previousPeriod = AcademicPeriod::query()->create([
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

        $this->futurePeriod = AcademicPeriod::query()->create([
            'code' => '20262',
            'name' => '2026 Genap',
            'short_name' => '20262',
            'academic_year' => '2026/2027',
            'semester_type' => SemesterType::Even,
            'is_active' => false,
        ]);

        $this->curriculum = Curriculum::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'academic_period_id' => $this->activePeriod->getKey(),
            'code' => 'CUR-TI-2026',
            'name' => 'Kurikulum 2026 Teknik Informatika',
            'total_credits_required' => 145,
            'mandatory_credits' => 121,
            'elective_credits' => 24,
            'is_active' => true,
        ]);

        $this->advisor = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198801012015041001',
            'nidn' => '0701018801',
            'full_name' => 'Hendra Kusuma',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $studentUser = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'username' => '202601901',
            'email' => '202601901@student.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $studentUser->assignRole(UserRole::Student->value);

        $this->student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'ref_study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $this->curriculum->getKey(),
            'entry_period_id' => $this->previousPeriod->getKey(),
            'entry_period_code' => '20252',
            'cohort_year' => 2025,
            'curriculum_year' => '2026',
            'advisor_lecturer_id' => $this->advisor->getKey(),
            'academic_advisor_id' => $this->advisor->getKey(),
            'nim' => '202601901',
            'full_name' => 'Ahmad Fauzi',
            'email' => '202601901@student.siakad.test',
            'current_semester' => 2,
            'semester_credits' => 20,
            'total_credits' => 40,
            'gpa' => 3.55,
            'status' => StudentStatus::Active,
            'status_code' => StudentStatusCode::Active,
        ]);

        $this->prevStatus = StudentSemesterStatus::query()->create([
            'student_id' => $this->student->getKey(),
            'ref_academic_period_id' => $this->previousPeriod->getKey(),
            'semester_number' => 1,
            'semester_package' => 1,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'is_krs_submitted' => true,
            'is_krs_approved' => true,
            'advisor_employee_id' => $this->advisor->getKey(),
            'semester_credits' => 20,
            'attempted_credits' => 20,
            'total_credits' => 20,
            'passed_credits' => 20,
            'ips' => 3.50,
            'ipk' => 3.50,
            'total_ipk' => 3.50,
            'passed_ipk' => 3.50,
            'max_credit_limit' => 24,
        ]);

        $this->activeStatus = StudentSemesterStatus::query()->create([
            'student_id' => $this->student->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 2,
            'semester_package' => 2,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'is_krs_submitted' => true,
            'is_krs_approved' => true,
            'advisor_employee_id' => $this->advisor->getKey(),
            'advisor_sk_number' => 'SK-PA/20261/001',
            'advisor_sk_date' => '2026-08-24',
            'semester_credits' => 6,
            'attempted_credits' => 6,
            'total_credits' => 26,
            'passed_credits' => 26,
            'ips' => 3.65,
            'ipk' => 3.55,
            'total_ipk' => 3.55,
            'passed_ipk' => 3.55,
            'max_credit_limit' => 24,
        ]);

        $room = RefClassroom::query()->create([
            'code' => 'R-301',
            'name' => 'Ruang Kuliah 301',
            'capacity' => 45,
        ]);

        $learningSystem = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
        ]);

        $courseOne = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'IF201',
            'name' => 'Struktur Data dan Algoritma',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'mandatory',
            'is_active' => true,
        ]);

        $courseTwo = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'IF202',
            'name' => 'Basis Data Relasional',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'mandatory',
            'is_active' => true,
        ]);

        $classOne = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseOne->getKey(),
            'lecture_system_id' => $learningSystem->getKey(),
            'name' => 'TI-A',
            'capacity' => 40,
            'enrolled_count' => 1,
        ]);

        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $classOne->getKey(),
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'room_id' => $room->getKey(),
            'sort_order' => 1,
        ]);

        $classTwo = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseTwo->getKey(),
            'lecture_system_id' => $learningSystem->getKey(),
            'name' => 'TI-B',
            'capacity' => 40,
            'enrolled_count' => 1,
        ]);

        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $classTwo->getKey(),
            'day_of_week' => 3,
            'start_time' => '13:00:00',
            'end_time' => '15:30:00',
            'room_id' => $room->getKey(),
            'sort_order' => 1,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $classOne->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2025',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 88.50,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $classTwo->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2025',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 76.00,
            'grade_letter' => 'B',
            'grade_point' => 3.00,
            'is_passed' => true,
        ]);

        $this->actingAs($this->superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_status_semester_detail_edit_and_create_pages_succeed_cleanly(): void
    {
        // 1. Detail page (GET)
        $detailUrl = StudentResource::getUrl('view-semester-status', [
            'record' => $this->student,
            'semesterStatus' => $this->activeStatus,
        ], panel: 'academic');

        $this->get($detailUrl)
            ->assertOk()
            ->assertSee('Status Semester')
            ->assertSee('Kemajuan Belajar')
            ->assertSee('Kartu Rencana Studi')
            ->assertSee('2026 Ganjil')
            ->assertSee('SK-PA/20261/001');

        Livewire::test(ViewStudentSemesterStatus::class, [
            'record' => $this->student->getRouteKey(),
            'semesterStatus' => $this->activeStatus->getRouteKey(),
        ])
            ->assertOk()
            ->assertSee('SK-PA/20261/001');

        // 2. Edit page (Livewire updating status, semester_package, advisor_sk_number)
        $editUrl = StudentResource::getUrl('edit-semester-status', [
            'record' => $this->student,
            'semesterStatus' => $this->activeStatus,
        ], panel: 'academic');

        $this->get($editUrl)
            ->assertOk()
            ->assertSee('Mahasiswa Keluar')
            ->assertSee('Data Yudisium');

        Livewire::test(EditStudentSemesterStatus::class, [
            'record' => $this->student->getRouteKey(),
            'semesterStatus' => $this->activeStatus->getRouteKey(),
        ])
            ->fillForm([
                'status' => StudentSemesterStatus::STATUS_LEAVE,
                'semester_package' => 3,
                'advisor_sk_number' => 'SK-CUTI/20261/099',
                'advisor_sk_date' => '2026-09-10',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect($detailUrl);

        $this->activeStatus->refresh();
        $this->assertSame(StudentSemesterStatus::STATUS_LEAVE, $this->activeStatus->status);
        $this->assertSame(3, (int) $this->activeStatus->semester_package);
        $this->assertSame('SK-CUTI/20261/099', $this->activeStatus->advisor_sk_number);
        $this->assertSame('SK-CUTI/20261/099', $this->activeStatus->sk_number);

        // 3. Create page (Livewire creating a new period status)
        $createUrl = StudentResource::getUrl('create-semester-status', [
            'record' => $this->student,
        ], panel: 'academic');

        $this->get($createUrl)
            ->assertOk()
            ->assertSee('Mahasiswa Keluar')
            ->assertSee('Data Yudisium');

        Livewire::test(CreateStudentSemesterStatus::class, [
            'record' => $this->student->getRouteKey(),
        ])
            ->fillForm([
                'ref_academic_period_id' => $this->futurePeriod->getKey(),
                'status' => StudentSemesterStatus::STATUS_INACTIVE,
                'semester_package' => 4,
                'advisor_sk_number' => 'SK-NA/20262/004',
                'advisor_sk_date' => '2027-02-01',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created = StudentSemesterStatus::query()
            ->where('student_id', $this->student->getKey())
            ->where('ref_academic_period_id', $this->futurePeriod->getKey())
            ->first();

        $this->assertNotNull($created);
        $this->assertSame(StudentSemesterStatus::STATUS_INACTIVE, $created->status);
        $this->assertSame(4, (int) $created->semester_package);
        $this->assertSame(4, (int) $created->semester_number);
        $this->assertSame('SK-NA/20262/004', $created->advisor_sk_number);
    }

    public function test_kemajuan_belajar_page_five_chart_widgets_and_print_report_render_cleanly(): void
    {
        $progressUrl = StudentResource::getUrl('progress', [
            'record' => $this->student,
        ], panel: 'academic');

        $this->get($progressUrl)
            ->assertOk()
            ->assertSee('Kemajuan Belajar')
            ->assertSee('Cetak Grafik')
            ->assertSee('Perkuliahan Mahasiswa')
            ->assertSee('SKS Lulus')
            ->assertSee('SKS Tempuh')
            ->assertSee('Indeks Prestasi')
            ->assertSee('Perbandingan Nilai');

        // Verify all 5 native Filament 5 ChartWidgets mount and produce valid getData() arrays
        $widgetClasses = [
            StudentLectureProgressChart::class,
            StudentPassedCreditsChart::class,
            StudentCompletedCreditsChart::class,
            StudentGpaProgressChart::class,
            StudentGradeComparisonChart::class,
        ];

        foreach ($widgetClasses as $widgetClass) {
            $component = Livewire::test($widgetClass, [
                'studentId' => $this->student->getKey(),
            ])->assertOk();

            $data = $component->instance()->getData();
            $this->assertIsArray($data);
            $this->assertArrayHasKey('labels', $data);
            $this->assertArrayHasKey('datasets', $data);
            $this->assertNotEmpty($data['datasets']);
        }

        // Verify printable A4 Cetak Grafik endpoint returns 200 with zero RouteNotFoundException
        $printUrl = route('academic.student-progress.print', ['student' => $this->student]);
        $this->get($printUrl)
            ->assertOk()
            ->assertSee('LAPORAN KEMAJUAN BELAJAR MAHASISWA')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Rekap Kemajuan Studi')
            ->assertSee('Distribusi Nilai per Huruf')
            ->assertSee('<svg', false);
    }

    public function test_kartu_rencana_studi_renders_courses_switches_period_and_omits_aksi_and_konsultasi(): void
    {
        $krsUrl = StudentResource::getUrl('krs', [
            'record' => $this->student,
            'period_id' => $this->activePeriod->getKey(),
        ], panel: 'academic');

        $this->get($krsUrl)
            ->assertOk()
            ->assertSee('Riwayat KRS')
            ->assertSee('KRS Mahasiswa')
            ->assertSee('IF201')
            ->assertSee('Struktur Data dan Algoritma')
            ->assertSee('IF202')
            ->assertSee('Basis Data Relasional')
            ->assertSee('Senin, 08:00 s.d 10:30 @ R-301')
            ->assertSee('Total SKS')
            ->assertSee('Batas SKS')
            ->assertSee('Permendikbudristek')
            ->assertDontSee('Konsultasi KRS');

        $component = Livewire::test(ViewStudentKrs::class, [
            'record' => $this->student->getRouteKey(),
        ])
            ->assertOk()
            ->assertSee('IF201')
            ->assertDontSee('Konsultasi KRS');

        // Confirm header actions ONLY contain Kembali ke Daftar (no Aksi dropdown, no Konsultasi KRS)
        $component->assertActionExists('backToList')
            ->assertActionDoesNotExist('aksi')
            ->assertActionDoesNotExist('konsultasiKrs');

        // Switch selected_period_id to previousPeriod (which has zero enrollments)
        $component
            ->set('selected_period_id', $this->previousPeriod->getKey())
            ->assertSet('krsViewData.total_sks', 0)
            ->assertSee('Belum ada mata kuliah yang diambil pada periode ini.');
    }

    public function test_academic_advisor_row_eye_link_resolves_directly_to_student_krs_route(): void
    {
        $expectedKrsUrl = StudentResource::getUrl('krs', [
            'record' => $this->activeStatus->student_id,
            'period_id' => $this->activeStatus->ref_academic_period_id,
        ], panel: 'academic');

        $this->assertStringContainsString('/academic/students/'.$this->student->getKey().'/kartu-rencana-studi', $expectedKrsUrl);
        $this->assertStringContainsString('period_id='.$this->activePeriod->getKey(), $expectedKrsUrl);

        Livewire::test(ListAcademicAdvisors::class)
            ->assertOk()
            ->assertTableActionHasUrl('detail', $expectedKrsUrl, $this->activeStatus);
    }
}
